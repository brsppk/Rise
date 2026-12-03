<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use OwenIt\Auditing\Contracts\Auditable;

class PWRData extends Model implements Auditable
{
    use HasUuids;
    use \OwenIt\Auditing\Auditable;
    protected $table = 'pwr_data';

    protected $fillable = [
        'unique_key',
        'project_id',
        'project_name',
        'form_id',
        'submission_id',
        'submitted_at',
        'district_id',
        'tehsil_id',
        'uc_id',
        'village_id',
        'household_name',
        'contact_no',
        'cnic',
        'justification',
        'wealth_ranking',
        'enumerator_name',
        'designation',
        'collection_date',
        'meeting_picture',
        'form_picture',
        'parent_key',
        'idx',
        'status'
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'collection_date' => 'date'
    ];

    // Relationships with Location model
    public function district()
    {
        return $this->belongsTo(Location::class, 'district_id')->where('type', 1);
    }

    public function tehsil()
    {
        return $this->belongsTo(Location::class, 'tehsil_id')->where('type', 2);
    }

    public function uc()
    {
        return $this->belongsTo(Location::class, 'uc_id')->where('type', 3);
    }

    public function village()
    {
        return $this->belongsTo(Location::class, 'village_id')->where('type', 4);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'forwarded');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'under_review');
    }

    public function scopeArchived($query)
    {
        return $query->where('status', 'approved');
    }

    // Accessors for location names
    public function getDistrictNameAttribute()
    {
        return $this->district ? $this->district->name : null;
    }

    public function getTehsilNameAttribute()
    {
        return $this->tehsil ? $this->tehsil->name : null;
    }

    public function getUcNameAttribute()
    {
        return $this->uc ? $this->uc->name : null;
    }

    public function getVillageNameAttribute()
    {
        return $this->village ? $this->village->name : null;
    }


    public function statuses()
    {
        return $this->hasMany(pwr_status::class, 'pwr_id')->orderBy('created_at', 'desc');
    }
}
