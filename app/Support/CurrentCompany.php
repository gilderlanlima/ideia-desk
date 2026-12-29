<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Empresa escolhida no seletor. O valor da sessão nunca é confiado:
 * é conferido contra os vínculos do usuário a cada requisição.
 */
class CurrentCompany
{
    private const KEY = 'current_company_id';

    private ?Company $company = null;

    private Collection $available;

    public function __construct()
    {
        $this->available = collect();
    }

    public function resolve(User $user): void
    {
        $this->available = Company::visibleTo($user)->where('is_active', true)->orderBy('trade_name')->get();

        $this->company = $this->available->firstWhere('id', session(self::KEY));

        // Quem não pode ver "todas" fica sempre em uma das suas
        if (! $this->company && ! self::canSeeAll($user)) {
            $this->company = $this->available->first();
        }
    }

    public static function canSeeAll(User $user): bool
    {
        return $user->is_master
            || $user->activeMemberships()->contains(fn ($m) => $m->role->key === 'support');
    }

    public function select(?int $companyId): bool
    {
        if ($companyId === null) {
            session()->forget(self::KEY);

            return true;
        }

        if (! $this->available->contains('id', $companyId)) {
            return false;
        }

        session([self::KEY => $companyId]);

        return true;
    }

    public function get(): ?Company
    {
        return $this->company;
    }

    public function available(): Collection
    {
        return $this->available;
    }

    /** Ids que as consultas devem considerar. Vazio = nada a mostrar. */
    public function ids(): array
    {
        return $this->company ? [$this->company->id] : $this->available->pluck('id')->all();
    }
}
