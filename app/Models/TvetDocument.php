<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class TvetDocument extends Model
{
    protected $table = 'tvet_documents';

    protected $fillable = [
        'tvet_data_id',
        'type',
        'original_name',
        'file_path',
    ];

    protected $appends = ['url'];

    public function tvetData(): BelongsTo
    {
        return $this->belongsTo(TvetData::class, 'tvet_data_id');
    }

    public function getUrlAttribute()
    {
        // Generate URL using the app URL and the file path
        return url('storage/' . $this->file_path);
    }
}
