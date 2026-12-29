<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiTest extends TestCase
{
    private Company $a;

    private Company $b;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->a = Company::factory()->create(['trade_name' => 'Loja Alfa', 'legal_name' => 'Alfa']);
        $this->b = Company::factory()->create(['trade_name' => 'Loja Beta', 'legal_name' => 'Beta']);
    }

    /** Cada chamada com o token de um usuário, sem reaproveitar a autenticação anterior. */
    private function as(User $user): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($user->createToken('teste')->plainTextToken);
    }

    public function test_token_is_required_and_login_issues_one(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $user = $this->member($this->a, 'requester', user: User::factory()->create(['password' => 'Certa#123']));

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'errada', 'device' => 'iPhone'])->assertStatus(422);
        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'Certa#123', 'device' => 'iPhone'])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('companies.0.name', 'Loja Alfa')
            ->assertJsonCount(1, 'companies')->assertJsonPath('can_see_equipment', false);
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_app_flow_keeps_isolation_and_internal_notes(): void
    {
        $requester = $this->member($this->a, 'requester');
        $support = $this->member($this->a, 'support');
        Equipment::create(['company_id' => $this->a->id, 'type' => 'computador', 'name' => 'PC', 'anydesk' => '123456789']);

        $id = $this->as($requester)->post('/api/tickets', [
            'company_id' => $this->a->id, 'title' => 'Sem rede', 'description' => 'Caiu', 'urgent' => 1,
            'photos' => [UploadedFile::fake()->image('f.jpg')],
        ], ['Accept' => 'application/json'])->assertCreated()->json('id');

        $this->as($support)->postJson("/api/tickets/{$id}/assume")->assertOk();
        $this->as($support)->postJson("/api/tickets/{$id}/comments", ['body' => 'Segredo', 'internal' => true])->assertCreated();
        $this->as($support)->getJson("/api/tickets/{$id}")->assertOk()->assertJsonPath('machines.0.anydesk', '123456789');

        $seen = $this->as($requester)->getJson("/api/tickets/{$id}")->assertOk()->assertJsonPath('machines', [])->assertJsonPath('can.attend', false);
        $this->assertStringNotContainsString('Segredo', $seen->getContent());
        $this->assertStringNotContainsString('123456789', $this->as($requester)->getJson('/api/equipment')->assertOk()->getContent());
        $this->as($requester)->patchJson("/api/tickets/{$id}", ['status' => 'concluido', 'priority' => 'normal'])->assertForbidden();

        $photo = Ticket::find($id)->attachments()->firstOrFail();
        $this->as($requester)->get("/api/tickets/{$id}/photos/{$photo->id}")->assertOk();

        $outsider = $this->member($this->b, 'support');
        $this->as($outsider)->getJson("/api/tickets/{$id}")->assertNotFound();
        $this->as($outsider)->getJson("/api/tickets/{$id}/photos/{$photo->id}")->assertNotFound();
        $this->as($outsider)->getJson('/api/tickets?view=todos')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_deactivated_account_loses_access(): void
    {
        $user = $this->member($this->a, 'requester');
        $token = $user->createToken('x')->plainTextToken;
        $user->update(['is_active' => false]);

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
        $this->assertSame(0, $user->tokens()->count());
    }
}
