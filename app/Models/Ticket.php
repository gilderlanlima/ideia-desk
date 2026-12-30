<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Support\Access;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Ticket extends Model
{
    protected $fillable = ['company_id', 'number', 'requester_id', 'assignee_id', 'equipment_id', 'title', 'description', 'status', 'priority', 'origin', 'due_date', 'category_id', 'external_id', 'project_id'];

    protected $attributes = ['status' => 'novo', 'priority' => 'normal', 'origin' => 'portal'];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'due_date' => 'date',
            'first_response_at' => 'datetime',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'response_due_at' => 'datetime',
            'resolve_due_at' => 'datetime',
            'paused_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Chamados não são apagados: cancele.'));
    }

    /**
     * Isolamento: master vê tudo; suporte e gestor, as empresas deles;
     * solicitante, os próprios ou os da empresa, conforme o vínculo.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->is_master) {
            return $query;
        }

        $all = $shared = $own = [];
        foreach ($user->activeMemberships() as $m) {
            if ($m->role->key !== 'requester') {
                $all[] = $m->company_id;
            } elseif ($m->ticket_scope === 'company') {
                $shared[] = $m->company_id;
            } else {
                $own[] = $m->company_id;
            }
        }

        $usual = fn (Builder $q) => $q
            ->whereIn('company_id', $all)
            // Histórico importado e itens de projeto são da equipe: a loja não vê
            ->orWhere(fn (Builder $s) => $s->whereIn('company_id', $shared)->whereNotIn('origin', ['asana', 'projeto']))
            ->orWhere(fn (Builder $o) => $o->whereIn('company_id', $own)->where('requester_id', $user->id));

        // Quem foi marcado entra; com alguém marcado, a regra de sempre deixa de valer
        return $query->where(fn (Builder $q) => $q
            ->whereIn('tickets.id', Access::myTickets($user))
            ->orWhere(fn (Builder $p) => $p->whereNotIn('tickets.id', Access::restrictedTickets())->whereIn('project_id', Access::myProjects($user)))
            ->orWhere(fn (Builder $d) => $d->whereNotIn('tickets.id', Access::restrictedTickets())
                ->where(fn (Builder $n) => $n->whereNull('project_id')->orWhereNotIn('project_id', Access::restrictedProjects()))
                ->where($usual)));
    }

    public const PHOTO_RULES = [
        'photos' => ['array', 'max:6'],
        'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=8000,max_height=8000'],
    ];

    /** Comentários e eventos em ordem, escondendo as notas internas quando for o caso. */
    public function timeline(bool $withInternal): Collection
    {
        $comments = $this->comments()->with(['user', 'attachments'])->when(! $withInternal, fn ($q) => $q->where('is_internal', false))->get();

        return $comments->concat($this->events()->with('user')->get())
            ->sortBy(fn ($item) => [$item->created_at->timestamp, $item instanceof TicketComment, $item->id])->values();
    }

    /** Lado da mensagem na conversa: quem pediu vê só as suas à direita; a equipe vê todas as da equipe. */
    public function isSentSide(TicketComment $comment, User $viewer): bool
    {
        return $comment->user_id === $viewer->id
            || ($viewer->id !== $this->requester_id && $comment->user_id !== $this->requester_id);
    }

    /** Quem pode ser responsável: masters e o suporte daquela empresa. */
    public function attendants(): Collection
    {
        return User::where('is_active', true)
            ->where(fn ($q) => $q->where('is_master', true)->orWhereHas('memberships', fn ($m) => $m
                ->where('company_id', $this->company_id)->whereHas('role', fn ($r) => $r->where('key', 'support'))))
            ->orderBy('name')->get();
    }

    /** Máquinas da loja com acesso remoto, a do chamado primeiro. */
    public function remoteMachines(): Collection
    {
        return Equipment::where('company_id', $this->company_id)->where('status', '!=', 'baixado')
            ->where(fn ($q) => $q->whereNotNull('anydesk')->orWhereNotNull('teamviewer'))->orderBy('name')->get()
            ->sortBy(fn ($e) => $e->id === $this->equipment_id ? 0 : 1)->values();
    }

    /** 'atrasado', 'vencendo' (menos de 2h) ou 'ok'; nulo quando não há prazo a cobrar. */
    public function slaState(): ?string
    {
        if (! $this->resolve_due_at || $this->status->isFinished() || $this->status === TicketStatus::Resolvido || $this->paused_at) {
            return null;
        }

        return match (true) {
            $this->resolve_due_at->isPast() => 'atrasado',
            $this->resolve_due_at->lessThan(now()->addHours(2)) => 'vencendo',
            default => 'ok',
        };
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class);
    }
}
