<?php

namespace Tests;

use App\Models\Company;
use App\Models\Membership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    protected function master(): User
    {
        $user = User::factory()->create();
        $user->is_master = true;
        $user->save();

        return $user;
    }

    protected function member(Company $company, string $role, array $extra = [], ?User $user = null): User
    {
        $user ??= User::factory()->create();

        $membership = Membership::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => Role::where('key', $role)->value('id'),
        ]);
        $membership->extraPermissions()->sync(Permission::whereIn('key', $extra)->pluck('id'));
        $user->forgetMemberships();

        return $user;
    }
}
