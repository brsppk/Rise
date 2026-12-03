<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LipEarning extends Model
{
    protected $table = 'lip_earnings';
    
    protected $fillable = [
        'lip_data_id', 'person_name', 'source', 'monthly_amount', 'yearly_amount'
    ];
    
    protected $casts = [
        'monthly_amount' => 'decimal:2',
        'yearly_amount' => 'decimal:2',
    ];
    
    public function lipData(): BelongsTo
    {
        return $this->belongsTo(LipData::class, 'lip_data_id');
    }
}