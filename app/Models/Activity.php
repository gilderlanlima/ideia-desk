<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Diário de trabalho: o que foi feito (ou está por fazer), com ou sem chamado. */
class Activity extends Model
{
    protected $fillable = ['user_id', 'company_id', 'category_id', 'description', 'is_done', 'minutes', 'happened_on'];

    protected $attributes = ['is_done' => true];

    protected function casts(): array
    {
        return ['is_done' => 'boolean', 'happened_on' => 'date'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
