<?php

namespace App\Providers;

use App\Models\Company;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\Settings;
use Illuminate\Support\Facades\Queue;
use Throwable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentCompany::class);
    }

    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        Paginator::useBootstrapFive();
        $this->configureMail();
        // O processo da fila fica ligado: relê o e-mail a cada envio
        Queue::before(fn () => $this->configureMail());

        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols());

        // Gestão de empresas e usuários é exclusiva do master na Fase 1
        Gate::define('manage-platform', fn (User $user) => $user->is_master);
        Gate::define('view-companies', fn (User $user) => $user->hasPermission('companies.view'));
        Gate::define('view-company', fn (User $user, Company $company) => $user->hasPermission('companies.view', $company));
        Gate::define('view-users', fn (User $user) => $user->hasPermission('users.view'));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('password', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }

    /** O e-mail é configurado na tela, não no .env. */
    private function configureMail(): void
    {
        try {
            $host = Settings::get('smtp_host');
        } catch (Throwable) {
            return; // banco ainda não criado (instalação)
        }

        if (! $host) {
            return;
        }

        $port = (int) Settings::get('smtp_port', '587');
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => $port,
            'mail.mailers.smtp.scheme' => $port === 465 ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => Settings::get('smtp_user'),
            'mail.mailers.smtp.password' => Settings::get('smtp_password'),
            'mail.mailers.smtp.timeout' => 15,
            'mail.from.address' => Settings::get('mail_from', Settings::get('smtp_user')),
        ]);
        app('mail.manager')->forgetMailers();
    }
}
