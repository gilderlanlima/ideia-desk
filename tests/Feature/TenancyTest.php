<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    private Company $a;

    private Company $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = Company::factory()->create(['trade_name' => 'Otica Alfa', 'legal_name' => 'Alfa Ltda']);
        $this->b = Company::factory()->create(['trade_name' => 'Otica Beta', 'legal_name' => 'Beta Ltda']);
    }

    public function test_company_a_cannot_reach_company_b_by_url(): void
    {
        $this->actingAs($this->member($this->a, 'manager'));

        $this->get("/empresas/{$this->a->id}")->assertOk();
        $this->get("/empresas/{$this->b->id}")->assertNotFound();
        $this->get("/empresas/{$this->b->id}/logo")->assertNotFound();
        $this->get('/empresas')->assertSee('Otica Alfa')->assertDontSee('Otica Beta');
        $this->get('/empresas?q=Beta')->assertDontSee('Otica Beta');
    }

    public function test_company_switcher_refuses_an_unauthorized_company(): void
    {
        $this->actingAs($this->member($this->a, 'manager'))
            ->post('/empresa-atual', ['company_id' => $this->b->id])->assertNotFound();
    }

    public function test_forged_session_company_is_ignored(): void
    {
        $this->actingAs($this->member($this->a, 'manager'))
            ->withSession(['current_company_id' => $this->b->id])
            ->get('/')->assertOk()->assertSee('Otica Alfa')->assertDontSee('Otica Beta');
    }

    public function test_user_with_two_companies_can_switch(): void
    {
        $user = $this->member($this->a, 'manager');
        $this->member($this->b, 'manager', user: $user);

        $this->actingAs($user)->post('/empresa-atual', ['company_id' => $this->b->id])->assertRedirect('/');
        $this->get('/')->assertSee('Otica Beta');
    }

    public function test_requester_sees_no_administration(): void
    {
        $this->actingAs($this->member($this->a, 'requester'));

        $this->get('/empresas')->assertForbidden();
        $this->get('/usuarios')->assertForbidden();
        $this->get('/auditoria')->assertForbidden();
        $this->get("/empresas/{$this->a->id}")->assertNotFound();
    }

    public function test_manager_cannot_change_anything(): void
    {
        $manager = $this->member($this->a, 'manager');
        $this->actingAs($manager);

        $this->get('/empresas/create')->assertForbidden();
        $this->put("/empresas/{$this->a->id}", ['trade_name' => 'Mudou', 'legal_name' => 'Mudou', 'timezone' => 'America/Sao_Paulo'])->assertForbidden();
        $this->post('/usuarios', [])->assertForbidden();
        $this->post("/usuarios/{$manager->id}/vinculos", [])->assertForbidden();
        $this->assertSame('Otica Alfa', $this->a->fresh()->trade_name);
    }

    public function test_support_sees_only_authorized_companies_and_their_people(): void
    {
        $support = $this->member($this->a, 'support');
        $this->member($this->a, 'requester', user: User::factory()->create(['name' => 'Pessoa da Alfa']));
        $this->member($this->b, 'requester', user: User::factory()->create(['name' => 'Pessoa da Beta']));
        $this->actingAs($support);

        $this->get('/empresas')->assertSee('Otica Alfa')->assertDontSee('Otica Beta');
        $this->get('/usuarios')->assertSee('Pessoa da Alfa')->assertDontSee('Pessoa da Beta');
    }

    public function test_shared_user_does_not_leak_the_other_company(): void
    {
        $shared = User::factory()->create(['name' => 'Pessoa Compartilhada']);
        $this->member($this->a, 'requester', user: $shared);
        $this->member($this->b, 'requester', user: $shared);

        $this->actingAs($this->member($this->a, 'manager', ['users.view']))
            ->get('/usuarios')->assertSee('Pessoa Compartilhada')->assertDontSee('Otica Beta');
    }

    public function test_extra_permission_applies_only_to_its_company(): void
    {
        $manager = $this->member($this->a, 'manager', ['users.view']);
        $this->member($this->b, 'manager', user: $manager);

        $this->assertTrue($manager->hasPermission('users.view', $this->a));
        $this->assertFalse($manager->hasPermission('users.view', $this->b));
    }

    public function test_inactive_company_disappears_for_its_users(): void
    {
        $user = $this->member($this->a, 'manager');
        $this->a->update(['is_active' => false]);

        $this->actingAs($user)->get("/empresas/{$this->a->id}")->assertNotFound();
    }

    public function test_master_registers_company_and_membership(): void
    {
        Storage::fake('local');
        $this->actingAs($this->master());

        $this->post('/empresas', [
            'trade_name' => 'Gama', 'legal_name' => 'Gama Ltda', 'cnpj' => '11.222.333/0001-81',
            'timezone' => 'America/Sao_Paulo', 'is_active' => 1,
            'logo' => UploadedFile::fake()->image('logo.png', 100, 100),
        ])->assertSessionHasNoErrors();

        $company = Company::where('cnpj', '11222333000181')->firstOrFail();
        Storage::disk('local')->assertExists($company->logo_path);

        $user = User::factory()->create();
        $role = \App\Models\Role::where('key', 'requester')->value('id');
        $this->post("/usuarios/{$user->id}/vinculos", ['company_id' => $company->id, 'role_id' => $role, 'ticket_scope' => 'company'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('company_user', ['company_id' => $company->id, 'user_id' => $user->id, 'ticket_scope' => 'company']);
    }

    public function test_invalid_cnpj_and_svg_logo_are_refused(): void
    {
        $this->actingAs($this->master())->post('/empresas', [
            'trade_name' => 'X', 'legal_name' => 'X', 'cnpj' => '11.222.333/0001-00', 'timezone' => 'America/Sao_Paulo',
            'logo' => UploadedFile::fake()->create('x.svg', 1, 'image/svg+xml'),
        ])->assertSessionHasErrors(['cnpj', 'logo']);
    }

    public function test_membership_of_another_user_cannot_be_removed_through_the_url(): void
    {
        $victim = $this->member($this->a, 'requester');
        $other = User::factory()->create();
        $membership = Membership::where('user_id', $victim->id)->firstOrFail();

        $this->actingAs($this->master())->delete("/usuarios/{$other->id}/vinculos/{$membership->id}")->assertNotFound();
        $this->assertDatabaseHas('company_user', ['id' => $membership->id]);
    }

    public function test_master_cannot_lock_himself_out(): void
    {
        $master = $this->master();

        $this->actingAs($master)->put("/usuarios/{$master->id}", ['name' => $master->name, 'email' => $master->email])
            ->assertSessionHasErrors('is_master');
        $this->assertTrue($master->fresh()->is_active);
    }

    public function test_master_is_not_narrowed_when_there_is_a_single_company(): void
    {
        $this->b->delete();
        User::factory()->create(['name' => 'Ainda Sem Empresa']);

        $this->actingAs($this->master())->get('/usuarios')->assertSee('Ainda Sem Empresa');
    }

    public function test_login_does_not_send_a_non_master_back_to_an_admin_page(): void
    {
        $user = $this->member($this->a, 'requester', user: User::factory()->create(['password' => 'Certa#123']));

        $this->get('/usuarios')->assertRedirect('/entrar');
        $this->post('/entrar', ['email' => $user->email, 'password' => 'Certa#123'])->assertRedirect('/');
    }

    public function test_new_user_can_be_linked_on_creation(): void
    {
        $this->actingAs($this->master())->post('/usuarios', [
            'name' => 'Loja', 'email' => 'loja@example.com', 'is_active' => 1,
            'password' => 'Segredo#999', 'password_confirmation' => 'Segredo#999',
            'company_id' => $this->a->id, 'role_id' => \App\Models\Role::where('key', 'requester')->value('id'),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('company_user', ['company_id' => $this->a->id, 'user_id' => User::where('email', 'loja@example.com')->value('id')]);
    }

    public function test_every_screen_renders_for_the_master(): void
    {
        $master = $this->master();
        $user = $this->member($this->a, 'requester');
        $this->actingAs($master);

        foreach (['/', '/empresas', '/empresas/create', "/empresas/{$this->a->id}", "/empresas/{$this->a->id}/edit",
            '/usuarios', '/usuarios/create', "/usuarios/{$user->id}/edit", '/auditoria', '/minha-conta'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
