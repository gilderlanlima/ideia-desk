<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\Equipment;
use App\Models\User;

class EquipmentPolicy
{
    private const SEE = ['support', 'manager'];

    /** Inventário é do suporte e do gestor. A loja só escolhe o equipamento ao abrir chamado. */
    public function viewAny(User $user): bool
    {
        return $user->is_master || $user->activeMemberships()->contains(fn ($m) => in_array($m->role->key, self::SEE, true));
    }

    public function view(User $user, Equipment $equipment): bool
    {
        return $user->is_master || in_array($user->membershipFor($equipment->company_id)?->role->key, self::SEE, true);
    }

    /** Cadastrar, editar e ver os códigos de acesso remoto. */
    public function createIn(User $user, Company $company): bool
    {
        return $company->is_active && ($user->is_master || $user->membershipFor($company)?->role->key === 'support');
    }

    public function update(User $user, Equipment $equipment): bool
    {
        return $user->is_master || $user->membershipFor($equipment->company_id)?->role->key === 'support';
    }
}
