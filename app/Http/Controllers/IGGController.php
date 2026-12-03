<?php

namespace App\Http\Controllers;

use App\Models\IGG;
use App\Models\IGGStatus;
use App\Models\Location;
use App\Models\Psc;
use App\Models\PscMember;
use App\Models\LipData;
use App\Models\PaymentProvider;
use App\Models\NactaPerson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use App\Jobs\GenerateIggBulkReportJob;
use App\Models\IggBulkReport;
use Symfony\Component\Process\Process;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class IGGController extends Controller implements HasMiddleware
{
   public static function middleware(): array
{
    return [
        new Middleware('auth'),
        new Middleware('can:igg-list', only: ['index', 'getIggData', 'show']),
        new Middleware('can:igg-create', only: ['create', 'store']),
        new Middleware('can:igg-edit', only: ['edit', 'update']),
        new Middleware('can:igg-delete', only: ['destroy']),
    ];
}

    public function index(Request $request)
    {
        $filterOptions = $this->getFilterOptions();
        $status = $request->query('status', 'forwarded');
        if (!in_array($status, ['forwarded', 'under_review', 'igg_under_review', 'approved'])) {
            $status = 'forwarded';
        }
        return view('content.apps.igg.igg-index', compact('filterOptions', 'status'));
    }

    public function getIggData(Request $request)
    {
        $length = (int) $request->input('length', 10);
        $start = max(0, (int) $request->input('start', 0));
        $showAll = $length === -1;

        if ($showAll) {
            set_time_limit(300);
            ini_set('memory_limit', '2048M');
        }

        $query = IGG::select([
                'igg.id', 'igg.beneficiary_name', 'igg.cnic', 'igg.contact_no', 'igg.district_id',
                'igg.tehsil_id', 'igg.uc_id', 'igg.village_id',
                'igg.poverty_category', 'igg.preferred_trade_enterprise', 'igg.amount',
                'igg.account_no', 'igg.created_at', 'igg.status', 'igg.hh_id',
                'pscs.hhid as household_hhid'
            ])
            ->leftJoin('pscs', 'pscs.id', '=', 'igg.hh_id')
            ->with(['district:id,name', 'tehsil:id,name', 'uc:id,name', 'village:id,name']);

        $user = Auth::user();

        $isDistrictStaff = $user->hasRole('district_staff') || $user->hasRole('dpc');
        $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);

        if ($isHeadOffice) {
            // no restriction — sees all districts
        } elseif ($isDistrictStaff) {
            if ($user->district_id) {
                $query->where('igg.district_id', $user->district_id);
            } else {
                return response()->json(['data' => []]);
            }
        } else {
            return response()->json(['data' => []]);
        }

        $workflowStatus = $request->input('status', 'forwarded');
        if (in_array($workflowStatus, ['forwarded', 'under_review', 'igg_under_review', 'approved'])) {
            $query->where('igg.status', $workflowStatus);
        }

        if ($request->search) {
            $search = trim($request->search);

            if (str_contains($search, ',')) {
                $cnicList = array_filter(array_map('trim', explode(',', $search)));

                if (!empty($cnicList)) {
                    $query->where(function ($q) use ($cnicList) {
                        foreach ($cnicList as $cnicTerm) {
                            $normalizedCnic = preg_replace('/\D+/', '', $cnicTerm);

                            $q->orWhere('igg.cnic', 'like', "%{$cnicTerm}%");

                            if ($normalizedCnic) {
                                $q->orWhereRaw("REPLACE(REPLACE(REPLACE(igg.cnic, '-', ''), ' ', ''), ' ', '') like ?", ["%{$normalizedCnic}%"]);
                            }
                        }
                    });
                }
            } else {
                $normalizedSearch = preg_replace('/\D+/', '', $search);

                $query->where(function ($q) use ($search, $normalizedSearch) {
                    $q->where('igg.beneficiary_name', 'like', "%{$search}%")
                        ->orWhere('igg.cnic', 'like', "%{$search}%")
                        ->orWhere('igg.contact_no', 'like', "%{$search}%")
                        ->orWhere('igg.account_no', 'like', "%{$search}%");

                    if ($normalizedSearch) {
                        $q->orWhereRaw("REPLACE(REPLACE(REPLACE(igg.cnic, '-', ''), ' ', ''), ' ', '') like ?", ["%{$normalizedSearch}%"]);
                    }
                });
            }
        }

        if ($request->district_id && $isHeadOffice) {
            $query->where('igg.district_id', $request->district_id);
        }

        if ($request->tehsil_id) {
            $query->where('igg.tehsil_id', $request->tehsil_id);
        }

        if ($request->uc_id) {
            $query->where('igg.uc_id', $request->uc_id);
        }

        if ($request->poverty_category) {
            $query->where('igg.poverty_category', $request->poverty_category);
        }

        if ($request->has_image == '1') {
            $query->whereNotNull('igg.image_1')
                ->where('igg.image_1', '!=', '');
        }
        // NACTA-only filter (admin / head office only): CNIC digits match an active NACTA person
        if ($isHeadOffice && $request->input('nacta_only') == '1') {
            $query->whereRaw("EXISTS (
                SELECT 1 FROM nacta_persons n
                WHERE n.exit_date IS NULL
                  AND CAST(n.cnic AS TEXT) = regexp_replace(igg.cnic, '[^0-9]', '', 'g')
            )");
        }

        $hhidFrom = $request->input('hhid_from');
        $hhidTo = $request->input('hhid_to');


 if ($request->filled('date_from')) {
    $query->whereDate('igg.account_opening_date', '>=', $request->input('date_from'));
}

if ($request->filled('date_to')) {
    $query->whereDate('igg.account_opening_date', '<=', $request->input('date_to'));
}


        if ($hhidFrom !== null && $hhidFrom !== '') {
            $query->whereRaw("pscs.hhid IS NOT NULL AND pscs.hhid != '' AND CAST(pscs.hhid AS INTEGER) >= ?", [(int) $hhidFrom]);
        }

        if ($hhidTo !== null && $hhidTo !== '') {
            $query->whereRaw("pscs.hhid IS NOT NULL AND pscs.hhid != '' AND CAST(pscs.hhid AS INTEGER) <= ?", [(int) $hhidTo]);
        }


$notFoundCnics = [];

if ($request->search && str_contains($request->search, ',')) {
    $terms = collect(explode(',', $request->search))
        ->map(fn ($t) => trim($t))
        ->filter()
        ->unique()
        ->values();

    $matchedCnics = (clone $query)
        ->pluck('igg.cnic')
        ->map(fn ($c) => preg_replace('/\D+/', '', (string) $c))
        ->all();

    foreach ($terms as $term) {
        $digits = preg_replace('/\D+/', '', $term);
        if ($digits === '') {
            continue;
        }

        $found = collect($matchedCnics)->contains(fn ($c) => str_contains($c, $digits));

        if (!$found) {
            $notFoundCnics[] = $term;
        }
    }
}



        $filteredRecords = (clone $query)->count();
        $totalRecords = $filteredRecords;




// ---- Statistics CARDS ----
$s = (clone $query)->toBase()->select(DB::raw("
    COUNT(*) as total,
    COALESCE(SUM(igg.amount), 0) as total_amount,
    COUNT(DISTINCT igg.district_id) as districts,
    COUNT(DISTINCT igg.tehsil_id) as tehsils,
    COUNT(DISTINCT igg.uc_id) as ucs,
    COUNT(DISTINCT igg.village_id) as villages,
    SUM(CASE WHEN igg.account_opening_status = 'opened' THEN 1 ELSE 0 END) as account_opened,
    SUM(CASE WHEN igg.account_opening_status = 'opened' THEN 0 ELSE 1 END) as account_not_opened,
    SUM(CASE WHEN igg.image_1 IS NOT NULL AND igg.image_1 != '' THEN 1 ELSE 0 END) as with_images,
    SUM(CASE WHEN igg.gender = 'Female' THEN 1 ELSE 0 END) as female,
    SUM(CASE WHEN igg.gender = 'Male' THEN 1 ELSE 0 END) as male,
    SUM(CASE WHEN igg.pwd_status = 'Yes' THEN 1 ELSE 0 END) as pwd
"))->first();

// Pipeline: all statuses, scoped by district only for district staff
$pipeline = IGG::query()
    ->when(!$isHeadOffice && $isDistrictStaff, fn ($q) => $q->where('igg.district_id', $user->district_id))
    ->selectRaw('status, COUNT(*) as c')
    ->groupBy('status')
    ->pluck('c', 'status');

$stats = [
    'total'              => (int) $s->total,
    'total_amount'       => (float) $s->total_amount,
    'districts'          => (int) $s->districts,
    'tehsils'            => (int) $s->tehsils,
    'ucs'                => (int) $s->ucs,
    'villages'           => (int) $s->villages,
    'account_opened'     => (int) $s->account_opened,
    'account_not_opened' => (int) $s->account_not_opened,
    'with_images'        => (int) $s->with_images,
    'female'             => (int) $s->female,
    'male'               => (int) $s->male,
    'pwd'                => (int) $s->pwd,
    'pipeline'           => [
        'forwarded'        => (int) ($pipeline['forwarded'] ?? 0),
        'under_review'     => (int) ($pipeline['under_review'] ?? 0),
        'igg_under_review' => (int) ($pipeline['igg_under_review'] ?? 0),
        'approved'         => (int) ($pipeline['approved'] ?? 0),
    ],
];



        $recordsQuery = $query
            ->orderByRaw("CASE WHEN pscs.hhid IS NULL OR pscs.hhid = '' THEN 1 ELSE 0 END")
            ->orderByRaw('CAST(pscs.hhid AS INTEGER) ASC');

        if (!$showAll) {
            $recordsQuery->skip($start)->take(max(1, $length));
        } else {
            $recordsQuery->take(50000);
        }

        $records = $recordsQuery->get();

        // NACTA highlight: only look up the CNICs on this page (admin / head office only)
        $nactaHits = [];
        if ($isHeadOffice) {
            $pageCnics = $records->pluck('cnic')
                ->map(fn ($c) => NactaPerson::digits($c))
                ->filter()->unique()->map(fn ($c) => (int) $c)->values()->all();

            if ($pageCnics) {
                $nactaHits = NactaPerson::active()->whereIn('cnic', $pageCnics)
                    ->pluck('cnic')->map(fn ($c) => (string) $c)->flip()->all();
            }
        }



        $headMap = IGG::familyHeadMap($records);

        $data = $records->map(function ($item) use ($nactaHits, $headMap) {
            return [
                'hhid' => $item->household_hhid ?? 'N/A',
                'head_name' => $headMap[$item->id]['name'] ?? 'N/A',
                'head_cnic' => $headMap[$item->id]['cnic'] ?? 'N/A',
                'beneficiary_name' => $item->beneficiary_name,            
                'cnic' => $item->cnic,
                'is_nacta' => isset($nactaHits[NactaPerson::digits($item->cnic)]),
                'contact_no' => $item->contact_no,
                'district' => $item->district?->name ?? 'N/A',
                'tehsil' => $item->tehsil?->name ?? 'N/A',
                'uc' => $item->uc?->name ?? 'N/A',
                'village' => $item->village?->name ?? 'N/A',
                'poverty_category' => $item->poverty_category,
                'trade' => $item->preferred_trade_enterprise,
                'amount' => 'PKR ' . number_format($item->amount, 2),
                'account_no' => $item->account_no ?? 'N/A',
                'workflow_status' => $item->status,
                'actions' => $this->getActionButtons($item, Auth::user())
            ];
        });

return response()->json([
    'data' => $data,
    'recordsTotal' => $totalRecords,
    'recordsFiltered' => $filteredRecords,
    'not_found_cnics' => $notFoundCnics,
    'stats' => $stats, 
]);

    }

    public function show($id)
    {
        $igg = IGG::with([
            'district', 'tehsil', 'uc', 'village',
            'household', 'rosterMember', 'statuses'
        ])->findOrFail($id);

        $user = Auth::user();
        if (!$this->isDistrictAuthorizedForUser($user, $igg)) {
            abort(403, 'Unauthorized access');
        }

        $iggHousehold = $igg->getLinkedOrMatchedHouseholdRecord();
        $iggHouseholdCoords = $iggHousehold?->getMapCoordinates();

        return view('content.apps.igg.igg-show', compact('igg', 'iggHousehold', 'iggHouseholdCoords'));
    }

    



    public function approveAndCreateBulk(Request $request)
    {
        $user = Auth::user();
        if (!$user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office'])) {
            abort(403);
        }

        $pscIdsRaw = $request->input('psc_ids', '');
        $pscIds = is_array($pscIdsRaw)
            ? $pscIdsRaw
            : array_filter(array_map('trim', explode(',', $pscIdsRaw)));

        if (empty($pscIds)) {
            return redirect()->route('igg.eligible')->with('error', 'No PSC records selected.');
        }

        $existingHhIds = IGG::pluck('hh_id')->filter()->unique()->values()->toArray();
        $pscs = Psc::whereIn('id', $pscIds)
            ->where('status', 'approved')
            ->whereNotIn('id', $existingHhIds)
            ->get();

        if ($pscs->isEmpty()) {
            return redirect()->route('igg.eligible')->with('error', 'No valid approved PSC records to create IGG from.');
        }

        $createdCount = 0;
        $errors = [];

        foreach ($pscs as $psc) {
            try {
                $name = $psc->beneficiary_name;
                $rosterId = null;

                if (empty($name)) {
                    $normalizedCnic = preg_replace('/\D/', '', (string) $psc->cnic_no);
                    $member = null;

                    // 1) Replacement case: member whose CNIC matches the PSC CNIC
                    if ($normalizedCnic !== '') {
                        $member = PscMember::query()
                            ->whereNull('deleted_at')
                            ->where('psc_id', $psc->id)
                            ->whereRaw("REPLACE(REPLACE(REPLACE(member_cnic, '-', ''), ' ', ''), '.', '') = ?", [$normalizedCnic])
                            ->first();
                    }

                    // 2) Fallback: household head
                    if (!$member) {
                        $member = PscMember::query()
                            ->whereNull('deleted_at')
                            ->where('psc_id', $psc->id)
                            ->whereIn('head_flag', ['yes', '1'])
                            ->first();
                    }

                    $name = $member->member_name ?? null;
                    $rosterId = $member->id ?? null;
                }

                if (empty($name)) {
                    $errors[] = "HH {$psc->hhid} (CNIC {$psc->cnic_no}): no name found, skipped";
                    continue;
                }

                $igg = new IGG();
                $igg->hh_id = $psc->id;
                $igg->roster_id = $rosterId;
                $igg->beneficiary_name = $name;
                $igg->cnic = $psc->cnic_no;
                $igg->contact_no = $psc->contact_no ?? null;
                $igg->district_id = $psc->district_id;
                $igg->tehsil_id = $psc->tehsil_id;
                $igg->uc_id = $psc->uc_id;
                $igg->village_id = $psc->village_id;
                $igg->poverty_category = $psc->wealth_ranking ?? null;
                $igg->preferred_trade_enterprise = $psc->preferred_trade_enterprise ?? null;
                $igg->gender = $psc->gender ?? null;
                $igg->pwd_status = $psc->pwd_status ?? null;

                $igg->status = 'forwarded';
                $igg->account_opening_status = 'not_opened';
                $igg->amount = 0;

                $igg->save();

                $igg->statuses()->create([
                    'status' => 'forwarded',
                    'comments' => 'Auto-created from approved PSC record by Head Office',
                    'user_id' => Auth::id(),
                ]);

                $createdCount++;
            } catch (\Exception $e) {
                $errors[] = "HH {$psc->hhid}: " . \Illuminate\Support\Str::limit($e->getMessage(), 120);
            }
        }

        $message = "Successfully created $createdCount IGG record(s).";
        if (!empty($errors)) {
            $message .= " Errors: " . implode("; ", $errors);
            return redirect()->route('igg-index', ['status' => 'forwarded'])->with('warning', $message);
        }

        return redirect()->route('igg-index', ['status' => 'forwarded'])->with('success', $message);
    }








    public function eligiblePscList(Request $request)
    {
        $user = Auth::user();
        $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);

        if (!$isHeadOffice) {
            abort(403, 'Only Head Office / Admin can view eligible PSC list.');
        }

        $existingHhIds = IGG::pluck('hh_id')->filter()->unique()->values();

        $query = Psc::with(['district', 'tehsil', 'uc', 'village'])
            ->where('status', 'approved')
            ->whereNotIn('id', $existingHhIds);

        
        if ($search = $request->input('search')) {
            $search = trim($search);

            // Matches a roster member's CNIC (with or without dashes) so the head's row is returned
            $memberCnicMatch = function ($term, $digits) {
                return function ($m) use ($term, $digits) {
                    $m->where(function ($mm) use ($term, $digits) {
                        $mm->where('member_cnic', 'like', "%{$term}%");

                        if ($digits) {
                            $mm->orWhereRaw("REPLACE(REPLACE(REPLACE(member_cnic, '-', ''), ' ', ''), '.', '') like ?", ["%{$digits}%"]);
                        }
                    });
                };
            };

            if (str_contains($search, ',')) {
                $cnicList = array_filter(array_map('trim', explode(',', $search)));

                if (!empty($cnicList)) {
                    $query->where(function ($q) use ($cnicList, $memberCnicMatch) {
                        foreach ($cnicList as $cnicTerm) {
                            $normalizedCnic = preg_replace('/\D+/', '', $cnicTerm);

                            $q->orWhere('cnic_no', 'like', "%{$cnicTerm}%");

                            if ($normalizedCnic) {
                                $q->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic_no, '-', ''), ' ', ''), ' ', '') like ?", ["%{$normalizedCnic}%"]);
                            }

                            // roster member CNIC -> head's row
                            $q->orWhereHas('members', $memberCnicMatch($cnicTerm, $normalizedCnic));
                        }
                    });
                }
            } else {
                $normalizedSearch = preg_replace('/\D+/', '', $search);

                $query->where(function ($q) use ($search, $normalizedSearch, $memberCnicMatch) {
                    $q->where('beneficiary_name', 'like', "%{$search}%")
                        ->orWhere('cnic_no', 'like', "%{$search}%")
                        ->orWhere('hhid', 'like', "%{$search}%");

                    if ($normalizedSearch) {
                        $q->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic_no, '-', ''), ' ', ''), ' ', '') like ?", ["%{$normalizedSearch}%"]);
                    }

                    // roster member CNIC -> head's row
                    $q->orWhereHas('members', $memberCnicMatch($search, $normalizedSearch));
                });
            }
        }




        if ($request->filled('district_id')) {
            $query->where('district_id', $request->input('district_id'));
        }

        if ($request->filled('tehsil_id')) {
            $query->where('tehsil_id', $request->input('tehsil_id'));
        }

        if ($request->filled('uc_id')) {
            $query->where('uc_id', $request->input('uc_id'));
        }

        if ($request->filled('village_id')) {
            $query->where('village_id', $request->input('village_id'));
        }



$notFoundCnics = [];
$searchedCount = 0;

$rawSearch = (string) $request->input('search', '');
if (str_contains($rawSearch, ',')) {
    $terms = collect(explode(',', $rawSearch))
        ->map(fn ($t) => trim($t))
        ->filter()
        ->unique()
        ->values();

    $searchedCount = $terms->count();

    foreach ($terms as $term) {
        $digits = preg_replace('/\D+/', '', $term);
        if ($digits === '') {
            continue;
        }

        // Found = head CNIC OR any roster member CNIC among the matched households
        $found = (clone $query)->where(function ($q) use ($digits) {
            $q->whereRaw("REPLACE(REPLACE(REPLACE(cnic_no, '-', ''), ' ', ''), '.', '') like ?", ["%{$digits}%"])
              ->orWhereHas('members', function ($m) use ($digits) {
                  $m->whereRaw("REPLACE(REPLACE(REPLACE(member_cnic, '-', ''), ' ', ''), '.', '') like ?", ["%{$digits}%"]);
              });
        })->exists();

        if (!$found) {
            $notFoundCnics[] = $term;
        }
    }
}




        $eligiblePscs = $query->orderByDesc('submitted_at')->paginate(500)->withQueryString();

        $districts = Location::where('type', 1)->get();

        return view('content.apps.igg.igg-eligible', compact('eligiblePscs', 'districts', 'notFoundCnics', 'searchedCount'));
    }

    public function create(Request $request)
    {
        $districts = Location::where('type', 1)->get();

        $prefill = null;
        if ($pscId = $request->query('psc_id')) {
            $psc = Psc::find($pscId);
            if ($psc && $psc->status === 'approved') {
                $prefill = [
                    'id' => $psc->id,
                    'beneficiary_name' => $psc->beneficiary_name,
                    'contact_no' => $psc->contact_no,
                    'district_id' => $psc->district_id,
                    'tehsil_id' => $psc->tehsil_id,
                    'uc_id' => $psc->uc_id,
                    'village_id' => $psc->village_id,
                    'cnic' => $psc->cnic_no,
                    'preferred_trade_enterprise' => $psc->preferred_trade_enterprise ?? null,
                ];
            }
        }

        $providers = PaymentProvider::active()->get();

return view('content.apps.igg.igg-create', compact('districts', 'prefill', 'providers'));
    }

    public function searchRelatedData(Request $request)
    {
        $request->validate([
            'cnic' => 'required|string|max:30',
        ]);

        $normalizedCnic = $this->normalizeCnicValue($request->cnic);

        if ($normalizedCnic === null) {
            return response()->json([
                'found' => false,
                'message' => 'No relevant data found.',
            ], 200);
        }

        $psc = Psc::query()
            ->whereNull('deleted_at')
            ->where(function ($query) use ($normalizedCnic) {
                $query->where('cnic_no', $normalizedCnic)
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic_no, '-', ''), ' ', ''), '.', '') = ?", [$normalizedCnic]);
            })
            ->first();

        if ($psc) {
            return response()->json([
                'found' => true,
                'source' => 'psc',
                'record' => [
                    'id' => $psc->id,
                    'beneficiary_name' => $psc->beneficiary_name,
                    'contact_no' => $psc->contact_no,
                    'district_id' => $psc->district_id,
                    'tehsil_id' => $psc->tehsil_id,
                    'uc_id' => $psc->uc_id,
                    'village_id' => $psc->village_id,
                    'cnic' => $psc->cnic_no,
                    'preferred_trade_enterprise' => $psc->preferred_trade_enterprise ?? null,
                    'gender' => $psc->gender ?? null,
                    'pwd_status' => $psc->pwd_status ?? null,
                ],
                'message' => 'Relevant PSC record found.',
            ], 200);
        }

        $member = PscMember::query()
            ->whereNull('deleted_at')
            ->where(function ($query) use ($normalizedCnic) {
                $query->where('member_cnic', $normalizedCnic)
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(member_cnic, '-', ''), ' ', ''), '.', '') = ?", [$normalizedCnic]);
            })
            ->first();

        if ($member) {
            return response()->json([
                'found' => true,
                'source' => 'member',
                'record' => [
                    'id' => $member->id,
                    'beneficiary_name' => $member->member_name,
                    'contact_no' => null,
                    'district_id' => $member->psc?->district_id,
                    'tehsil_id' => $member->psc?->tehsil_id,
                    'uc_id' => $member->psc?->uc_id,
                    'village_id' => $member->psc?->village_id,
                    'cnic' => $member->member_cnic,
                    'preferred_trade_enterprise' => null,
                    'gender' => null,
                    'pwd_status' => null,
                ],
                'message' => 'Relevant PSC member record found.',
            ], 200);
        }

        $lip = LipData::query()
            ->where(function ($query) use ($normalizedCnic) {
                $query->where('cnic', $normalizedCnic)
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic, '-', ''), ' ', ''), '.', '') = ?", [$normalizedCnic]);
            })
            ->first();

        if ($lip) {
            return response()->json([
                'found' => true,
                'source' => 'lip',
                'record' => [
                    'id' => $lip->id,
                    'beneficiary_name' => $lip->full_name ?: $lip->beneficiary_name,
                    'contact_no' => $lip->contact_no,
                    'district_id' => $lip->district_id,
                    'tehsil_id' => $lip->tehsil_id,
                    'uc_id' => $lip->uc_id,
                    'village_id' => $lip->village_id,
                    'cnic' => $lip->cnic,
                    'preferred_trade_enterprise' => $lip->business_name ?: $lip->preferred_trade_enterprise ?? null,
                    'gender' => null,
                    'pwd_status' => null,
                ],
                'message' => 'Relevant LIP record found.',
            ], 200);
        }

        return response()->json([
            'found' => false,
            'message' => 'No relevant data found.',
        ], 200);
    }

    private function normalizeCnicValue(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);

        return $digits !== null && $digits !== '' ? $digits : null;
    }

    private function findRelatedRecordByCnic(string $normalizedCnic): ?array
    {
        $psc = Psc::query()
            ->whereNull('deleted_at')
            ->where(function ($query) use ($normalizedCnic) {
                $query->where('cnic_no', $normalizedCnic)
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic_no, '-', ''), ' ', ''), '.', '') = ?", [$normalizedCnic]);
            })
            ->first();

        if ($psc) {
            return [
                'type' => 'psc',
                'hh_id' => $psc->id,
                'roster_id' => null,
                'lip_id' => null,
                'poverty_category' => $psc->wealth_ranking ?? $psc->poverty_category ?? null,
                'preferred_trade_enterprise' => null,
            ];
        }

        $member = PscMember::query()
            ->whereNull('deleted_at')
            ->where(function ($query) use ($normalizedCnic) {
                $query->where('member_cnic', $normalizedCnic)
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(member_cnic, '-', ''), ' ', ''), '.', '') = ?", [$normalizedCnic]);
            })
            ->first();

        if ($member) {
            return [
                'type' => 'member',
                'hh_id' => $member->psc_id,
                'roster_id' => $member->id,
                'lip_id' => null,
                'poverty_category' => null,
                'preferred_trade_enterprise' => null,
            ];
        }

        $lip = LipData::query()
            ->where(function ($query) use ($normalizedCnic) {
                $query->where('cnic', $normalizedCnic)
                    ->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic, '-', ''), ' ', ''), '.', '') = ?", [$normalizedCnic]);
            })
            ->first();

        if ($lip) {
            return [
                'type' => 'lip',
                'hh_id' => null,
                'roster_id' => null,
                'lip_id' => $lip->id,
                'poverty_category' => $lip->poverty_score ? 'Ultra Poor' : null,
                'preferred_trade_enterprise' => $lip->business_name ?: $lip->preferred_trade_enterprise ?? null,
            ];
        }

        return null;
    }

    /**
     * Store new IGG
     */
    public function store(Request $request)
    {
        $normalizedCnic = $this->normalizeCnicValue($request->input('cnic'));

        if ($normalizedCnic === null) {
            return back()->withInput()->with('error', 'A valid CNIC is required before creating an IGG record.');
        }

        $relatedRecord = $this->findRelatedRecordByCnic($normalizedCnic);

        if ($relatedRecord === null) {
            return back()->withInput()->with('error', 'This CNIC does not exist in PSC or LIP data. Please add the record first, then create the IGG.');
        }

        // Resolve the linked PSC record (covers both direct 'psc' matches and 'member' matches,
        // since a member's household is a PSC record too) to determine which fields it supplies.
        $pscForLock = !empty($relatedRecord['hh_id']) ? Psc::find($relatedRecord['hh_id']) : null;
        $genderLocked = $pscForLock && !empty($pscForLock->gender);
        $pwdStatusLocked = $pscForLock && !empty($pscForLock->pwd_status);
        $provider = PaymentProvider::where('id', $request->input('payment_provider_id'))->where('is_active', true)->first();
if (!$provider) {
    return back()->withInput()->with('error', 'Please select a payment system.');
}
$accountRegex = '/^\d{' . $provider->account_min_length . ',' . $provider->account_max_length . '}$/';

        $request->validate([
            'beneficiary_name' => 'required|string|max:255',
            'parentage' => 'required|string|max:255',
            'cnic' => ['required', 'string', 'regex:/^\d{5}-\d{7}-\d{1}$/', 'unique:igg,cnic'],
            'contact_no' => 'nullable|string|max:20',
            'district_id' => 'required|exists:locations,id',
            'tehsil_id' => 'required|exists:locations,id',
            'uc_id' => 'required|exists:locations,id',
            'village_id' => 'required|exists:locations,id',
            'poverty_category' => 'required|string|max:100',
            'preferred_trade_enterprise' => 'required|string|max:255',
            'account_opening_status' => 'required|string|in:opened,not_opened',
            'account_opening_date' => 'required|date',
            'payment_provider_id' => 'required|exists:payment_providers,id',
            'account_no' => ['required', 'string', 'regex:' . $accountRegex, 'unique:igg,account_no'],
            'amount' => 'required|numeric|min:0',
            'entry_date' => 'nullable|date',
            'hh_id' => 'nullable|exists:psc,id',
            'roster_id' => 'nullable|exists:psc_members,id',
            'lip_id' => 'nullable|exists:lip_data,id',
            'image_1' => 'nullable|file|max:2048|mimes:jpg,jpeg,png,pdf',
            'image_2' => 'nullable|file|max:2048|mimes:jpg,jpeg,png,pdf',
            'image_3' => 'nullable|file|max:2048|mimes:jpg,jpeg,png,pdf',
            'image_4' => 'nullable|file|max:2048|mimes:jpg,jpeg,png,pdf',
            'image_5' => 'nullable|file|max:2048|mimes:jpg,jpeg,png,pdf',
            'image_6' => 'nullable|file|max:2048|mimes:jpg,jpeg,png,pdf',
            'gender' => $genderLocked ? 'nullable|string|in:Male,Female' : 'required|string|in:Male,Female',
            'pwd_status' => $pwdStatusLocked ? 'nullable|string|in:Yes,No' : 'required|string|in:Yes,No',
            'invoice_bill' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,pdf',
            'vendor_name' => 'nullable|string|max:255',
            'vendor_company' => 'nullable|string|max:255',
            'vendor_company_other' => 'required_if:vendor_company,Other|nullable|string|max:255',
            'vendor_contact_no' => 'nullable|string|max:20',
        ], [
            'cnic.regex' => 'CNIC must be in the format 00000-0000000-0.',
            'cnic.unique' => 'An IGG record with this CNIC already exists.',
            'account_no.regex' => 'Invalid account number for the selected payment system.',
            'account_no.unique' => 'An IGG record with this account number already exists.',
            'image_5.required' => 'LIP Form Picture is required at this stage.',
        ]);

        DB::beginTransaction();

        try {
            $povertyCategory = $request->input('poverty_category');
            $preferredTrade = $request->input('preferred_trade_enterprise');

            if (empty($povertyCategory) && isset($relatedRecord['poverty_category'])) {
                $povertyCategory = $relatedRecord['poverty_category'];
            }

            if (empty($preferredTrade) && isset($relatedRecord['preferred_trade_enterprise'])) {
                $preferredTrade = $relatedRecord['preferred_trade_enterprise'];
            }

            $vendorCompany = $request->input('vendor_company') === 'Other'
                ? $request->input('vendor_company_other')
                : $request->input('vendor_company');

            $genderValue = $genderLocked ? $pscForLock->gender : $request->gender;
            $pwdValue = $pwdStatusLocked ? $pscForLock->pwd_status : $request->pwd_status;

            $igg = IGG::create([
                'beneficiary_name' => $request->beneficiary_name,
                'parentage' => $request->parentage,
                'cnic' => $request->cnic,
                'contact_no' => $request->contact_no,
                'district_id' => $request->district_id,
                'tehsil_id' => $request->tehsil_id,
                'uc_id' => $request->uc_id,
                'village_id' => $request->village_id,
                'poverty_category' => $povertyCategory,
                'preferred_trade_enterprise' => $preferredTrade,
                'account_opening_status' => $request->account_opening_status,
                'account_opening_date' => $request->account_opening_date,
                'account_no' => $request->account_no,
                'payment_provider_id' => $provider->id,
                'vendor_name' => $request->vendor_name,
                'vendor_company' => $vendorCompany,
                'vendor_contact_no' => $request->vendor_contact_no,
                'amount' => $request->amount,
                'entry_date' => $request->entry_date ?? now()->toDateString(),
                'hh_id' => $relatedRecord['hh_id'] ?? $request->hh_id,
                'roster_id' => $relatedRecord['roster_id'] ?? $request->roster_id,
                'lip_id' => $relatedRecord['lip_id'] ?? $request->lip_id,
                'status' => 'forwarded',
                'gender' => $genderValue,
                'pwd_status' => $pwdValue,
            ]);

            for ($i = 1; $i <= 6; $i++) {
                if ($request->hasFile("image_{$i}")) {
                    $file = $request->file("image_{$i}");
                    $path = $file->store('igg', 'public');
                    $igg->{"image_{$i}"} = $path;
                }
            }

            if ($request->hasFile('invoice_bill')) {
                $file = $request->file('invoice_bill');
                $path = $file->store('igg', 'public');
                $igg->invoice_bill = $path;
            }
            $igg->save();

            $igg->statuses()->create([
                'status' => 'forwarded',
                'comments' => 'IGG record created',
                'user_id' => Auth::id(),
            ]);

            DB::commit();

            return redirect()->route('igg.show', $igg->id)
                ->with('success', 'IGG record created successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('IGG store failed', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'IGG creation failed: ' . $e->getMessage());
        }
    }

    /**
     * Show edit form
     */
    public function edit($id)
    {
        $igg = IGG::findOrFail($id);

        if (!$igg->canBeEdited()) {
            return redirect()->route('igg.show', $igg->id)
                ->with('error', 'This IGG cannot be edited. It may be approved, or a PSC/LIP/Member record must be linked first.');
        }

        $user = Auth::user();
        if (!$this->isDistrictAuthorizedForUser($user, $igg)) {
            abort(403, 'Unauthorized access');
        }

        $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);
        if (!$isHeadOffice && !in_array($igg->status, ['forwarded', 'under_review'])) {
            abort(403);
        }

        $districts = Location::where('type', 1)->get();
        $lockPscFields = $igg->isLinkedToPscSource();

        $providers = PaymentProvider::where('is_active', true)
    ->orWhere('id', $igg->payment_provider_id)
    ->orderBy('sort_order')->get();

return view('content.apps.igg.igg-edit', compact('igg', 'districts', 'lockPscFields', 'providers'));
    }

    /**
     * Update IGG
     */
    public function update(Request $request, $id)
    {
        $igg = IGG::findOrFail($id);

        if (!$igg->canBeEdited()) {
            return redirect()->route('igg.show', $igg->id)
                ->with('error', 'This IGG cannot be edited. It may be approved, or a PSC/LIP/Member record must be linked first.');
        }

        $user = Auth::user();
        if (!$this->isDistrictAuthorizedForUser($user, $igg)) {
            abort(403, 'Unauthorized access');
        }

        $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);
        if (!$isHeadOffice && !in_array($igg->status, ['forwarded', 'under_review'])) {
            abort(403);
        }

        // PSC-sourced field locks
        $lockPscFields = $igg->isLinkedToPscSource(); // name, cnic, district/tehsil/uc/village
        $genderLocked = $igg->isPscFieldLocked('gender');
        $pwdStatusLocked = $igg->isPscFieldLocked('pwd_status');
        $contactLocked = $igg->isPscFieldLocked('contact_no');

        // Procurement & Distribution fields become mandatory once past Account & Trade stage
        $stage2Required = in_array($igg->status, ['under_review', 'igg_under_review']);
        $providerLocked = !empty($igg->nfr_id) || !empty($igg->procurement_nfr_id);
$providerId = $providerLocked ? $igg->payment_provider_id : $request->input('payment_provider_id');
$provider = PaymentProvider::find($providerId);
if (!$provider || (!$providerLocked && !$provider->is_active && $provider->id !== $igg->payment_provider_id)) {
    return back()->withInput()->with('error', 'Please select a payment system.');
}
$request->merge(['payment_provider_id' => $provider->id]);
$accountRegex = '/^\d{' . $provider->account_min_length . ',' . $provider->account_max_length . '}$/';

        $rules = [
            'beneficiary_name' => 'required|string|max:255',
            'parentage' => 'required|string|max:255',
            'cnic' => ['required', 'string', 'regex:/^\d{5}-\d{7}-\d{1}$/', 'unique:igg,cnic,' . $igg->id . ',id'],
            'contact_no' => $contactLocked
                ? 'nullable|string|max:20'
                : ($stage2Required ? 'required|string|max:20' : 'nullable|string|max:20'),
            'district_id' => 'required|exists:locations,id',
            'tehsil_id' => 'required|exists:locations,id',
            'uc_id' => 'required|exists:locations,id',
            'village_id' => 'required|exists:locations,id',
            'poverty_category' => 'required|string|max:100',
            'preferred_trade_enterprise' => 'required|string|max:255',
            'account_opening_status' => 'required|string|in:opened,not_opened',
            'account_opening_date' => 'required|date',
            'payment_provider_id' => 'required|exists:payment_providers,id',
            'account_no' => ['required', 'string', 'regex:' . $accountRegex, 'unique:igg,account_no,' . $igg->id . ',id'],  
            'amount' => 'required|numeric|min:0',
            'entry_date' => 'nullable|date',
            'gender' => $genderLocked ? 'nullable|string|in:Male,Female' : 'required|string|in:Male,Female',
            'pwd_status' => $pwdStatusLocked ? 'nullable|string|in:Yes,No' : 'required|string|in:Yes,No',
            'vendor_name' => $stage2Required ? 'required|string|max:255' : 'nullable|string|max:255',
            'vendor_company' => $stage2Required ? 'required|string|max:255' : 'nullable|string|max:255',
            'vendor_company_other' => 'required_if:vendor_company,Other|nullable|string|max:255',
            'vendor_contact_no' => $stage2Required ? 'required|string|max:20' : 'nullable|string|max:20',
        ];

        foreach ([1, 2, 3, 4, 5, 6] as $i) {
            $alreadyUploaded = !empty($igg->{"image_{$i}"});
            $rules["image_{$i}"] = ($stage2Required && !$alreadyUploaded)
                ? 'required|file|max:2048|mimes:jpg,jpeg,png,pdf'
                : 'nullable|file|max:2048|mimes:jpg,jpeg,png,pdf';
        }
	// Alternate Nominee for Account Opening is optional
        $rules['image_4'] = 'nullable|file|max:2048|mimes:jpg,jpeg,png,pdf';

       
        $rules['invoice_bill'] = 'nullable|file|max:2048|mimes:jpg,jpeg,png,pdf';

        $request->validate($rules, [
            'cnic.regex' => 'CNIC must be in the format 00000-0000000-0.',
            'cnic.unique' => 'An IGG record with this CNIC already exists.',
	    'account_no.regex' => 'Invalid account number for the selected payment system.',
            'account_no.unique' => 'An IGG record with this account number already exists.',
            'image_5.required' => 'LIP Form Picture is required.',
        ]);

        DB::beginTransaction();

        try {
            $vendorCompany = $request->input('vendor_company') === 'Other'
                ? $request->input('vendor_company_other')
                : $request->input('vendor_company');

            $updateData = [
                'beneficiary_name' => $request->beneficiary_name,
                'parentage' => $request->parentage,
                'cnic' => $request->cnic,
                'contact_no' => $request->contact_no,
                'district_id' => $request->district_id,
                'tehsil_id' => $request->tehsil_id,
                'uc_id' => $request->uc_id,
                'village_id' => $request->village_id,
                'poverty_category' => $request->poverty_category,
                'preferred_trade_enterprise' => $request->preferred_trade_enterprise,
                'account_opening_status' => $request->account_opening_status,
                'account_opening_date' => $request->account_opening_date,
                'account_no' => $request->account_no,
                'payment_provider_id' => $provider->id,
                'vendor_name' => $request->vendor_name,
                'vendor_company' => $vendorCompany,
                'vendor_contact_no' => $request->vendor_contact_no,
                'amount' => $request->amount,
                'entry_date' => $request->entry_date,
                'gender' => $request->gender,
                'pwd_status' => $request->pwd_status,
                
            ];

            // Force any PSC-sourced/locked field back to its current DB value,
            // regardless of what was submitted (protects against tampering).
            $lockedFields = [];
            if ($lockPscFields) {
                $lockedFields = array_merge($lockedFields, ['beneficiary_name', 'cnic', 'district_id', 'tehsil_id', 'uc_id', 'village_id']);
            }
            if ($genderLocked) {
                $lockedFields[] = 'gender';
            }
            if ($pwdStatusLocked) {
                $lockedFields[] = 'pwd_status';
            }
            if ($contactLocked) {
                $lockedFields[] = 'contact_no';
            }

            foreach ($lockedFields as $field) {
                $updateData[$field] = $igg->{$field};
            }

            $igg->update($updateData);

            for ($i = 1; $i <= 6; $i++) {
                if ($request->hasFile("image_{$i}")) {
                    $file = $request->file("image_{$i}");
                    $path = $file->store('igg', 'public');
                    $igg->{"image_{$i}"} = $path;
                }
            }

            if ($request->hasFile('invoice_bill')) {
                $file = $request->file('invoice_bill');
                $path = $file->store('igg', 'public');
                $igg->invoice_bill = $path;
            }
            $igg->save();

            $igg->statuses()->create([
                'status' => 'updated',
                'comments' => 'IGG record updated',
                'user_id' => Auth::id(),
            ]);

            DB::commit();

            return redirect()->route('igg.show', $igg->id)
                ->with('success', 'IGG record updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('IGG update failed', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'IGG update failed: ' . $e->getMessage());
        }
    }

    /**
     * Head Office/Admin OR District Staff/DPC (own district) sends a newly created
     * IGG from Account & Trade to Procurement Section.
     */
    public function sendToProcurement($id)
    {
        $igg = IGG::findOrFail($id);
        $user = Auth::user();

        $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);
        $isDistrictStaff = $user->hasRole('district_staff') || $user->hasRole('dpc');

        if (!$isHeadOffice && !$isDistrictStaff) {
            abort(403);
        }

        if (!$this->isDistrictAuthorizedForUser($user, $igg)) {
            abort(403, 'Unauthorized access');
        }

        if ($igg->status !== 'forwarded') {
            abort(403, 'Only records in Account & Trade can be sent to Procurement & Distribution section.');
        }

        $missing = $igg->missingAccountTradeFields();
        if (!empty($missing)) {
            return back()->with('error', 'Please complete the following before sending to Procurement & Distribution: ' . implode(', ', $missing));
        }

        $igg->status = 'under_review';
        $igg->save();
        $igg->statuses()->create([
            'status' => 'under_review',
            'comments' => 'Sent to Procurement & Distribution Section',
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', 'Sent to Procurement & Distribution Section.');
    }

    public function returnToAccountTrade(Request $request, $id)
    {
        $igg = IGG::findOrFail($id);
        $user = Auth::user();

        if (!$user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office'])) {
            abort(403);
        }

        if ($igg->status !== 'under_review') {
            abort(403, 'Only records in Procurement & Distribution Section can be returned to Account & Trade.');
        }

        $igg->status = 'forwarded';
        $igg->rejection_reason = $request->comment ?? null;
        $igg->save();
        $igg->statuses()->create([
            'status' => 'forwarded',
            'comments' => $request->comment ?? 'Returned to Account & Trade for corrections',
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', 'Returned to Account & Trade.');
    }

    /**
     * District staff marks documents uploaded / distribution done — moves to IGG Under Review.
     */
    public function markDistributionDone($id)
    {
        $igg = IGG::findOrFail($id);
        $user = Auth::user();

        if (!($user->hasRole('district_staff') || $user->hasRole('dpc'))) {
            abort(403);
        }

        if (!$this->isDistrictAuthorizedForUser($user, $igg)) {
            abort(403);
        }

        if ($igg->status !== 'under_review') {
            abort(403, 'Only records in Procurement & Distribution Section can be marked as distribution done.');
        }

        $missing = $igg->missingProcurementFields();
        if (!empty($missing)) {
            return back()->with('error', 'Please complete the following before marking distribution done: ' . implode(', ', $missing));
        }

        $igg->status = 'igg_under_review';
        $igg->save();
        $igg->statuses()->create([
            'status' => 'igg_under_review',
            'comments' => 'Distribution done — documents uploaded',
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', 'Marked as distribution done. Sent for IGG Forwarded.');
    }

    /**
     * Head Office sends a record back from IGG Under Review to Procurement & Distribution Section.
     */
    public function returnToProcurement(Request $request, $id)
    {
        $igg = IGG::findOrFail($id);
        $user = Auth::user();

        if (!$user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office'])) {
            abort(403);
        }

        if ($igg->status !== 'igg_under_review') {
            abort(403, 'Only records in IGG Forwarded can be returned to Procurement Section.');
        }

        $igg->status = 'under_review';
        $igg->rejection_reason = $request->comment ?? null;
        $igg->save();
        $igg->statuses()->create([
            'status' => 'under_review',
            'comments' => $request->comment ?? 'Returned to Procurement & Distribution Section',
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', 'Returned to Procurement & Distribution Section.');
    }

    /**
     * Approve an IGG record. Final stage — locks it from further edits or transitions.
     */
    public function approve($id)
    {
        $igg = IGG::findOrFail($id);
        $user = Auth::user();

        if (!$user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office'])) {
            abort(403);
        }

        if ($igg->status !== 'igg_under_review') {
            abort(403, 'Only records in IGG Under Review can be approved.');
        }

        $igg->status = 'approved';
        $igg->approved_by = Auth::id();
        $igg->approved_at = now();
        $igg->save();
        $igg->statuses()->create([
            'status' => 'approved',
            'comments' => 'Approved',
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', 'Approved successfully.');
    }

    /**
     * Delete IGG (soft delete)
     */
    public function destroy($id)
    {
        $igg = IGG::findOrFail($id);

        $user = Auth::user();
        $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);

        if (!$isHeadOffice) {
            abort(403, 'Only Head Office can delete IGG records');
        }

        $igg->statuses()->create([
            'status' => 'deleted',
            'comments' => 'IGG record deleted',
            'user_id' => Auth::id(),
        ]);

        $igg->delete();

        return redirect()->route('igg-index')
            ->with('success', 'IGG record deleted successfully');
    }

    private function getFilterOptions()
    {
        $user = Auth::user();
        $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);

        return [
            'districts' => $isHeadOffice ?
                Location::where('type', 1)->get() :
                Location::where('type', 1)->where('id', $user->district_id)->get(),
            'categories' => ['Ultra Poor', 'Vulnerable Poor', 'Transitory Poor', 'Non Poor'],
        ];
    }

    private function getActionButtons(IGG $igg, $user)
    {
        $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);
        $isDistrictStaff = $user->hasRole('district_staff') || $user->hasRole('dpc');
        $buttons = '';

        $buttons .= '<a href="' . route('igg.show', $igg->id) . '" class="btn btn-sm btn-icon btn-text-secondary rounded-pill" title="View"><i class="icon-base ri ri-eye-line icon-18px"></i></a>';

        if ($igg->canBeEdited() && ($isHeadOffice || ($isDistrictStaff && $this->isDistrictAuthorizedForUser($user, $igg)))) {
            $buttons .= ' <a href="' . route('igg.edit', $igg->id) . '" class="btn btn-sm btn-icon btn-text-primary rounded-pill" title="Edit"><i class="icon-base ri ri-edit-line icon-18px"></i></a>';
        }

        if (false && $isHeadOffice) {
            $buttons .= ' <form method="POST" action="' . route('igg.destroy', $igg->id) . '" style="display:inline;">
                ' . csrf_field() . '
                ' . method_field('DELETE') . '
                <button type="submit" class="btn btn-sm btn-icon btn-text-danger rounded-pill" title="Delete" onclick="return confirm(\'Are you sure?\')"><i class="icon-base ri ri-delete-bin-line icon-18px"></i></button>
            </form>';
        }

        return $buttons;
    }

    protected function isDistrictAuthorizedForUser($user, IGG $igg): bool
    {
        if (!$user) {
            return false;
        }

        $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);
        $isDistrictStaff = $user->hasRole('district_staff') || $user->hasRole('dpc');

        if ($isHeadOffice) {
            return true;
        }

        if (!$isDistrictStaff || !$user->district_id || !$igg->district_id) {
            return false;
        }

        return (int) $user->district_id === (int) $igg->district_id;
    }

    public function getTehsilsByDistrict($districtId)
    {
        $tehsils = Location::where('parent_id', $districtId)
            ->where('type', 2)
            ->get(['id', 'name']);
        return response()->json($tehsils);
    }

    public function getUcsByTehsil($tehsilId)
    {
        $ucs = Location::where('parent_id', $tehsilId)
            ->where('type', 3)
            ->get(['id', 'name']);
        return response()->json($ucs);
    }

    public function getVillagesByUc($ucId)
    {
        $villages = Location::where('parent_id', $ucId)
            ->where('type', 4)
            ->get(['id', 'name']);
        return response()->json($villages);
    }

    public function downloadPdf($id)
    {
        $igg = IGG::with([
            'district', 'tehsil', 'uc', 'village',
            'household.members', 'rosterMember',
            'statuses.user'
        ])->findOrFail($id);

        $user = Auth::user();
        if (!$this->isDistrictAuthorizedForUser($user, $igg)) {
            abort(403, 'Unauthorized access');
        }
        set_time_limit(120);
        ini_set('memory_limit', '512M');

        $linkedLip = $igg->getLinkedOrMatchedLipRecord();
        $iggHousehold = $igg->household ?: $igg->getLinkedOrMatchedHouseholdRecord();

        $normalizeEducationCode = function ($value) {
            if ($value === null || $value === '') {
                return null;
            }
            $raw = trim((string) $value);
            if ($raw === '' || !ctype_digit($raw)) {
                return null;
            }
            if (strlen($raw) > 1 && $raw[0] === '2') {
                return (int) substr($raw, 1);
            }
            return (int) $raw;
        };

        $adultFamilyMembers = collect();
        if ($iggHousehold && $iggHousehold->members) {
            $adultFamilyMembers = $iggHousehold->members
                ->filter(fn ($m) => is_numeric($m->age) && (int) $m->age >= 18)
                ->sortByDesc(fn ($m) => in_array($m->head_flag, ['yes', '1'], true) ? 1 : 0)
                ->map(function ($m) use ($iggHousehold, $normalizeEducationCode) {
                    $eduCode = $m->edu_level ?: $normalizeEducationCode($m->schooling);
                    $m->education_label = $eduCode !== null
                        ? $iggHousehold->getEducationLevelName($eduCode)
                        : 'Never attended school';
                    return $m;
                })
                ->values();
        }

        $imageLabels = [
            1 => 'Asset Receiving Form',
            2 => 'Asset Receiving Picture',
            3 => 'Vendor Payment Approval',
            4 => 'Alternate Nominee for Account Opening',
            5 => 'LIP Form Picture',
            6 => 'Village Procurement Committee',
        ];

        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $galleryItems = [];
        $largeGalleryItems = [];
        $thumbsToCleanup = [];

        $largeImageIndexes = [1, 5];

        $assetReceivingPicturePath = null;
        if ($igg->image_2) {
            $assetExt = strtolower(pathinfo($igg->image_2, PATHINFO_EXTENSION));
            $assetLocalPath = Storage::disk('public')->path($igg->image_2);
            if ($assetExt === 'pdf') {
                $assetThumb = $this->generatePdfThumbnail($assetLocalPath, $igg->id . '-asset-top');
                if ($assetThumb) {
                    $thumbsToCleanup[] = $assetThumb;
                }
                $assetReceivingPicturePath = $assetThumb;
            } else {
                $assetReceivingPicturePath = $assetLocalPath;
            }
        }

        $cnicFrontPath = ($iggHousehold && $iggHousehold->cnic_front)
            ? public_path('psc_images/' . $iggHousehold->cnic_front)
            : null;
        if ($cnicFrontPath && !file_exists($cnicFrontPath)) {
            $cnicFrontPath = null;
        }

        $cnicBackPath = ($iggHousehold && $iggHousehold->cnic_back)
            ? public_path('psc_images/' . $iggHousehold->cnic_back)
            : null;
        if ($cnicBackPath && !file_exists($cnicBackPath)) {
            $cnicBackPath = null;
        }

        for ($i = 1; $i <= 6; $i++) {
            if ($i === 2) continue;
            $filePath = $igg->{"image_{$i}"};
            if (!$filePath) continue;

            $localPath = Storage::disk('public')->path($filePath);
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

            if ($ext === 'pdf') {
                $thumbPath = $this->generatePdfThumbnail($localPath, $igg->id . '-' . $i);
                if ($thumbPath) {
                    $thumbsToCleanup[] = $thumbPath;
                }
                $item = [
                    'label' => $imageLabels[$i],
                    'displayPath' => $thumbPath,
                    'filename' => basename($filePath),
                ];
            } else {
                $item = [
                    'label' => $imageLabels[$i],
                    'displayPath' => $localPath,
                    'filename' => basename($filePath),
                ];
            }

            if (in_array($i, $largeImageIndexes, true)) {
                $largeGalleryItems[] = $item;
            } else {
                $galleryItems[] = $item;
            }
        }

        if ($igg->invoice_bill) {
            $invoiceLocalPath = Storage::disk('public')->path($igg->invoice_bill);
            $invoiceExt = strtolower(pathinfo($igg->invoice_bill, PATHINFO_EXTENSION));

            if ($invoiceExt === 'pdf') {
                $invoiceThumb = $this->generatePdfThumbnail($invoiceLocalPath, $igg->id . '-invoice');
                if ($invoiceThumb) {
                    $thumbsToCleanup[] = $invoiceThumb;
                }
                $galleryItems[] = [
                    'label' => 'Invoice/Bill',
                    'displayPath' => $invoiceThumb,
                    'filename' => basename($igg->invoice_bill),
                ];
            } else {
                $galleryItems[] = [
                    'label' => 'Invoice/Bill',
                    'displayPath' => $invoiceLocalPath,
                    'filename' => basename($igg->invoice_bill),
                ];
            }
        }

        $pdfWrapper = Pdf::loadView('content.apps.igg.igg-pdf', compact(
            'igg', 'linkedLip', 'galleryItems', 'adultFamilyMembers',
            'iggHousehold', 'assetReceivingPicturePath', 'cnicFrontPath', 'cnicBackPath', 'largeGalleryItems'
        ))->setPaper('a4', 'portrait');

        $dompdf = $pdfWrapper->getDomPDF();
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $footerText = 'This is a system-generated report from the RISE Balochistan MIS. | Generated: ' . now()->format('d-m-Y H:i') . '     |     Page {PAGE_NUM} of {PAGE_COUNT}';

        $pageCount = $canvas->get_page_count();
        $sampleText = str_replace(['{PAGE_NUM}', '{PAGE_COUNT}'], [$pageCount, $pageCount], $footerText);
        $textWidth = $dompdf->getFontMetrics()->getTextWidth($sampleText, $font, 8);

        $pageWidth = $canvas->get_width();
        $x = ($pageWidth - $textWidth) / 2;
        $canvas->page_text($x, 825, $footerText, $font, 8, [0.6, 0.6, 0.6]);

        $content = $dompdf->output();

        foreach ($thumbsToCleanup as $thumb) {
            @unlink($thumb);
        }

        $filename = 'IGG-' . $igg->id . '-' . str_replace(' ', '_', $igg->beneficiary_name) . '.pdf';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    private function generatePdfThumbnail(string $pdfPath, string $keySuffix): ?string
    {
        $tempDir = storage_path('app/temp');
        $outputPrefix = $tempDir . '/pdf-thumb-' . $keySuffix . '-' . uniqid();

        try {
            $process = new Process([
                'pdftoppm', '-png', '-f', '1', '-singlefile', '-r', '120', $pdfPath, $outputPrefix
            ]);
            $process->setTimeout(30);
            $process->run();

            if (!$process->isSuccessful()) {
                Log::error('PDF thumbnail generation failed', [
                    'pdf' => $pdfPath,
                    'error' => $process->getErrorOutput(),
                ]);
                return null;
            }

            $outputFile = $outputPrefix . '.png';
            return file_exists($outputFile) ? $outputFile : null;
        } catch (\Exception $e) {
            Log::error('PDF thumbnail generation exception', [
                'pdf' => $pdfPath,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function bulkPdfRequest(Request $request)
    {
        $user = Auth::user();
        $isDistrictStaff = $user->hasRole('district_staff') || $user->hasRole('dpc');
        $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);

        if (!$isHeadOffice && !$isDistrictStaff) {
            abort(403, 'Unauthorized');
        }

        $filters = [
            'search' => $request->input('search'),
            'status' => $request->input('status'),
            'district_id' => $request->input('district_id'),
            'tehsil_id' => $request->input('tehsil_id'),
            'uc_id' => $request->input('uc_id'),
            'poverty_category' => $request->input('poverty_category'),
            'hhid_from' => $request->input('hhid_from'),
            'hhid_to' => $request->input('hhid_to'),
	    'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];

        if ($isDistrictStaff && $user->district_id) {
            $filters['scoped_district_id'] = $user->district_id;
        }

        $report = IggBulkReport::create([
            'user_id' => $user->id,
            'filters' => $filters,
            'status' => 'pending',
        ]);

        GenerateIggBulkReportJob::dispatch($report->id);

        return response()->json([
            'report_id' => $report->id,
            'status' => $report->status,
        ]);
    }

    public function bulkPdfStatus($id)
    {
        $report = IggBulkReport::findOrFail($id);

        if ($report->user_id !== Auth::id() && !Auth::user()->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office'])) {
            abort(403);
        }

        return response()->json([
            'status' => $report->status,
            'total_records' => $report->total_records,
            'processed_records' => $report->processed_records,
            'error_message' => $report->error_message,
            'download_url' => $report->status === 'completed' ? route('igg.bulkPdf.download', $report->id) : null,
        ]);
    }

    public function bulkPdfDownload($id)
    {
        $report = IggBulkReport::findOrFail($id);

        if ($report->user_id !== Auth::id() && !Auth::user()->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office'])) {
            abort(403);
        }

        if ($report->status !== 'completed' || !$report->file_path) {
            abort(404, 'Report not ready');
        }

        return Storage::disk('public')->download($report->file_path, 'IGG-Bulk-Report-' . $report->id . '.pdf');
    }
}