<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    public const STATUSES = ['afazer' => 'A fazer', 'fazendo' => 'Em andamento', 'feito' => 'Concluído'];

    public const PRIORITIES = ['baixa' => 'Baixa', 'normal' => 'Normal', 'alta' => 'Alta'];

    protected $fillable = ['project_id', 'title', 'description', 'status', 'priority', 'assignee_id', 'due_date', 'position', 'completed_at'];

    protected $attributes = ['status' => 'afazer', 'priority' => 'normal'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'completed_at' => 'datetime'];
    }

    public function moveTo(string $status): void
    {
        $this->status = $status;
        $this->completed_at = $status === 'feito' ? ($this->completed_at ?? now()) : null;
    }

    public function isLate(): bool
    {
        return $this->status !== 'feito' && $this->due_date && $this->due_date->toDateString() < now(config('ideiadesk.timezone'))->toDateString();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
