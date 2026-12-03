<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class LipData extends Model implements Auditable
{
    protected $table = 'lip_data';
    use \OwenIt\Auditing\Auditable;
    
    protected $fillable = [
        'lip_number', 'entry_date', 'cnic', 'full_name', 'contact_no',
        'age', 'gender', 'business_name', 'business_exists', 'business_start_date',
        'current_investment', 'education', 'who_will_work', 'previous_experience',
        'muhalla_tanzeem', 'dehi_tanzeem', 'family_number', 'poverty_score',
        'total_members', 'male_members', 'female_members', 'working_age_members',
        'current_income_total', 'own_capital', 'expected_income', 'total_income',
        'total_expenses', 'beneficiary_name', 'status', 'rejection_reason',
        'pwr_data_id', 'district_id', 'tehsil_id', 'uc_id', 'village_id',
        'created_by', 'approved_by', 'approved_at'
    ];
    
    protected $casts = [
        'entry_date' => 'date',
        'business_exists' => 'boolean',
        'business_start_date' => 'date',
        'current_investment' => 'decimal:2',
        'poverty_score' => 'decimal:2',
        'current_income_total' => 'decimal:2',
        'own_capital' => 'decimal:2',
        'expected_income' => 'decimal:2',
        'total_income' => 'decimal:2',
        'total_expenses' => 'decimal:2',
        'approved_at' => 'datetime',
    ];
    
    const STATUS_DRAFT = 'draft';
    const STATUS_FORWARDED = 'forwarded';
    const STATUS_PENDING = 'pending';
    const STATUS_UNDER_REVIEW = 'under_review';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    
    // Generate LIP number: LIP-2024-00001
    public static function generateLipNumber()
    {
        $year = date('Y');
        $lastLip = self::whereYear('created_at', $year)
            ->orderBy('id', 'desc')
            ->first();
        
        if (!$lastLip) {
            $number = 1;
        } else {
            $lastNumber = intval(substr($lastLip->lip_number, -5));
            $number = $lastNumber + 1;
        }
        
        return sprintf('LIP-%s-%05d', $year, $number);
    }
    
    // Relationships
    public function earnings(): HasMany
    {
        return $this->hasMany(LipEarning::class, 'lip_data_id');
    }
    
    public function expenses(): HasMany
    {
        return $this->hasMany(LipExpense::class, 'lip_data_id');
    }
    
    public function materials(): HasMany
    {
        return $this->hasMany(LipMaterial::class, 'lip_data_id');
    }
    
    public function skills(): HasMany
    {
        return $this->hasMany(LipSkill::class, 'lip_data_id');
    }
    
    public function pwrData(): BelongsTo
    {
        return $this->belongsTo(PWRData::class, 'pwr_data_id');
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

    public function statuses(): HasMany
    {
        return $this->hasMany(LipStatus::class, 'lip_data_id')->orderBy('created_at', 'desc');
    }
    
    // Scopes
    public function scopeDraft($query)
    {
        return $query->where('status', self::STATUS_DRAFT);
    }
    
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeForwarded($query)
    {
        return $query->where('status', self::STATUS_FORWARDED);
    }

    public function scopeUnderReview($query)
    {
        return $query->where('status', self::STATUS_UNDER_REVIEW);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }
    
    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }
    
    // Check if user can edit
   
public function canBeEditedBy($user)
{
    if ($this->status === self::STATUS_APPROVED) {
        return false;
    }

    if ($user->hasRole('admin') || $user->hasRole('Admin') || $user->hasRole('head_office')) {
        return true;
    }

    // District staff and DPC: can edit any record in their own district,
    // regardless of who created it, in any status except approved.
    if ($user->hasAnyRole(['district_staff', 'dpc'])) {
        return $this->district_id === $user->district_id;
    }

    return false;
}
 
    // Check if user can approve/reject
    public function canBeApprovedBy($user)
    {
        return ($user->hasRole('admin') || $user->hasRole('Admin') || $user->hasRole('head_office')) 
            && $this->status === self::STATUS_FORWARDED;
    }
}