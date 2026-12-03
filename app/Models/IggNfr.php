<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IggNfr extends Model
{
    use HasUuids;

    public const TYPE_PROCUREMENT = 'procurement';
    public const TYPE_APPROVED = 'approved';

    protected $table = 'igg_nfrs';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'reference_no',
        'type',
        'service_charge_per_beneficiary',
        'status',
        'generated_by',
        'generated_at',
        'voided_by',
        'voided_at',
        'void_reason',
        'file_path',
    ];

    protected $casts = [
        'service_charge_per_beneficiary' => 'decimal:2',
        'generated_at' => 'datetime',
        'voided_at' => 'datetime',
    ];
protected ?Collection $breakdownCache = null;
    // ============ TYPE CONFIG (single place to change stage mapping) ============

    public static function types(): array
    {
        return [self::TYPE_PROCUREMENT, self::TYPE_APPROVED];
    }

    /**
     * The igg.status value that feeds each NFR type.
     * Procurement & Distribution stage is stored as 'under_review' in the backend.
     */
    public static function stageStatus(string $type): string
    {
        return $type === self::TYPE_PROCUREMENT ? 'under_review' : 'approved';
    }

    /** igg column holding the link to the NFR of this type. */
    public static function linkColumn(string $type): string
    {
        return $type === self::TYPE_PROCUREMENT ? 'procurement_nfr_id' : 'nfr_id';
    }

    /** igg column holding the inclusion timestamp for this NFR type. */
    public static function includedColumn(string $type): string
    {
        return $type === self::TYPE_PROCUREMENT ? 'procurement_nfr_included_at' : 'nfr_included_at';
    }

    public static function labelFor(string $type): string
    {
        return $type === self::TYPE_PROCUREMENT ? 'Procurement & Distribution' : 'Approved';
    }

    /** Prefix per type. Approved keeps the original NFR-YYYY-MM-### numbering. */
    public static function referencePrefix(string $type): string
    {
        return $type === self::TYPE_PROCUREMENT ? 'NFR-PD-' : 'NFR-';
    }

    public function typeLabel(): string
    {
        return self::labelFor($this->nfrType());
    }

    public function nfrType(): string
    {
        return $this->type ?: self::TYPE_APPROVED;
    }

    // ============ RELATIONSHIPS ============

    public function beneficiaries(): HasMany
    {
        return $this->hasMany(IGG::class, self::linkColumn($this->nfrType()));
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function isVoid(): bool
    {
        return $this->status === 'void';
    }

    public function beneficiariesCount(): int
    {
        return $this->beneficiaries()->count();
    }

    public function totalGrossAmount(): float
    {
        return (float) $this->beneficiaries()->sum('amount');
    }

    public function charges(): HasMany
{
    return $this->hasMany(IggNfrCharge::class, 'igg_nfr_id');
}

/** Charge per beneficiary for a provider; falls back to the legacy single charge. */
public function chargeFor(?string $providerId): float
{
    $this->loadMissing('charges');
    $row = $providerId ? $this->charges->firstWhere('payment_provider_id', $providerId) : null;

    return $row ? (float) $row->service_charge_per_beneficiary : (float) $this->service_charge_per_beneficiary;
}

/** One row per payment system: count, gross, charge per beneficiary, total charge, net. */
public function providerBreakdown(): Collection
{
    if ($this->breakdownCache) {
        return $this->breakdownCache;
    }

    $rows = $this->beneficiaries()
        ->select('payment_provider_id', DB::raw('COUNT(*) as cnt'), DB::raw('SUM(amount) as gross'))
        ->groupBy('payment_provider_id')
        ->get();

    $providers = PaymentProvider::whereIn('id', $rows->pluck('payment_provider_id')->filter())->get()->keyBy('id');

    return $this->breakdownCache = $rows->map(function ($r) use ($providers) {
        $count = (int) $r->cnt;
        $gross = (float) $r->gross;
        $pid = $r->payment_provider_id;
        $charge = $this->chargeFor($pid);

        return [
            'provider_id' => $pid,
            'name' => $pid ? ($providers->get($pid)?->name ?? 'Unspecified') : 'Unspecified',
            'count' => $count,
            'gross' => $gross,
            'charge_per' => $charge,
            'total_charge' => $count * $charge,
            'net' => $gross - ($count * $charge),
        ];
    })->sortBy('name')->values();
}

public function totalServiceCharge(): float
{
    return (float) $this->providerBreakdown()->sum('total_charge');
}

    public function totalNetAmount(): float
    {
        return $this->totalGrossAmount() - $this->totalServiceCharge();
    }

    /**
     * District-wise summary: [district_id => ['name' => ..., 'count' => ..., 'total' => ...]]
     */
    public function districtBreakdown()
    {
        return $this->beneficiaries()
            ->with('district:id,name')
            ->get()
            ->groupBy('district_id')
            ->map(function ($group) {
                return [
                    'name' => $group->first()->district->name ?? 'N/A',
                    'count' => $group->count(),
                    'total' => $group->sum('amount'),
                ];
            })
            ->sortBy('name')
            ->values();
    }

    public function districtNamesList(): string
    {
        return $this->districtBreakdown()->pluck('name')->implode(' & ');
    }
}