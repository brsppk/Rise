<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class IggNfrCharge extends Model
{
    use HasUuids;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['igg_nfr_id', 'payment_provider_id', 'service_charge_per_beneficiary'];

    protected $casts = ['service_charge_per_beneficiary' => 'decimal:2'];
}