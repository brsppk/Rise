<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TvetTrade extends Model
{
    protected $table = 'tvet_trades';

    protected $fillable = [
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}