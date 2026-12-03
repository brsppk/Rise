<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** One EDT training (one ODK submission) with its roster of participants. */
class Edt extends Model
{
    use HasFactory, SoftDeletes, HasUuids;

    protected $table = 'edts';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'instance_id', 'submission_id', 'project_id', 'form_id', 'submitted_at',
        'district_id', 'tehsil_id', 'uc_id', 'village_id',
        'district_name', 'tehsil_name', 'uc_name', 'village_name', 'geo_location',
        'training_start_date', 'training_end_date', 'training_venue', 'participant_count',
        'ecrp_name', 'ecrp_contact_no',
        'attendance_sheet_1', 'attendance_sheet_2',
        'session_photo_1', 'session_photo_2', 'session_photo_3',
        'session_report_1', 'session_report_2',
        'session_group_picture',
        'status',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'training_start_date' => 'date',
        'training_end_date' => 'date',
        'participant_count' => 'integer',
        'deleted_at' => 'datetime',
    ];

    /** File columns => label shown on the view page */
    public const FILE_FIELDS = [
        'attendance_sheet_1' => 'Attendance Sheet (Page 1)',
        'attendance_sheet_2' => 'Attendance Sheet (Page 2)',
        'session_photo_1' => 'Session Photo 1',
        'session_photo_2' => 'Session Photo 2',
        'session_photo_3' => 'Session Photo 3',
        'session_group_picture' => 'Group Photo',
        'session_report_1' => 'Session Report (Page 1)',
        'session_report_2' => 'Session Report (Page 2)',
        
    ];

    public function participants()
    {
        return $this->hasMany(EdtParticipant::class, 'edt_id')->orderBy('member_no')->orderBy('id');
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

    public function statuses()
    {
        return $this->hasMany(EdtStatus::class, 'edt_id');
    }

    public function getDistrictLabelAttribute(): string
    {
        return trim($this->district?->name ?? $this->district_name ?? 'N/A');
    }

    public function getTehsilLabelAttribute(): string
    {
        return trim($this->tehsil?->name ?? $this->tehsil_name ?? 'N/A');
    }

    public function getUcLabelAttribute(): string
    {
        return trim($this->uc?->name ?? $this->uc_name ?? 'N/A');
    }

    public function getVillageLabelAttribute(): string
    {
        return trim($this->village?->name ?? $this->village_name ?? 'N/A');
    }
}