<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IggBulkReport extends Model
{
    protected $fillable = ['user_id', 'filters', 'status', 'total_records', 'processed_records', 'file_path', 'error_message'];
    protected $casts = ['filters' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}