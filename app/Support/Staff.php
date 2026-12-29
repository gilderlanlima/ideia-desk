<?php

namespace App\Support;

use App\Models\User;

/** Equipe de atendimento: master ou quem é suporte em alguma empresa. */
class Staff
{
    public static function isStaff(User $user): bool
    {
        return $user->is_master || $user->activeMemberships()->contains(fn ($m) => $m->role->key === 'support');
    }

    /** Empresas em que a pessoa trabalha como equipe ou gestora (a loja não entra). */
    public static function managedCompanyIds(User $user, array $ids): array
    {
        if ($user->is_master) {
            return $ids;
        }

        $mine = $user->activeMemberships()->filter(fn ($m) => $m->role->key !== 'requester')->pluck('company_id')->all();

        return array_values(array_intersect($ids, $mine));
    }
}
