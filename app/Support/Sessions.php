<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class Sessions
{
    /** Encerra as sessões do usuário (menos a informada). */
    public static function endFor(User $user, ?string $except = null): void
    {
        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))
            ->delete();

        // O app no celular também é desconectado (menos o aparelho que fez a troca)
        $current = $user->currentAccessToken();
        $user->tokens()->when($current?->id ?? null, fn ($q, $id) => $q->where('id', '!=', $id))->delete();
    }
}
