<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    public $timestamps = false;

    protected $fillable = ['key', 'name', 'grantable'];

    protected function casts(): array
    {
        return ['grantable' => 'boolean'];
    }
}
