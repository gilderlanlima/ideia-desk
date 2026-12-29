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
    }
}
