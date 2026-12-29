<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    // is_master fica fora de propósito: só é definido explicitamente
    protected $fillable = ['name', 'email', 'password', 'phone', 'is_active'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    // Iguais aos padrões do banco, para valerem antes de recarregar
    protected $attributes = ['is_active' => true, 'is_master' => false];

    private ?Collection $membershipCache = null;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_master' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_user');
    }

    /** Vínculos em empresas ativas, carregados uma vez por requisição. */
    public function activeMemberships(): Collection
    {
        return $this->membershipCache ??= $this->memberships()
            ->whereHas('company', fn (Builder $q) => $q->where('is_active', true))
            ->with(['company', 'role.permissions', 'extraPermissions'])
            ->get();
    }

    public function forgetMemberships(): void
    {
        $this->membershipCache = null;
    }

    public function membershipFor(Company|int $company): ?Membership
    {
        $id = $company instanceof Company ? $company->id : $company;

        return $this->activeMemberships()->firstWhere('company_id', $id);
    }

    /** Sem empresa: vale se algum vínculo conceder. Com empresa: só aquele vínculo. */
    public function hasPermission(string $permission, Company|int|null $company = null): bool
    {
        if ($this->is_master) {
            return true;
        }

        if ($company !== null) {
            return (bool) $this->membershipFor($company)?->grants($permission);
        }

        return $this->activeMemberships()->contains(fn (Membership $m) => $m->grants($permission));
    }

    /** @return array<int, int> */
    public function companyIdsWith(string $permission): array
    {
        return $this->activeMemberships()
            ->filter(fn (Membership $m) => $m->grants($permission))
            ->pluck('company_id')->all();
    }

    /** Pessoas que este usuário pode listar. */
    public function scopeVisibleTo(Builder $query, User $viewer): Builder
    {
        if ($viewer->is_master) {
            return $query;
        }

        $ids = $viewer->companyIdsWith('users.view');

        return $query->where('is_master', false)
            ->whereHas('memberships', fn (Builder $q) => $q->whereIn('company_id', $ids));
    }
}
