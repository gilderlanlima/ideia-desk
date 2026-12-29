<?php

namespace App\Http\Controllers\Api;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TwoFactor;
use App\Support\Audit;
use App\Support\Sessions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const DAYS = 30;

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:180'],
            'password' => ['required', 'string', 'max:200'],
            'device' => ['required', 'string', 'max:80'],
            'code' => ['nullable', 'string', 'max:20'],
        ]);

        // Mesmo contador do site: não dá para tentar o dobro usando o app
        $key = 'login|'.Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        $user = User::where('email', $data['email'])->where('is_active', true)->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            Audit::log('auth.failed', changes: ['email' => $data['email'], 'origem' => 'app']);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if ($user->two_factor_confirmed_at) {
            if (empty($data['code'])) {
                return response()->json(['two_factor' => true, 'message' => 'Digite o código do autenticador.'], 422);
            }
            if (! app(TwoFactor::class)->verify($user, $data['code'])) {
                RateLimiter::hit($key, 60);
                throw ValidationException::withMessages(['code' => 'Código incorreto.']);
            }
        }

        RateLimiter::clear($key);
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        Audit::log('auth.login', changes: ['origem' => 'app', 'aparelho' => $data['device']], userId: $user->id);

        return response()->json(['token' => $user->createToken($data['device'], ['*'], now()->addDays(self::DAYS))->plainTextToken]);
    }

    public function logout(Request $request): JsonResponse
    {
        Audit::log('auth.logout', changes: ['origem' => 'app']);
        $request->user()->currentAccessToken()->delete();

        return response()->json(['ok' => true]);
    }

    public function password(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:sanctum'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::defaults()],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        Sessions::endFor($user);
        Audit::log('auth.password_changed', $user);

        return response()->json(['message' => 'Senha alterada. Os outros aparelhos foram desconectados.']);
    }

    /** Tudo que o app precisa para montar as telas, já conforme as permissões. */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $companies = Company::visibleTo($user)->where('is_active', true)->orderBy('trade_name')->get();
        $pairs = fn (array $cases) => array_map(fn ($c) => ['value' => $c->value, 'label' => $c->label()], $cases);

        return response()->json([
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'companies' => $companies->map(fn (Company $c) => [
                'id' => $c->id, 'name' => $c->trade_name, 'unit' => $c->unit_label,
                'can_open' => Gate::allows('createIn', [Ticket::class, $c]),
                'can_manage_equipment' => Gate::allows('createIn', [Equipment::class, $c]),
            ])->values(),
            'can_see_equipment' => Gate::allows('viewAny', Equipment::class),
            'options' => [
                'categories' => Category::options()->map(fn ($c) => ['value' => $c->id, 'label' => $c->name]),
                'statuses' => $pairs(TicketStatus::cases()),
                'priorities' => $pairs(TicketPriority::cases()),
                'equipment_types' => collect(Equipment::TYPES)->map(fn ($t, $key) => ['value' => $key, 'label' => $t[0]])->values(),
                'equipment_statuses' => collect(Equipment::STATUSES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            ],
            'version' => config('ideiadesk.version'),
        ]);
    }
}
