<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TvetStatus extends Model
{
    protected $table = 'tvet_statuses';

    protected $fillable = [
        'tvet_data_id',
        'status',
        'comments',
        'user_id',
    ];

    public function tvetData(): BelongsTo
    {
        return $this->belongsTo(TvetData::class, 'tvet_data_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
