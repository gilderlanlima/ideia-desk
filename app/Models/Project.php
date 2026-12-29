<?php

namespace App\Models;

use App\Support\Staff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = ['company_id', 'name', 'description', 'is_archived'];

    protected function casts(): array
    {
        return ['is_archived' => 'boolean'];
    }

    /** Projetos são da equipe: o suporte vê os das empresas dele; sem empresa, só o master. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->is_master) {
            return $query;
        }

        return $query->whereIn('company_id', $user->activeMemberships()->filter(fn ($m) => $m->role->key === 'support')->pluck('company_id'));
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** Chamados ligados ao projeto (o histórico do Asana). */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** Quem pode receber tarefa deste projeto. */
    public function members()
    {
        return User::where('is_active', true)
            ->where(fn ($q) => $q->where('is_master', true)->when($this->company_id, fn ($w) => $w->orWhereHas('memberships', fn ($m) => $m
                ->where('company_id', $this->company_id)->whereHas('role', fn ($r) => $r->where('key', 'support')))))
            ->orderBy('name')->get();
    }
}
