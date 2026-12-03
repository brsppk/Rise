<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * One roster entry of an EDT training. Sync stores EVERY entry; scopeVisible() hides repeated CNICs.
 */
class EdtParticipant extends Model
{
    use SoftDeletes;

    protected $table = 'edt_participants';

    protected $fillable = [
        'edt_id', 'member_no', 'member_uid', 'participant_name', 'cnic_no', 'category',
        'participant_status', 'contact_no', 'trade',
        'nominee_name', 'nominee_cnic', 'nominee_contact_no', 'source',
    ];

    protected static function booted(): void
    {
        // Keep the comparable CNIC (digits only) in step with cnic_no
        static::saving(function (EdtParticipant $p) {
            $p->cnic_key = static::makeCnicKey($p->cnic_no);
        });
    }

    /** 13 digits, or null when the CNIC is missing/incomplete (such entries are never treated as duplicates). */
    public static function makeCnicKey(?string $cnic): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $cnic);

        return strlen($digits) === 13 ? $digits : null;
    }

    /**
     * Only one entry per CNIC is shown: the one in the EARLIEST training (then the lowest id).
     * Entries without a valid CNIC are always shown.
     */
    public function scopeVisible(Builder $query): Builder
    {
        $canonical = DB::table('edt_participants as p')
            ->join('edts as e', 'e.id', '=', 'p.edt_id')
            ->whereNull('e.deleted_at')
            ->whereNull('p.deleted_at')
            ->whereNotNull('p.cnic_key')
            ->orderBy('p.cnic_key')
            ->orderBy('e.submitted_at')
            ->orderBy('p.id')
            ->selectRaw('distinct on (p.cnic_key) p.id');

        return $query->where(function ($w) use ($canonical) {
            $w->whereNull('edt_participants.cnic_key')
                ->orWhereIn('edt_participants.id', $canonical);
        });
    }

    public function edt()
    {
        return $this->belongsTo(Edt::class, 'edt_id');
    }
}