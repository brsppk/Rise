<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EdtStatus extends Model
{
    protected $table = 'edt_statuses';

    protected $fillable = ['edt_id', 'status', 'comments', 'user_id'];

    public function edt()
    {
        return $this->belongsTo(Edt::class, 'edt_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
