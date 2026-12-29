<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_guest_is_sent_to_login(): void
    {
        foreach (['/', '/empresas', '/usuarios', '/auditoria', '/minha-conta'] as $url) {
            $this->get($url)->assertRedirect('/entrar');
        }
    }

    public function test_login_works_and_is_audited(): void
    {
        $user = User::factory()->create(['password' => 'Certa#123']);

        $this->post('/entrar', ['email' => $user->email, 'password' => 'Certa#123'])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.login', 'user_id' => $user->id]);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_inactive_account_cannot_login_nor_keep_session(): void
    {
        $user = User::factory()->create(['password' => 'Certa#123', 'is_active' => false]);

        $this->post('/entrar', ['email' => $user->email, 'password' => 'Certa#123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/')->assertRedirect('/entrar');
        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_failures(): void
    {
        $user = User::factory()->create(['password' => 'Certa#123']);

        foreach (range(1, 5) as $i) {
            $this->post('/entrar', ['email' => $user->email, 'password' => 'errada'])->assertSessionHasErrors('email');
        }

        // Nem a senha certa passa durante o bloqueio
        $this->post('/entrar', ['email' => $user->email, 'password' => 'Certa#123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.blocked']);
    }

    public function test_password_reset_does_not_reveal_who_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->post('/esqueci-a-senha', ['email' => $user->email])->getSession()->get('status');
        $unknown = $this->post('/esqueci-a-senha', ['email' => 'ninguem@example.com'])->getSession()->get('status');

        $this->assertSame($known, $unknown);
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->post('/redefinir-senha', [
                'token' => $notification->token, 'email' => $user->email,
                'password' => 'Outra#456x', 'password_confirmation' => 'Outra#456x',
            ])->assertRedirect('/entrar');

            return Hash::check('Outra#456x', $user->fresh()->password);
        });
    }

    public function test_weak_password_is_refused(): void
    {
        $user = User::factory()->create(['password' => 'Certa#123']);

        $this->actingAs($user)->put('/minha-conta/senha', [
            'current_password' => 'Certa#123', 'password' => 'fraca123', 'password_confirmation' => 'fraca123',
        ])->assertSessionHasErrors('password');
    }

    public function test_audit_log_cannot_be_changed_or_deleted(): void
    {
        $log = AuditLog::create(['event' => 'teste']);

        $this->assertThrows(fn () => $log->update(['event' => 'outro']), LogicException::class);
        $this->assertThrows(fn () => $log->delete(), LogicException::class);
    }

    public function test_password_never_reaches_the_audit_log(): void
    {
        $this->actingAs($this->master())->post('/usuarios', [
            'name' => 'Novo', 'email' => 'novo@example.com', 'is_active' => 1,
            'password' => 'Segredo#999', 'password_confirmation' => 'Segredo#999',
        ])->assertSessionHasNoErrors();

        $log = AuditLog::where('event', 'user.created')->firstOrFail();
        $this->assertArrayNotHasKey('password', $log->changes);
        $this->assertStringNotContainsString('Segredo', json_encode($log->changes));
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/entrar')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy');
    }
}
