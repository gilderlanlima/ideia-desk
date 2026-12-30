<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Project;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\AsanaImporter;
use App\Services\MailInbox;
use App\Services\Sla;
use App\Services\TicketService;
use App\Services\TwoFactor;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class ModulesTest extends TestCase
{
    private Company $a;

    private Company $b;

    private User $store;

    private User $support;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->a = Company::factory()->create(['trade_name' => 'Loja Alfa', 'unit_label' => 'LOJA 01']);
        $this->b = Company::factory()->create(['trade_name' => 'Loja Beta', 'unit_label' => 'LOJA 02']);
        $this->store = $this->member($this->a, 'requester');
        $this->support = $this->member($this->a, 'support');
    }

    private function ticket(string $title = 'Impressora parada'): Ticket
    {
        return app(TicketService::class)->open($this->a, $this->store, $title, 'Não imprime.', true);
    }

    public function test_deadline_counts_only_business_hours(): void
    {
        // Sexta 17:00 em São Paulo + 2h úteis = segunda 09:00
        $friday = CarbonImmutable::parse('2027-01-08 17:00', 'America/Sao_Paulo');
        $this->assertSame('2027-01-11 09:00', app(Sla::class)->add($friday, 120)->setTimezone('America/Sao_Paulo')->format('Y-m-d H:i'));
        $this->assertSame(120, app(Sla::class)->between($friday, CarbonImmutable::parse('2027-01-11 09:00', 'America/Sao_Paulo')));
        $this->assertNotNull($this->ticket()->resolve_due_at);
    }

    public function test_team_is_notified_and_store_receives_the_answer(): void
    {
        $ticket = $this->ticket();
        $this->assertSame(1, $this->support->unreadNotifications()->count());
        $this->assertSame(0, $this->store->unreadNotifications()->count());

        app(TicketService::class)->comment($ticket, $this->support, 'Vou olhar.', false);
        app(TicketService::class)->comment($ticket, $this->support, 'Anotação nossa.', true);
        $this->assertSame(1, $this->store->unreadNotifications()->count());

        $this->actingAs($this->store)->getJson('/avisos/contagem')->assertOk()->assertJson(['unread' => 1]);
        $this->get('/avisos')->assertOk()->assertSee($ticket->number);
    }

    public function test_reports_respect_company_and_export(): void
    {
        $this->ticket('=cmd|calc');
        $this->actingAs($this->support)->get('/relatorios')->assertOk()->assertSee('Loja Alfa');
        $csv = $this->get('/relatorios/csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=cmd|calc", $csv);
        $this->get('/relatorios/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->member($this->b, 'manager'))->get('/relatorios')->assertOk()->assertDontSee('Loja Alfa');
        $this->actingAs($this->store)->get('/relatorios')->assertForbidden();
    }

    public function test_projects_are_only_for_the_team_of_the_company(): void
    {
        $this->actingAs($this->support)->post('/projetos', ['name' => 'Troca de rede', 'company_id' => $this->a->id])->assertRedirect();
        $project = Project::firstOrFail();
        $this->post("/projetos/{$project->id}/tarefas", ['title' => 'Passar cabo', 'status' => 'afazer', 'priority' => 'alta', 'due_date' => now()->toDateString()])->assertSessionHasNoErrors();
        $task = Task::firstOrFail();
        $this->postJson("/tarefas/{$task->id}/mover", ['status' => 'feito', 'order' => [$task->id]])->assertOk();
        $this->assertNotNull($task->fresh()->completed_at);
        $this->get("/projetos/{$project->id}")->assertOk()->assertSee('Passar cabo');
        $this->get('/calendario')->assertOk()->assertSee('Passar cabo');

        $this->actingAs($this->store)->get('/projetos')->assertForbidden();
        $this->get("/projetos/{$project->id}")->assertNotFound();
        $this->actingAs($this->member($this->b, 'support'))->get("/projetos/{$project->id}")->assertNotFound();
    }

    public function test_activity_diary_is_personal_and_for_the_team(): void
    {
        $today = now('America/Sao_Paulo')->toDateString();
        $base = ['happened_on' => $today, 'company_id' => $this->a->id, 'minutes' => 30];
        $this->actingAs($this->support)->post('/atividades', $base + ['description' => 'Configurei o roteador', 'is_done' => 1])->assertSessionHasNoErrors();
        $this->post('/atividades', $base + ['description' => '=Ligar para a operadora', 'is_done' => 0])->assertSessionHasNoErrors();
        $this->get('/atividades')->assertOk()->assertSee('Configurei o roteador')->assertSee('A fazer');

        $pending = \App\Models\Activity::where('is_done', false)->firstOrFail();
        $this->post("/atividades/{$pending->id}/concluir")->assertRedirect();
        $this->assertStringContainsString("'=Ligar", $this->get('/atividades?formato=csv')->assertOk()->streamedContent());
        $this->post('/atividades', ['company_id' => $this->b->id, 'description' => 'x', 'happened_on' => $today, 'is_done' => 1])->assertSessionHasErrors('company_id');

        $this->actingAs($this->member($this->b, 'support'))->get('/atividades')->assertDontSee('Configurei o roteador');
        $this->get("/atividades/{$pending->id}")->assertNotFound();
        $this->actingAs($this->store)->get('/atividades')->assertForbidden();
    }

    public function test_asana_import_routes_by_store_without_duplicating_and_hides_from_stores(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, "\"Task ID\",\"Created At\",\"Completed At\",\"Last Modified\",\"Name\",\"Assignee\",\"Due Date\",\"Notes\",\"Projects\",\"Priority\"\n"
            ."1,2025-03-01,2025-03-02,2025-03-02,\"Loja 02 - Trocar mouse\",,,\"linha 1\nlinha 2\",Lojas,High\n"
            ."2,2026-04-01,,2026-04-05,\"Ajuste contábil\",,,,\"Escritorio,Financeiro\",\n");
        $importer = app(AsanaImporter::class);
        $rows = $importer->read($path);
        $master = $this->master();

        $result = $importer->import($rows, ['Lojas' => 'Central', 'Escritorio' => 'Central'], ['2'], $master);
        $this->assertSame(['imported' => 2, 'open' => 1, 'skipped' => 0], $result);
        $this->assertSame(2, $importer->import($rows, [], [], $master)['skipped']);

        $old = Ticket::where('external_id', '1')->firstOrFail();
        $this->assertSame($this->b->id, $old->company_id);
        $this->assertSame('concluido', $old->status->value);
        $this->assertStringStartsWith('ID-2025-', $old->number);
        $this->assertSame('Lojas', $old->project->name);
        $this->actingAs($master)->get('/projetos')->assertSee('Escritorio');
        $this->get("/projetos/{$old->project_id}")->assertOk()->assertSee('Trocar mouse');
        $this->assertSame('Central', Ticket::where('external_id', '2')->firstOrFail()->company->trade_name);

        $shared = $this->member($this->b, 'requester', ['ticket_scope' => 'company']);
        $this->assertFalse(Ticket::visibleTo($shared)->whereKey($old->id)->exists());
        unlink($path);
    }

    public function test_email_opens_and_answers_tickets_only_for_registered_people(): void
    {
        $inbox = app(MailInbox::class);
        $mail = fn (string $id, string $from, string $subject, string $body = 'Parou tudo.', string $headers = '') => compact('from', 'subject', 'body', 'headers') + ['message_id' => $id];

        $this->assertSame('recusado', $inbox->process($mail('m1', 'estranho@exemplo.com', 'Oi')));
        $this->assertSame('ignorado', $inbox->process($mail('m2', $this->store->email, 'Fora do escritório', 'x', 'Auto-Submitted: auto-replied')));
        $this->assertSame('chamado', $inbox->process($mail('m3', $this->store->email, 'Re: Urgente: sem internet')));
        $this->assertSame('repetido', $inbox->process($mail('m3', $this->store->email, 'Re: Urgente: sem internet')));
        $ticket = Ticket::firstOrFail();
        $this->assertSame(['email', 'urgente'], [$ticket->origin, $ticket->priority->value]);

        $this->assertSame('resposta', $inbox->process($mail('m4', $this->support->email, "Re: [{$ticket->number}] x", "Já vejo.\n\nEm 1 de jan. Fulano escreveu:\n> antigo")));
        $this->assertSame('Já vejo.', $ticket->comments()->firstOrFail()->body);

        $outsider = $this->member($this->b, 'requester');
        $this->assertSame('recusado', $inbox->process($mail('m5', $outsider->email, "[{$ticket->number}] invadir")));
    }

    public function test_two_step_login_web_and_app(): void
    {
        $secret = app(TwoFactor::class)->newSecret();
        $this->store->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => ['abcde-fghij', 'klmno-pqrst']])->save();
        $login = ['email' => $this->store->email, 'password' => 'password'];

        $this->post('/entrar', $login)->assertRedirect('/verificacao');
        $this->assertGuest();
        $this->post('/verificacao', ['code' => '000000x'])->assertSessionHasErrors('code');
        $this->post('/verificacao', ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->store);
        $this->post('/sair');

        $this->postJson('/api/login', $login + ['device' => 't'])->assertStatus(422)->assertJson(['two_factor' => true]);
        $this->postJson('/api/login', $login + ['device' => 't', 'code' => 'abcde-fghij'])->assertOk()->assertJsonStructure(['token']);
        $this->postJson('/api/login', $login + ['device' => 't', 'code' => 'abcde-fghij'])->assertStatus(422);
    }

    public function test_turnstile_blocks_login_only_when_configured(): void
    {
        Settings::set('turnstile_site_key', 'site');
        Settings::set('turnstile_secret', 'segredo');
        Http::fake(['challenges.cloudflare.com/*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);
        $login = ['email' => $this->store->email, 'password' => 'password'];

        $this->get('/entrar')->assertSee('cf-turnstile')->assertHeader('content-security-policy');
        $this->post('/entrar', $login)->assertSessionHasErrors('cf-turnstile-response');
        $this->post('/entrar', $login + ['cf-turnstile-response' => 'a'])->assertSessionHasErrors('cf-turnstile-response');
        $this->post('/entrar', $login + ['cf-turnstile-response' => 'b'])->assertRedirect('/');
    }

    public function test_settings_are_for_master_and_secrets_are_encrypted(): void
    {
        $this->actingAs($this->support)->get('/configuracoes')->assertForbidden();
        $this->get('/importar-asana')->assertForbidden();

        $master = $this->master();
        $this->actingAs($master)->get('/configuracoes')->assertOk();
        $this->get('/importar-asana')->assertOk();
        $this->put('/configuracoes/email', ['smtp_host' => '', 'smtp_password' => 'segredo-smtp'])->assertSessionHasNoErrors();
        $this->assertNotSame('segredo-smtp', \DB::table('settings')->where('key', 'smtp_password')->value('value'));
        $this->assertSame('segredo-smtp', Settings::get('smtp_password'));
        $this->get('/minha-conta')->assertOk();
    }

    public function test_lista_do_projeto_como_no_asana(): void
    {
        $project = Project::create(['name' => 'Cupons', 'company_id' => $this->a->id]);
        $this->actingAs($this->support);

        foreach (['Loja 10', 'Loja 2'] as $title) {
            $this->post("/projetos/{$project->id}/itens", ['title' => $title])->assertSessionHasNoErrors();
        }
        [$ten, $two] = [Ticket::where('title', 'Loja 10')->sole(), Ticket::where('title', 'Loja 2')->sole()];

        // Sem arrastar, segue o nome como número
        $this->get("/projetos/{$project->id}")->assertOk()->assertSeeInOrder(['Loja 2', 'Loja 10']);
        $this->postJson("/projetos/{$project->id}/ordem", ['order' => [$ten->id, $two->id]])->assertOk();
        $this->get("/projetos/{$project->id}")->assertSeeInOrder(['Loja 10', 'Loja 2']);

        $this->post("/projetos/{$project->id}/itens/{$two->id}/registro", ['body' => '20 cupons de 25%'])->assertSessionHasNoErrors();
        $this->assertTrue($two->comments()->sole()->is_internal);
        $this->get("/projetos/{$project->id}?item={$two->id}")->assertSee('20 cupons de 25%');

        $this->post("/projetos/{$project->id}/itens/{$two->id}/concluir")->assertRedirect();
        $this->assertSame('concluido', $two->refresh()->status->value);
        $this->post("/projetos/{$project->id}/itens/{$two->id}/concluir");
        $this->assertSame('aberto', $two->refresh()->status->value);

        // A loja não vê o item, mesmo sendo dela; quem é de outra loja não mexe
        $this->actingAs($this->store)->get("/chamados/{$two->id}")->assertNotFound();
        $this->actingAs($this->member($this->b, 'support'))->post("/projetos/{$project->id}/itens/{$two->id}/registro", ['body' => 'x'])->assertNotFound();
    }

    public function test_item_do_projeto_pode_ser_atrelado_a_outra_loja(): void
    {
        $project = Project::create(['name' => 'Cupons']);
        $admin = User::factory()->create(['is_master' => true]);
        $this->actingAs($admin)->post("/projetos/{$project->id}/itens", ['title' => 'Item', 'company_id' => $this->a->id])->assertSessionHasNoErrors();
        $ticket = Ticket::where('title', 'Item')->sole();
        $this->post("/projetos/{$project->id}/itens/{$ticket->id}/registro", ['body' => 'Primeiro registro'])->assertSessionHasNoErrors();

        $this->post("/projetos/{$project->id}/itens/{$ticket->id}/loja", ['company_id' => $this->b->id])->assertSessionHasNoErrors();

        $this->assertSame($this->b->id, $ticket->refresh()->company_id);
        $this->assertSame([$this->b->id], $ticket->comments()->pluck('company_id')->all());
        $this->assertSame([$this->b->id], $ticket->events()->pluck('company_id')->unique()->values()->all());
        $this->get("/projetos/{$project->id}?item={$ticket->id}")->assertOk()->assertSee('Loja Beta')->assertSee('Primeiro registro');
    }

    public function test_loja_ve_so_os_itens_dela_em_projeto_liberado(): void
    {
        $project = Project::create(['name' => 'Cupons']);
        $admin = User::factory()->create(['is_master' => true]);
        $this->actingAs($admin)->post("/projetos/{$project->id}/itens", ['title' => 'Item da Alfa', 'company_id' => $this->a->id]);
        $this->post("/projetos/{$project->id}/itens", ['title' => 'Item da Beta', 'company_id' => $this->b->id]);
        $mine = Ticket::where('title', 'Item da Alfa')->sole();
        $this->post("/projetos/{$project->id}/itens/{$mine->id}/registro", ['body' => 'Vinte cupons enviados']);

        $this->actingAs($this->store)->get('/loja/projetos')->assertOk()->assertDontSee('Item da Alfa');

        $this->actingAs($admin)->post("/projetos/{$project->id}/loja")->assertSessionHasNoErrors();

        $this->actingAs($this->store)->get('/loja/projetos?item='.$mine->id)->assertOk()
            ->assertSee('Item da Alfa')->assertSee('Vinte cupons enviados')->assertDontSee('Item da Beta');
        $this->post("/projetos/{$project->id}/loja")->assertNotFound();
        $this->post("/projetos/{$project->id}/itens/{$mine->id}/registro", ['body' => 'x'])->assertNotFound();
    }

    public function test_projeto_com_acesso_marcado_so_abre_para_os_marcados(): void
    {
        $admin = User::factory()->create(['is_master' => true]);
        $project = Project::create(['name' => 'Restrito', 'company_id' => $this->a->id]);
        $this->actingAs($admin)->post("/projetos/{$project->id}/itens", ['title' => 'Folha de pagamento']);
        $item = Ticket::where('title', 'Folha de pagamento')->sole();

        // Sem marcação, o suporte da empresa vê como sempre
        $this->actingAs($this->support)->get("/projetos/{$project->id}")->assertOk();

        $group = UserGroup::create(['name' => 'Financeiro']);
        $group->users()->sync([$this->store->id]);
        $this->actingAs($admin)->post("/projetos/{$project->id}/acesso", ['groups' => [$group->id => 'view']])->assertSessionHasNoErrors();

        $this->actingAs($this->support)->get("/projetos/{$project->id}")->assertNotFound();
        $this->assertFalse(Ticket::visibleTo($this->support->fresh())->whereKey($item->id)->exists());

        // Marcado só para ver: enxerga, não escreve nem solicita
        $this->actingAs($this->store)->get('/loja/projetos')->assertOk()->assertSee('Folha de pagamento');
        $this->post("/chamados/{$item->id}/comentarios", ['body' => 'oi'])->assertForbidden();
        $this->post("/loja/projetos/{$project->id}", ['title' => 'Pedido'])->assertNotFound();
        $this->get('/grupos')->assertForbidden();
        $this->post("/projetos/{$project->id}/acesso", [])->assertForbidden();

        $this->actingAs($admin)->post("/projetos/{$project->id}/acesso", ['users' => [$this->store->id => 'participate']]);
        $this->actingAs($this->store->fresh())->post("/chamados/{$item->id}/comentarios", ['body' => 'Segue o anexo'])->assertSessionHasNoErrors();
        $this->post("/loja/projetos/{$project->id}", ['title' => 'Pedido novo'])->assertSessionHasNoErrors();
        $this->assertTrue(Ticket::where('title', 'Pedido novo')->exists());

        // Marcação no chamado vence a do projeto
        $this->actingAs($admin)->post("/chamados/{$item->id}/acesso", ['users' => [$this->support->id => 'participate']]);
        $this->assertTrue(Ticket::visibleTo($this->support->fresh())->whereKey($item->id)->exists());
        $this->assertFalse(Ticket::visibleTo($this->store->fresh())->whereKey($item->id)->exists());
        $this->actingAs($admin)->get("/chamados/{$item->id}/acesso")->assertOk();
        $this->get('/grupos')->assertOk()->assertSee('Financeiro');
    }

    public function test_cor_importancia_e_quadro_do_projeto(): void
    {
        $admin = User::factory()->create(['is_master' => true]);
        $this->actingAs($admin)->post('/projetos', ['name' => 'Urgente', 'color' => 'roxo', 'priority' => 'alta'])->assertSessionHasNoErrors();
        $project = Project::where('name', 'Urgente')->sole();
        $this->assertSame('roxo', $project->color);
        $this->post("/projetos/{$project->id}/aparencia", ['color' => 'azul', 'priority' => 'urgente'])->assertSessionHasNoErrors();
        $this->post("/projetos/{$project->id}/aparencia", ['color' => 'preto'])->assertSessionHasErrors('color');

        $this->post("/projetos/{$project->id}/itens", ['title' => 'Cartão do quadro', 'company_id' => $this->a->id]);
        $item = Ticket::where('title', 'Cartão do quadro')->sole();
        $this->get("/projetos/{$project->id}?view=quadro")->assertOk()->assertSee('Em andamento')->assertSee('Cartão do quadro');
        $this->postJson("/projetos/{$project->id}/itens/{$item->id}/mover", ['status' => 'doing', 'order' => [$item->id]])->assertOk();
        $this->assertSame('execucao', $item->refresh()->status->value);
        $this->postJson("/projetos/{$project->id}/itens/{$item->id}/mover", ['status' => 'done'])->assertOk();
        $this->assertSame('concluido', $item->refresh()->status->value);
        $this->post("/projetos/{$project->id}/itens/{$item->id}/importancia", ['priority' => 'alta'])->assertSessionHasNoErrors();
        $this->assertSame('alta', $item->refresh()->priority->value);
        $this->get('/projetos')->assertOk()->assertSee('pc-azul');
        $this->get("/projetos/{$project->id}?view=lista")->assertOk()->assertSee('Cartão do quadro');
    }
}
