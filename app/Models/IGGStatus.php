<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class IGGStatus extends Model
{
    use HasUuids;
    
    protected $table = 'igg_statuses';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'igg_id',
        'status',
        'comments',
        'user_id',
    ];

    public function igg(): BelongsTo
    {
        return $this->belongsTo(IGG::class, 'igg_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
