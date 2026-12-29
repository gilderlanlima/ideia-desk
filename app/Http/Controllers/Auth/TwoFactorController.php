<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactor;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactor $twoFactor) {}

    public function challenge(Request $request): View|RedirectResponse
    {
        return $this->pending($request) ? view('auth.two-factor') : redirect()->route('login');
    }

    public function verify(Request $request): RedirectResponse
    {
        $pending = $this->pending($request);
        if (! $pending) {
            return redirect()->route('login');
        }

        $code = $request->validate(['code' => ['required', 'string', 'max:20']])['code'];
        $key = "2fa|{$pending['id']}";
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        $user = User::where('is_active', true)->find($pending['id']);
        if (! $user || ! $this->twoFactor->verify($user, $code)) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['code' => 'Código incorreto.']);
        }

        RateLimiter::clear($key);
        $request->session()->forget('two_factor');
        Auth::login($user, $pending['remember']);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        Audit::log('auth.login');

        return redirect()->intended(route('dashboard'));
    }

    /** Gera o segredo; só passa a valer depois de confirmado com um código. */
    public function enable(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $request->user()->forceFill(['two_factor_secret' => $this->twoFactor->newSecret(), 'two_factor_confirmed_at' => null])->save();

        return redirect()->route('profile');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();
        $code = $request->validate(['code' => ['required', 'string', 'max:10']])['code'];
        abort_unless($user->two_factor_secret, 404);

        if (! $this->twoFactor->verifyTotp($user, $user->two_factor_secret, $code)) {
            throw ValidationException::withMessages(['code' => 'Código incorreto. Confira o relógio do celular.']);
        }

        $codes = $this->twoFactor->recoveryCodes();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $codes])->save();
        Audit::log('auth.2fa_on', $user);

        return redirect()->route('profile')->with('status', 'Verificação em duas etapas ligada.')->with('recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate(['current_password' => ['required', 'current_password']]);
        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();
        Audit::log('auth.2fa_off', $request->user());

        return redirect()->route('profile')->with('status', 'Verificação em duas etapas desligada.');
    }

    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get('two_factor');

        // A senha conferida vale por 10 minutos
        return $pending && $pending['at'] > now()->subMinutes(10)->timestamp ? $pending : null;
    }
}
