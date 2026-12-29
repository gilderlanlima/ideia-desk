<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class TicketEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['company_id', 'ticket_id', 'user_id', 'type', 'description'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('A linha do tempo não é alterada.'));
        static::deleting(fn () => throw new LogicException('A linha do tempo não é apagada.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
