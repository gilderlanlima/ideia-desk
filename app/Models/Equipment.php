<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    protected $table = 'equipment';

    /** tipo => [nome, ícone] */
    public const TYPES = [
        'computador' => ['Computador', 'pc-display'],
        'notebook' => ['Notebook', 'laptop'],
        'monitor' => ['Monitor', 'display'],
        'impressora' => ['Impressora', 'printer'],
        'rede' => ['Rede (roteador, switch)', 'router'],
        'leitor' => ['Leitor de código', 'upc-scan'],
        'maquininha' => ['Maquininha de cartão', 'credit-card'],
        'nobreak' => ['Nobreak', 'battery-charging'],
        'celular' => ['Celular / tablet', 'phone'],
        'outro' => ['Outro', 'box'],
    ];

    public const STATUSES = ['em_uso' => 'Em uso', 'reserva' => 'Reserva', 'manutencao' => 'Em manutenção', 'baixado' => 'Baixado'];

    protected $fillable = ['company_id', 'type', 'name', 'sector', 'user_name', 'brand', 'model', 'serial', 'asset_tag',
        'anydesk', 'teamviewer', 'ip', 'os', 'status', 'purchased_at', 'warranty_until', 'notes'];

    protected $attributes = ['status' => 'em_uso'];

    protected function casts(): array
    {
        return ['purchased_at' => 'date', 'warranty_until' => 'date'];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->is_master ? $query : $query->whereIn('company_id', $user->activeMemberships()->pluck('company_id'));
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function icon(): string
    {
        return self::TYPES[$this->type][1] ?? 'box';
    }
}
