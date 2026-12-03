<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TvetData extends Model
{
    protected $table = 'tvet_data';

    protected $fillable = [
        'tvet_number', 'entry_date', 'full_name', 'sex', 'age', 'cnic',
        'disability', 'education_level', 'training_trade', 'contact_no',
        'current_working_status', 'nature_of_work', 'current_monthly_income',
        'post_training_plan', 'potential_employers', 'self_employment_supporter',
        'self_employment_location', 'expected_monthly_income', 'business_name',
        'completed_tvet_course', 'completed_tvet_organization',
        'age_between_18_35', 'fitness', 'market_suitable', 'attend_full_duration',
        'travel_training', 'livelihood_remarks',
        'district_id', 'tehsil_id', 'uc_id', 'village_id',
        'created_by', 'approved_by', 'approved_at', 'status', 'rejection_reason', 'completion_status'
    ];

    protected $casts = [
        'entry_date' => 'date',
        'disability' => 'boolean',
        'current_monthly_income' => 'decimal:2',
        'expected_monthly_income' => 'decimal:2',
        'completed_tvet_course' => 'boolean',
        'age_between_18_35' => 'boolean',
        'fitness' => 'boolean',
        'market_suitable' => 'boolean',
        'attend_full_duration' => 'boolean',
        'travel_training' => 'boolean',
        'approved_at' => 'datetime',
    ];

    const STATUS_DRAFT = 'draft';
    const STATUS_FORWARDED = 'forwarded';
    const STATUS_UNDER_REVIEW = 'under_review';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const COMPLETION_NOT_STARTED = 'not_started';
    const COMPLETION_CONTINUING = 'continuing';
    const COMPLETION_COMPLETED = 'completed';
    const COMPLETION_DROPPED_OUT = 'dropped_out';

    public static function generateTvetNumber()
    {
        $year = date('Y');
        $last = self::whereYear('created_at', $year)
            ->orderBy('id', 'desc')
            ->first();

        $next = 1;
        if ($last && preg_match('/-(\d{5})$/', $last->tvet_number, $matches)) {
            $next = intval($matches[1]) + 1;
        }

        return sprintf('TVET-%s-%05d', $year, $next);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TvetDocument::class, 'tvet_data_id');
    }

    public function statuses(): HasMany
    {
        return $this->hasMany(TvetStatus::class, 'tvet_data_id')->orderBy('created_at', 'desc');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'district_id');
    }

    public function tehsil(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'tehsil_id');
    }

    public function uc(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'uc_id');
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'village_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function canBeEditedBy($user)
    {
        if ($this->status === self::STATUS_APPROVED) {
            return false;
        }
        // Use user's permissions list to avoid PermissionDoesNotExist when permission not seeded
        $userPermissions = collect();
        try {
            $userPermissions = $user->getAllPermissions()->pluck('name');
        } catch (\Exception $e) {
            // ignore and treat as empty
        }

        if ($user->hasAnyRole(['admin', 'Admin', 'head_office', 'head-office', 'Head Office']) || $userPermissions->contains('tevet-edit')) {
            return true;
        }

        if ($user->hasRole('district_staff') || $user->hasRole('dpc')) {
            if ($this->district_id && $user->district_id && $this->district_id === $user->district_id) {
                return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_UNDER_REVIEW, self::STATUS_REJECTED]);
            }
        }

        return false;
    }

    public function canBeApprovedBy($user)
    {
        // Check user's permissions via their permissions list to avoid exceptions
        $userPermissions = collect();
        try {
            $userPermissions = $user->getAllPermissions()->pluck('name');
        } catch (\Exception $e) {
            // ignore and treat as empty
        }

        return ($user->hasAnyRole(['admin', 'Admin', 'head_office', 'head-office', 'Head Office']) || $userPermissions->contains('tevet-approve'))
            && $this->status === self::STATUS_FORWARDED;
    }
public function canUpdateCompletionStatusBy($user)
{
    $userPermissions = collect();
    try {
        $userPermissions = $user->getAllPermissions()->pluck('name');
    } catch (\Exception $e) {
        // ignore and treat as empty
    }

    return ($user->hasAnyRole(['admin', 'Admin', 'head_office', 'head-office', 'Head Office']) || $userPermissions->contains('tevet-approve'))
        && $this->status === self::STATUS_APPROVED;
}

}
