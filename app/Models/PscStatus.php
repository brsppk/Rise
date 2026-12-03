<?php
// app/Models/PscStatus.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class PscStatus extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'psc_statuses';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'psc_id', 'status', 'comments', 'user_id'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function psc()
    {
        return $this->belongsTo(Psc::class, 'psc_id');
    }
}
