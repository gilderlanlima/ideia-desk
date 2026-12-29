<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\Turnstile;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const ATTEMPTS = 5;

    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:180'],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $request->validate(Turnstile::rules());

        $key = 'login|'.Str::lower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS)) {
            Audit::log('auth.blocked', changes: ['email' => $data['email']]);

            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        // Conta desativada responde igual a senha errada
        if (! Auth::validate($data + ['is_active' => true])) {
            RateLimiter::hit($key, 60);
            Audit::log('auth.failed', changes: ['email' => $data['email']]);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        $user = Auth::getLastAttempted();

        // Com duas etapas ligadas, a senha certa ainda não entra
        if ($user->two_factor_confirmed_at) {
            $request->session()->regenerate();
            $request->session()->put('two_factor', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => now()->timestamp]);

            return redirect()->route('two-factor');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->saveQuietly();
        Audit::log('auth.login');

        return redirect()->to($this->destination($request));
    }

    /**
     * Volta para a página pedida antes do login, menos para uma tela de administração
     * quando quem entrou não é master (daria "sem permissão" logo de cara).
     */
    private function destination(Request $request): string
    {
        $intended = $request->session()->pull('url.intended');
        $administrative = preg_match('#^/(usuarios|empresas|auditoria)(/|$)#', (string) parse_url((string) $intended, PHP_URL_PATH));

        return $intended && (! $administrative || $request->user()->is_master) ? $intended : route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Audit::log('auth.logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
