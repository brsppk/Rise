<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class IGG extends Model implements Auditable
{
    use HasFactory, HasUuids, SoftDeletes;
     use \OwenIt\Auditing\Auditable;

    protected $table = 'igg';

    protected function normalizeCnic(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);

        return $digits !== null && $digits !== '' ? $digits : null;
    }

    protected function cnicMatches(?string $candidate, ?string $target): bool
    {
        if ($candidate === null || $target === null) {
            return false;
        }

        $normalizedCandidate = $this->normalizeCnic($candidate);
        $normalizedTarget = $this->normalizeCnic($target);

        return $normalizedCandidate !== null && $normalizedTarget !== null && $normalizedCandidate === $normalizedTarget;
    }

    protected function recordExistsById(string $modelClass, ?string $id): bool
    {
        if ($id === null || $id === '') {
            return false;
        }

        $query = $modelClass::query();

        if (in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)) {
            $query = $query->whereNull('deleted_at');
        }

        return $query->find($id) !== null;
    }

   

protected function hasMatchingCnic(string $modelClass, string $fieldName, ?string $iggCnic): bool
{
    if ($iggCnic === null || $iggCnic === '') {
        return false;
    }

    $allowedFields = ['cnic_no', 'member_cnic', 'cnic'];
    if (!in_array($fieldName, $allowedFields, true)) {
        return false;
    }

    $query = $modelClass::query();

    if (in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)) {
        $query = $query->whereNull('deleted_at');
    }

    return $query
        ->whereRaw("regexp_replace(\"{$fieldName}\", '\\D', '', 'g') = ?", [$iggCnic])
        ->exists();
}




    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
    'id',
    'lip_id',
    'district_id',
    'tehsil_id',
    'uc_id',
    'village_id',
    'beneficiary_name',
    'parentage',
    'contact_no',
    'cnic',
    'hh_id',
    'roster_id',
    'poverty_category',
    'preferred_trade_enterprise',
    'account_opening_status',
    'account_opening_date',
    'account_no',
    'vendor_name',          
    'vendor_company',       
    'vendor_contact_no',    
    'amount',
    'amount',
    'image_1',
    'image_2',
    'image_3',
    'image_4',
    'image_5',
    'image_6',
    'entry_date',
    'invoice_bill',
    'gender',
    'pwd_status',
    'status',
    'rejection_reason',
    'approved_by',
    'approved_at',
    'nfr_id',            
    'nfr_included_at',
    'procurement_nfr_id',
    'procurement_nfr_included_at',
    'payment_provider_id',
];

protected $casts = [
    'amount' => 'decimal:2',
    'entry_date' => 'date',
    'account_opening_date' => 'date',
    'deleted_at' => 'datetime',
    'approved_at' => 'datetime',
    'nfr_included_at' => 'datetime', 
    'procurement_nfr_included_at' => 'datetime',
];

    // ============ RELATIONSHIPS ============

    /**
     * Get district from Location model
     */
    public function district()
    {
        return $this->belongsTo(Location::class, 'district_id', 'id');
    }

    /**
     * Get tehsil from Location model
     */
    public function tehsil()
    {
        return $this->belongsTo(Location::class, 'tehsil_id', 'id');
    }

    /**
     * Get UC from Location model
     */
    public function uc()
    {
        return $this->belongsTo(Location::class, 'uc_id', 'id');
    }

    /**
     * Get village from Location model
     */
    public function village()
    {
        return $this->belongsTo(Location::class, 'village_id', 'id');
    }

    /**
     * Get household/PSC data by HH ID
     */
    public function household()
    {
        return $this->belongsTo(Psc::class, 'hh_id', 'id');
    }

    /**
     * Get roster member from PscMember by Roster ID
     */
    public function rosterMember()
    {
        return $this->belongsTo(PscMember::class, 'roster_id', 'id');
    }

    /**
     * Get IGG status history
     */
    public function statuses(): HasMany
    {
        return $this->hasMany(IGGStatus::class, 'igg_id');
    }

    /**
 * Get the user who approved this IGG record
 */
public function approvedBy()
{
    return $this->belongsTo(User::class, 'approved_by');
}

    /**
     * Check if IGG can be edited based on PSC/LIP/Member existence or matching CNIC
     */
    /**
 * Check if IGG can be edited: must not be approved (workflow lock),
 * AND must have a linked/matched PSC, Member, or LIP source record.
 */
public function canBeEdited(): bool
{
    if ($this->status === 'approved') {
        return false;
    }

    return $this->hasLinkedSourceRecord();
}

/**
 * Check if IGG has a linked PSC/LIP/Member record based on ID or matching CNIC
 */
protected function hasLinkedSourceRecord(): bool
{
    // Check if hh_id (PSC) exists
    if ($this->hh_id && $this->recordExistsById(Psc::class, $this->hh_id)) {
        return true;
    }

    // Check if roster_id (PscMember) exists
    if ($this->roster_id && $this->recordExistsById(PscMember::class, $this->roster_id)) {
        return true;
    }

    // Check if lip_id (LIP) exists
    if ($this->lip_id && $this->recordExistsById(LipData::class, $this->lip_id)) {
        return true;
    }

    $normalizedIggCnic = $this->normalizeCnic($this->cnic);

    if ($normalizedIggCnic) {
        if ($this->hasMatchingCnic(Psc::class, 'cnic_no', $normalizedIggCnic)) {
            return true;
        }

        if ($this->hasMatchingCnic(PscMember::class, 'member_cnic', $normalizedIggCnic)) {
            return true;
        }

        if ($this->hasMatchingCnic(LipData::class, 'cnic', $normalizedIggCnic)) {
            return true;
        }
    }

    return false;
}

    // ============ PSC FIELD LOCKING ============

    public function isLinkedToPscSource(): bool
    {
        return $this->getLinkedOrMatchedHouseholdRecord() !== null;
    }

    public function isPscFieldLocked(string $field): bool
    {
        $psc = $this->getLinkedOrMatchedHouseholdRecord();

        if (!$psc) {
            return false;
        }

        $pscFieldMap = [
            'beneficiary_name' => 'beneficiary_name',
            'cnic'             => 'cnic_no',
            'contact_no'       => 'contact_no',
            'district_id'      => 'district_id',
            'tehsil_id'        => 'tehsil_id',
            'uc_id'            => 'uc_id',
            'village_id'       => 'village_id',
            'gender'           => 'gender',
            'pwd_status'       => 'pwd_status',
        ];

        if (!isset($pscFieldMap[$field])) {
            return false;
        }

        return !empty($psc->{$pscFieldMap[$field]});
    }
    // ============ STAGE COMPLETENESS ============

    public function missingAccountTradeFields(): array
    {
        $missing = [];

        if (!$this->isPscFieldLocked('gender') && empty($this->gender)) {
            $missing[] = 'Gender';
        }
        if (!$this->isPscFieldLocked('pwd_status') && empty($this->pwd_status)) {
            $missing[] = 'PWD Status';
        }
        if (empty($this->account_no)) {
            $missing[] = 'Account No';
        }
        if (empty($this->account_opening_status)) {
            $missing[] = 'Account Status';
        }
        if (empty($this->account_opening_date)) {
            $missing[] = 'Date Opened';
        }
        if (empty($this->poverty_category)) {
            $missing[] = 'Poverty Category';
        }
        if (empty($this->preferred_trade_enterprise)) {
            $missing[] = 'Preferred Trade/Enterprise';
        }
        
        return $missing;
    }

    public function missingProcurementFields(): array
    {
        $missing = [];

        $imageLabels = [
            1 => 'Asset Receiving Form',
            2 => 'Asset Receiving Picture',
            3 => 'Vendor Payment Approval',
	    5 => 'LIP Form Picture',
            6 => 'Village Procurement Committee',
        ];

        foreach ($imageLabels as $i => $label) {
            if (empty($this->{"image_{$i}"})) {
                $missing[] = $label;
            }
        }

        if (empty($this->vendor_name)) {
            $missing[] = 'Vendor Name';
        }
        if (empty($this->vendor_company)) {
            $missing[] = 'Vendor Company';
        }
        if (empty($this->vendor_contact_no)) {
            $missing[] = 'Vendor Contact Number';
        }
        if (!$this->isPscFieldLocked('contact_no') && empty($this->contact_no)) {
            $missing[] = 'Contact No';
        }
        if (empty($this->parentage)) {
            $missing[] = 'Parentage';
        }

        return $missing;
    }

public static function familyHeadMap($iggs): array
{
    $hhIds = $iggs->pluck('hh_id')->filter()->unique()->values();

    $pscs = $hhIds->isEmpty()
        ? collect()
        : Psc::with(['members' => fn ($q) => $q->whereIn('head_flag', ['yes', '1'])])
            ->whereIn('id', $hhIds)
            ->get()
            ->keyBy('id');

    $map = [];
    foreach ($iggs as $igg) {
        $psc = $igg->hh_id ? $pscs->get($igg->hh_id) : null;

        if (!$psc) {
            $map[$igg->id] = ['name' => 'N/A', 'cnic' => 'N/A'];
            continue;
        }

        $headMember = $psc->members->first();

        $map[$igg->id] = [
            'name' => $psc->beneficiary_name ?: ($headMember->member_name ?? 'N/A'),
            'cnic' => $psc->cnic_no ?: 'N/A',
        ];
    }

    return $map;
}


public function nfr()
{
    return $this->belongsTo(IggNfr::class, 'nfr_id');
}

    /**
     * Get the household (PSC) record linked via hh_id, or matched by CNIC as a fallback.
     * Used for display purposes such as showing the household's geo-location on the map.
     */
    public function getLinkedOrMatchedHouseholdRecord(): ?Psc
    {
        if ($this->hh_id && $this->recordExistsById(Psc::class, $this->hh_id)) {
            return Psc::find($this->hh_id);
        }

        $normalizedIggCnic = $this->normalizeCnic($this->cnic);

        if ($normalizedIggCnic) {
            return Psc::query()
                ->whereNull('deleted_at')
                ->where(function ($query) use ($normalizedIggCnic) {
                    $query->where('cnic_no', $normalizedIggCnic)
                        ->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic_no, '-', ''), ' ', ''), '.', '') = ?", [$normalizedIggCnic]);
                })
                ->first();
        }

        return null;
    }

    public function getLinkedOrMatchedLipRecord(): ?LipData
    {
        if ($this->lip_id && $this->recordExistsById(LipData::class, $this->lip_id)) {
            return LipData::find($this->lip_id);
        }

        $normalizedIggCnic = $this->normalizeCnic($this->cnic);

        if ($normalizedIggCnic) {
            return LipData::query()
                ->where(function ($query) use ($normalizedIggCnic) {
                    $query->where('cnic', $normalizedIggCnic)
                        ->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic, '-', ''), ' ', ''), '.', '') = ?", [$normalizedIggCnic]);
                })
                ->first();
        }

        return null;
    }

    public function getRelatedRecordMatchDescription(string $source): string
    {
        if ($source === 'psc' && $this->hh_id && $this->recordExistsById(Psc::class, $this->hh_id)) {
            return 'Record exists in PSC using linked ID: ' . $this->hh_id;
        }

        if ($source === 'psc' && $this->cnic && $this->hasMatchingCnic(Psc::class, 'cnic_no', $this->normalizeCnic($this->cnic))) {
            return 'Record exists in PSC using matching CNIC: ' . $this->cnic;
        }

        if ($source === 'member' && $this->roster_id && $this->recordExistsById(PscMember::class, $this->roster_id)) {
            return 'Record exists in PSC Member using linked ID: ' . $this->roster_id;
        }

        if ($source === 'member' && $this->cnic && $this->hasMatchingCnic(PscMember::class, 'member_cnic', $this->normalizeCnic($this->cnic))) {
            return 'Record exists in PSC Member using matching CNIC: ' . $this->cnic;
        }

        if ($source === 'lip' && $this->lip_id && $this->recordExistsById(LipData::class, $this->lip_id)) {
            return 'Associated LIP record exists using linked ID: ' . $this->lip_id;
        }

        if ($source === 'lip' && $this->cnic && $this->hasMatchingCnic(LipData::class, 'cnic', $this->normalizeCnic($this->cnic))) {
            return 'Associated LIP record exists using matching CNIC: ' . $this->cnic;
        }

        return '';
    }

    /**
     * Get location name for display
     */
    public function getLocationStringAttribute(): string
    {
        $parts = [];
        if ($this->village) $parts[] = $this->village->name;
        if ($this->uc) $parts[] = $this->uc->name;
        if ($this->tehsil) $parts[] = $this->tehsil->name;
        if ($this->district) $parts[] = $this->district->name;
        
        return implode(' > ', array_reverse($parts)) ?: 'N/A';
    }

public function procurementNfr() { 
return $this->belongsTo(IggNfr::class, 'procurement_nfr_id'); 
}
public function paymentProvider()
{
    return $this->belongsTo(PaymentProvider::class, 'payment_provider_id');
}

}