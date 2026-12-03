<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LipSkill extends Model
{
    protected $table = 'lip_skills';
    
    protected $fillable = [
        'lip_data_id', 'name', 'relation', 'skill_name'
    ];
    
    public function lipData(): BelongsTo
    {
        return $this->belongsTo(LipData::class, 'lip_data_id');
    }
}