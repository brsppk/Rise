<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LipStatus extends Model
{
    protected $table = 'lip_statuses';

    protected $fillable = [
        'lip_data_id', 'status', 'comments', 'user_id'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lipData(): BelongsTo
    {
        return $this->belongsTo(LipData::class, 'lip_data_id');
    }
}
