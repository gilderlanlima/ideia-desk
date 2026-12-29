<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Ticket extends Model
{
    protected $fillable = ['company_id', 'number', 'requester_id', 'assignee_id', 'equipment_id', 'title', 'description', 'status', 'priority', 'origin', 'due_date'];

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

        $all = $own = [];
        foreach ($user->activeMemberships() as $m) {
            if ($m->role->key !== 'requester' || $m->ticket_scope === 'company') {
                $all[] = $m->company_id;
            } else {
                $own[] = $m->company_id;
            }
        }

        return $query->where(fn (Builder $q) => $q
            ->whereIn('company_id', $all)
            ->orWhere(fn (Builder $o) => $o->whereIn('company_id', $own)->where('requester_id', $user->id)));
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
