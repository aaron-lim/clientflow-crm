<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstalledModule extends Model
{
    protected $fillable = [
        'module_key',
        'enabled',
        'installed_at',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'installed_at' => 'datetime',
        ];
    }
}
