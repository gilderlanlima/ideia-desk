<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected $fillable = [
        'legal_name', 'trade_name', 'unit_label', 'brand', 'code', 'cnpj', 'tax_regime', 'state_registration', 'manager_name', 'zip_code', 'street', 'number', 'complement',
        'district', 'city', 'state', 'phone', 'email', 'timezone', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'settings' => 'array'];
    }

    public const TAX_REGIMES = ['Simples Nacional', 'Lucro Presumido', 'Lucro Real', 'MEI'];

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /** Toda listagem de empresas passa por aqui. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->is_master) {
            return $query;
        }

        return $query->whereIn('id', $user->activeMemberships()->pluck('company_id'));
    }

    public function getFormattedCnpjAttribute(): ?string
    {
        return $this->cnpj
            ? preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $this->cnpj)
            : null;
    }
}
