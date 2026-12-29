<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    private const PERMISSIONS = [
        'companies.view' => ['Ver dados da empresa', false],
        'users.view' => ['Ver usuários da empresa', true],
    ];

    private const ROLES = [
        'support' => ['Suporte / Help Desk', ['companies.view', 'users.view']],
        'manager' => ['Gestor / Supervisor', ['companies.view']],
        'requester' => ['Solicitante', []],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $key => [$name, $grantable]) {
            Permission::updateOrCreate(['key' => $key], ['name' => $name, 'grantable' => $grantable]);
        }

        foreach (self::ROLES as $key => [$name, $permissions]) {
            Role::updateOrCreate(['key' => $key], ['name' => $name])
                ->permissions()->sync(Permission::whereIn('key', $permissions)->pluck('id'));
        }
    }
}
