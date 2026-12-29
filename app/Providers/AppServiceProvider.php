<?php

namespace App\Providers;

use App\Models\Company;
use App\Models\User;
use App\Support\CurrentCompany;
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

        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols());

        // Gestão de empresas e usuários é exclusiva do master na Fase 1
        Gate::define('manage-platform', fn (User $user) => $user->is_master);
        Gate::define('view-companies', fn (User $user) => $user->hasPermission('companies.view'));
        Gate::define('view-company', fn (User $user, Company $company) => $user->hasPermission('companies.view', $company));
        Gate::define('view-users', fn (User $user) => $user->hasPermission('users.view'));

        RateLimiter::for('password', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
