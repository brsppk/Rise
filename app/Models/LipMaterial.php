<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LipMaterial extends Model
{
    protected $table = 'lip_materials';
    
    protected $fillable = [
        'lip_data_id', 'item_no', 'name_detail', 'quantity', 'unit_price', 'total_cost'
    ];
    
    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];
    
    public function lipData(): BelongsTo
    {
        return $this->belongsTo(LipData::class, 'lip_data_id');
    }
}