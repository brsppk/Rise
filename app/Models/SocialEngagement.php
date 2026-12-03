<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class SocialEngagement extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = [
        'activity_title',
        'activity_date',
        'district_id',
        'tehsil_id',
        'event_type',
        'event_level',
        'venue',
        'attendance_male',
        'attendance_female',
        'total_participants',
        'participants',
        'status',
        'rejection_reason',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'participants' => 'array',
        'activity_date' => 'date',
    ];

    public function documents(): HasMany
    {
        return $this->hasMany(SocialEngagementDocument::class);
    }

    public function statuses(): HasMany
    {
        return $this->hasMany(SocialEngagementStatus::class);
    }

    public function district()
    {
        return $this->belongsTo(Location::class, 'district_id');
    }

    public function tehsil()
    {
        return $this->belongsTo(Location::class, 'tehsil_id');
    }

    public function uc()
    {
        return $this->belongsTo(Location::class, 'uc_id');
    }

    public function village()
    {
        return $this->belongsTo(Location::class, 'village_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
