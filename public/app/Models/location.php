<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class location extends Model
{
    protected $fillable = [
        'name',
        'type',
        'parent_id',
    ];

    public function parent()
    {
        return $this->belongsTo(location::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(location::class, 'parent_id');
    }
}
