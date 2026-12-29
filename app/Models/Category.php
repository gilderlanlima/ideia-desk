<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public static function options()
    {
        return self::where('is_active', true)->orderByRaw("name = 'Outros', name")->get(['id', 'name']);
    }
}
