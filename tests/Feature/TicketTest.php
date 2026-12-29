<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Company;
use App\Models\Membership;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketTest extends TestCase
{
    private Company $a;

    private Company $b;

    private User $requester;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->a = Company::factory()->create(['trade_name' => 'Loja Alfa', 'legal_name' => 'Alfa']);
        $this->b = Company::factory()->create(['trade_name' => 'Loja Beta', 'legal_name' => 'Beta']);
        $this->requester = $this->member($this->a, 'requester');
    }

    private function open(User $user, Company $company, array $extra = []): Ticket
    {
        $this->actingAs($user)->post('/chamados', $extra + [
            'company_id' => $company->id, 'title' => 'Impressora parada', 'description' => 'Não imprime.', 'urgent' => 0,
        ])->assertSessionHasNoErrors()->assertRedirect();

        return Ticket::latest('id')->firstOrFail();
    }

    public function test_requester_opens_an_urgent_ticket_with_photo(): void
    {
        $ticket = $this->open($this->requester, $this->a, ['urgent' => 1, 'photos' => [UploadedFile::fake()->image('tela.png', 3000, 1500)]]);

        $this->assertMatchesRegularExpression('/^ID-\d{4}-000001$/', $ticket->number);
        $this->assertSame('urgente', $ticket->priority->value);
        $photo = $ticket->attachments()->firstOrFail();
        Storage::disk('local')->assertExists($photo->path);
        [$width] = getimagesizefromstring(Storage::disk('local')->get($photo->path));
        $this->assertSame(2000, $width);
        $this->get("/chamados/{$ticket->id}")->assertOk()->assertSee('Impressora parada')->assertSee($ticket->number);
        $this->get("/chamados/{$ticket->id}/fotos/{$photo->id}")->assertOk();
    }

    public function test_numbers_are_sequential_and_unique(): void
    {
        $first = $this->open($this->requester, $this->a);
        $second = $this->open($this->requester, $this->a);

        $this->assertSame((int) substr($first->number, -6) + 1, (int) substr($second->number, -6));
    }

    public function test_file_that_is_not_an_image_is_refused(): void
    {
        $this->actingAs($this->requester)->post('/chamados', [
            'company_id' => $this->a->id, 'title' => 'x', 'description' => 'y', 'urgent' => 0,
            'photos' => [UploadedFile::fake()->create('virus.php', 5, 'application/x-php')],
        ])->assertSessionHasErrors('photos.0');
        $this->assertSame(0, Ticket::count());
    }

    public function test_another_company_cannot_see_open_comment_or_download(): void
    {
        $ticket = $this->open($this->requester, $this->a, ['photos' => [UploadedFile::fake()->image('a.jpg')]]);
        $photo = $ticket->attachments()->firstOrFail();

        foreach (['requester', 'manager', 'support'] as $role) {
            $this->actingAs($this->member($this->b, $role));
            $this->get('/chamados?ver=todos')->assertDontSee('Impressora parada');
            $this->get("/chamados/{$ticket->id}")->assertNotFound();
            $this->get("/chamados/{$ticket->id}/fotos/{$photo->id}")->assertNotFound();
            $this->post("/chamados/{$ticket->id}/comentarios", ['body' => 'oi'])->assertNotFound();
        }

        $this->actingAs($this->requester)->post('/chamados', [
            'company_id' => $this->b->id, 'title' => 'x', 'description' => 'y', 'urgent' => 0,
        ])->assertNotFound();
    }

    public function test_requester_sees_only_own_unless_granted_the_whole_company(): void
    {
        $ticket = $this->open($this->requester, $this->a);
        $colleague = $this->member($this->a, 'requester');

        $this->actingAs($colleague)->get("/chamados/{$ticket->id}")->assertNotFound();

        Membership::where('user_id', $colleague->id)->update(['ticket_scope' => 'company']);
        $colleague->forgetMemberships();
        $this->actingAs($colleague)->get("/chamados/{$ticket->id}")->assertOk();
    }

    public function test_internal_note_and_its_photo_are_hidden_from_requester(): void
    {
        $ticket = $this->open($this->requester, $this->a);
        $support = $this->member($this->a, 'support');

        $this->actingAs($support)->post("/chamados/{$ticket->id}/comentarios", [
            'body' => 'Segredo interno', 'internal' => 1, 'photos' => [UploadedFile::fake()->image('n.jpg')],
        ])->assertSessionHasNoErrors();
        $photo = $ticket->attachments()->firstOrFail();

        $this->actingAs($this->requester)->get("/chamados/{$ticket->id}")->assertOk()->assertDontSee('Segredo interno');
        $this->get("/chamados/{$ticket->id}/fotos/{$photo->id}")->assertNotFound();
        $this->actingAs($this->member($this->a, 'manager'))->get("/chamados/{$ticket->id}")->assertSee('Segredo interno');
    }

    public function test_requester_cannot_mark_a_comment_as_internal_nor_change_status(): void
    {
        $ticket = $this->open($this->requester, $this->a);

        $this->post("/chamados/{$ticket->id}/comentarios", ['body' => 'tentativa', 'internal' => 1]);
        $this->assertFalse($ticket->comments()->firstOrFail()->is_internal);

        $this->put("/chamados/{$ticket->id}", ['status' => 'concluido', 'priority' => 'normal'])->assertForbidden();
        $this->post("/chamados/{$ticket->id}/assumir")->assertForbidden();
    }

    public function test_manager_only_follows(): void
    {
        $ticket = $this->open($this->requester, $this->a);
        $this->actingAs($this->member($this->a, 'manager'));

        $this->get("/chamados/{$ticket->id}")->assertOk()->assertDontSee('Assumir chamado');
        $this->get('/chamados/novo')->assertForbidden();
        $this->post("/chamados/{$ticket->id}/comentarios", ['body' => 'x'])->assertForbidden();
        $this->put("/chamados/{$ticket->id}", ['status' => 'aberto', 'priority' => 'normal'])->assertForbidden();
    }

    public function test_full_cycle_is_recorded_in_the_timeline(): void
    {
        $ticket = $this->open($this->requester, $this->a);
        $support = $this->member($this->a, 'support');

        $this->actingAs($support)->post("/chamados/{$ticket->id}/assumir")->assertRedirect();
        $this->put("/chamados/{$ticket->id}", ['status' => 'aguardando_solicitante', 'priority' => 'alta', 'assignee_id' => $support->id, 'due_date' => '2027-01-05'])->assertSessionHasNoErrors();

        $this->actingAs($this->requester)->post("/chamados/{$ticket->id}/comentarios", ['body' => 'Segue a informação']);
        $this->assertSame(TicketStatus::Atendimento, $ticket->fresh()->status);

        $this->actingAs($support)->put("/chamados/{$ticket->id}", ['status' => 'resolvido', 'priority' => 'alta', 'assignee_id' => $support->id]);
        $this->actingAs($this->requester)->post("/chamados/{$ticket->id}/confirmacao", ['solved' => 1])->assertRedirect();

        $ticket->refresh();
        $this->assertSame(TicketStatus::Concluido, $ticket->status);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertNotNull($ticket->closed_at);
        $this->assertGreaterThanOrEqual(7, $ticket->events()->count());
        $this->post("/chamados/{$ticket->id}/comentarios", ['body' => 'depois'])->assertForbidden();
        $this->get("/chamados/{$ticket->id}")->assertOk();
        $this->get('/')->assertOk();
    }
}
