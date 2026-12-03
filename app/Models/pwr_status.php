<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use OwenIt\Auditing\Contracts\Auditable;

class pwr_status extends Model implements Auditable
{
    use HasUuids;
    use \OwenIt\Auditing\Auditable;
    protected $table = 'pwr_statuses';


       protected $fillable = [
        'id',
        'pwr_id',
        'status',
        'comments',
        'user_id'
    ];

      public function pwrData()
    {
        return $this->belongsTo(PWRData::class, 'pwr_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
