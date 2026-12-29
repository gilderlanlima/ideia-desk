<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;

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

    public static function rules(): array
    {
        $text = fn (int $max) => ['nullable', 'string', "max:{$max}"];

        return [
            'company_id' => ['required', 'integer'],
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'name' => ['required', 'string', 'max:120'],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
            'sector' => $text(80), 'user_name' => $text(120), 'brand' => $text(80), 'model' => $text(120),
            'serial' => $text(80), 'asset_tag' => $text(40), 'os' => $text(80), 'notes' => $text(5000),
            'anydesk' => ['nullable', 'string', 'max:60', 'regex:/^[\w @.\-]+$/'],
            'teamviewer' => ['nullable', 'string', 'max:60', 'regex:/^[\d ]+$/'],
            'ip' => ['nullable', 'ip'],
            'purchased_at' => ['nullable', 'date_format:Y-m-d'],
            'warranty_until' => ['nullable', 'date_format:Y-m-d'],
        ];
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
