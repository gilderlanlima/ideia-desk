<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Support\Access;
use App\Support\Staff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = ['company_id', 'name', 'description', 'is_archived', 'visible_to_stores', 'color', 'priority'];

    public const COLORS = ['verde' => 'Verde', 'azul' => 'Azul', 'roxo' => 'Roxo', 'rosa' => 'Rosa', 'vermelho' => 'Vermelho', 'laranja' => 'Laranja', 'amarelo' => 'Amarelo', 'cinza' => 'Cinza'];

    protected $attributes = ['color' => 'verde', 'priority' => 'normal'];

    protected function casts(): array
    {
        return ['is_archived' => 'boolean', 'visible_to_stores' => 'boolean', 'priority' => TicketPriority::class];
    }

    /** Projetos são da equipe: o suporte vê os das empresas dele; sem empresa, só o master. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->is_master) {
            return $query;
        }

        $mine = $user->activeMemberships()->filter(fn ($m) => $m->role->key === 'support')->pluck('company_id');

        return $query->where(fn (Builder $q) => $q->whereIn('projects.id', Access::myProjects($user))
            ->orWhere(fn (Builder $d) => $d->whereNotIn('projects.id', Access::restrictedProjects())->whereIn('company_id', $mine)));
    }

    /** Itens que a loja enxerga: só de projeto liberado e só os atrelados a uma empresa da pessoa. */
    public static function itemsForStore(User $user): Builder
    {
        $companies = $user->activeMemberships()->pluck('company_id');
        $shared = self::where('visible_to_stores', true)->select('id');

        return Ticket::query()
            ->where(fn (Builder $q) => $q->whereIn('tickets.id', Access::myTickets($user)->whereIn('ticket_id', Ticket::whereNotNull('project_id')->select('id')))
                ->orWhere(fn (Builder $n) => $n->whereNotIn('tickets.id', Access::restrictedTickets())
                    ->where(fn (Builder $w) => $w->whereIn('project_id', Access::myProjects($user))
                        ->orWhere(fn (Builder $l) => $l->whereIn('company_id', $companies)->whereIn('project_id', $shared)))))
            ->whereNotIn('project_id', self::where('is_archived', true)->select('id'));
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
