<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class License extends Model
{
    protected $fillable = ['installed_at', 'expires_at', 'signature', 'meta'];
    protected $casts = [
        'installed_at' => 'datetime',
        'expires_at' => 'datetime',
        'meta' => 'array',
    ];
}
