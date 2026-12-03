<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LipExpense extends Model
{
    protected $table = 'lip_expenses';
    
    protected $fillable = [
        'lip_data_id', 'description', 'monthly_avg', 'yearly_avg'
    ];
    
    protected $casts = [
        'monthly_avg' => 'decimal:2',
        'yearly_avg' => 'decimal:2',
    ];
    
    public function lipData(): BelongsTo
    {
        return $this->belongsTo(LipData::class, 'lip_data_id');
    }
}