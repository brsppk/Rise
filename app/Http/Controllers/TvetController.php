<?php
namespace App\Http\Controllers;
use App\Models\Location;
use App\Models\NactaPerson;
use App\Models\TvetData;
use App\Models\TvetDocument;
use App\Models\TvetStatus;
use App\Models\User;
use App\Models\TvetTrade;  
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class TvetController extends Controller implements HasMiddleware
{
        public static function middleware(): array
    {
        return [
            'auth',
            new Middleware(
                'permission:tevet-list|tevet-create|tevet-edit|tevet-delete|tevet-approve|tevet-reject|tevet-submit',
                only: ['index', 'getTvetData', 'show', 'getFilterOptions', 'getTehsilsByDistrict', 'getUcsByTehsil', 'getVillagesByUc']
            ),
            new Middleware('permission:tevet-create', only: ['create', 'store']),
            new Middleware('permission:tevet-edit', only: ['update']),
            new Middleware(
                'role_or_permission:district_staff|dpc|admin|Admin|head_office|head-office|Head Office|tevet-submit',
                only: ['submitForApproval']
            ),
            new Middleware(
                'role_or_permission:admin|Admin|head_office|head-office|Head Office|tevet-approve',
                only: ['approve', 'sendToUnderReview', 'reject', 'updateCompletionStatus']
            ),
        ];
    }
    private function isManagement($user): bool
    {
        return $user && $user->hasAnyRole(['management', 'Management']);
    }
    public function index(Request $request)
    {
        if (!$request->has('status')) {
            return redirect()->route('tvet-index', ['status' => 'forwarded']);
        }

        $status = $request->get('status', 'all');
        $filterOptions = $this->getFilterOptions();

        return view('content.apps.tvet.tvet-index', compact('status', 'filterOptions'));
    }

    public function getTvetData(Request $request)
    {
        $query = TvetData::with(['district', 'tehsil', 'uc', 'village', 'creator', 'approver']);
        $status = $request->get('status', 'all');
        $user = Auth::user();

        // Role-based filtering
        $isDistrictStaff = $user->hasRole('district_staff') || $user->hasRole('dpc');
        $isHeadOffice = $user->hasAnyRole(['head_office', 'admin', 'Admin', 'Head Office']);
 	$isManagement = $this->isManagement($user);
        if ($isDistrictStaff && $user->district_id) {
            // District staff see their own entries (any status) + district entries in [forwarded, under_review, approved]
            $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)  // Their own entries
                    ->orWhere(function ($subQ) use ($user) {
                        $subQ->where('district_id', $user->district_id)  // Same district
                            ->whereIn('status', ['forwarded', 'under_review', 'approved']);  // Only these statuses
                    });
            });
        } elseif (!$isHeadOffice && !$isDistrictStaff  && !$isManagement ) {
            // Other users see only their own entries
            $query->where('created_by', $user->id);
        }
        // Head office sees all entries (no additional where clause)

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->search) {
            $search = trim($request->search);
            $normalizedSearch = preg_replace('/\D+/', '', $search);

            $query->where(function ($q) use ($search, $normalizedSearch) {
                $q->where('tvet_number', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('cnic', 'like', "%{$search}%");

                if ($normalizedSearch) {
                    $q->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic, '-', ''), ' ', ''), ' ', '') like ?", ["%{$normalizedSearch}%"]);
                }
            });
        }

        if ($request->district_id && ($isHeadOffice || !$isDistrictStaff)) {
            $query->where('district_id', $request->district_id);
        }
        if ($request->tehsil_id) {
            $query->where('tehsil_id', $request->tehsil_id);
        }
        if ($request->uc_id) {
            $query->where('uc_id', $request->uc_id);
        }

        if ($request->boolean('has_all_documents')) {
            $requiredDocumentTypes = [
                'cnic_front',
                'cnic_back',
                'father_cnic_front',
                'father_cnic_back',
                'domicile_certificate',
                'passport_photo',
                'police_verification_certificate',
                'stamp_paper',
            ];

            foreach ($requiredDocumentTypes as $type) {
                $query->whereHas('documents', function ($docQuery) use ($type) {
                    $docQuery->where('type', $type);
                });
            }

            $query->whereHas('documents', function ($docQuery) {
                $docQuery->where('type', 'academic_certificate');
            });
        }

        $records = $query->orderBy('created_at', 'desc')->get();

        // CNICs currently on the NACTA list (exit_date IS NULL), keyed by digits-only CNIC
        $canSeeNacta = $user->hasAnyRole(['admin', 'Admin', 'head_office', 'head-office', 'Head Office']);
        $nactaMap = $canSeeNacta ? NactaPerson::activeMap() : [];

        // "NACTA" button: only list persons currently on the NACTA list
        if ($request->boolean('nacta_only')) {
            $records = $records->filter(fn ($r) => NactaPerson::isActive($r->cnic, $nactaMap))->values();
        }

  $completionLabels = [
    TvetData::COMPLETION_NOT_STARTED => 'Not Started',
    TvetData::COMPLETION_CONTINUING  => 'Continuing',
    TvetData::COMPLETION_COMPLETED   => 'Completed',
    TvetData::COMPLETION_DROPPED_OUT => 'Dropped Out',
];

$completionBadges = [
    TvetData::COMPLETION_NOT_STARTED => 'bg-label-secondary',
    TvetData::COMPLETION_CONTINUING  => 'bg-label-info',
    TvetData::COMPLETION_COMPLETED   => 'bg-label-success',
    TvetData::COMPLETION_DROPPED_OUT => 'bg-label-danger',
];

$data = $records->map(function ($item) use ($completionLabels, $completionBadges, $nactaMap) {
    $completion = $item->completion_status;

    // Completion only applies to approved records
    if ($item->status === TvetData::STATUS_APPROVED) {
        $completionHtml = $completion && isset($completionLabels[$completion])
            ? '<span class="badge rounded-pill ' . $completionBadges[$completion] . '">' . $completionLabels[$completion] . '</span>'
            : '<span class="badge rounded-pill bg-label-secondary">Not Started</span>';
    } else {
        $completionHtml = '<span class="text-muted">N/A</span>';
    }

    return [
        'id' => $item->id,
        'tvet_number' => $item->tvet_number,
        'full_name' => $item->full_name,
        'cnic' => $item->cnic,
        'is_nacta' => NactaPerson::isActive($item->cnic, $nactaMap),
        'district' => $item->district?->name ?? 'N/A',
        'tehsil' => $item->tehsil?->name ?? 'N/A',
        'uc' => $item->uc?->name ?? 'N/A',
        'status' => $item->status,
        'created_by' => $item->creator?->name ?? 'N/A',
        'approver_name' => $item->approver?->name ?? 'N/A',
        'actions' => '<a href="'.route('tvet.show', $item->id).'" class="btn btn-sm btn-icon btn-text-secondary rounded-pill"><i class="icon-base ri ri-eye-line icon-18px"></i></a>',
        'completion_status' => $completionHtml,
    ];
});
return response()->json(['data' => $data->values()]);
    }


   public function create()
{
    $districts = Location::where('type', 1)->get();
    $trades = TvetTrade::where('is_active', true)->orderBy('name')->get();
    return view('content.apps.tvet.tvet-create', compact('districts', 'trades'));
}

    public function store(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:255',
            'sex' => 'required|in:male,female',
            'age' => 'required|integer|min:1|max:120',
              'cnic' => [
        'required',
        'string',
        'max:30',
        Rule::unique('tvet_data', 'cnic'),
    ],
            'disability' => 'required|boolean',
            'education_level' => 'required|string|max:255',
            'training_trade' => 'required|string|max:255',
            'contact_no' => 'nullable|string|max:50',
            'current_working_status' => 'required|in:employed,self_employed,unemployed',
            'nature_of_work' => 'required_if:current_working_status,employed,self_employed|nullable|string|max:255',
            'current_monthly_income' => 'required_if:current_working_status,employed,self_employed|nullable|numeric',
            'post_training_plan' => 'required|in:employment,self_employment,business',
            'potential_employers' => 'required_if:post_training_plan,employment|nullable|string|max:500',
            'self_employment_supporter' => 'required_if:post_training_plan,self_employment|nullable|string|max:500',
            'self_employment_location' => 'required_if:post_training_plan,self_employment|nullable|string|max:500',
            'expected_monthly_income' => 'required_if:post_training_plan,self_employment|nullable|numeric',
            'business_name' => 'required_if:post_training_plan,business|nullable|string|max:255',
            'completed_tvet_course' => 'required|boolean',
            'completed_tvet_organization' => 'required_if:completed_tvet_course,1|nullable|string|max:255',
            'age_between_18_35' => 'required|boolean',
            'fitness' => 'required|boolean',
            'market_suitable' => 'required|boolean',
            'attend_full_duration' => 'required|boolean',
            'travel_training' => 'required|boolean',
            'livelihood_remarks' => 'nullable|string',
            'district_id' => 'required|exists:locations,id',
            'tehsil_id' => 'required|exists:locations,id',
            'uc_id' => 'required|exists:locations,id',
            'village_id' => 'required|exists:locations,id',
            'cnic_front' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'cnic_back' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'father_cnic_front' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'father_cnic_back' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'domicile_certificate' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'passport_photo' => 'required|file|mimes:jpg,jpeg,png|max:5120',
            'academic_certificates' => 'required|array|min:1',
            'academic_certificates.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120',
            'police_verification_certificate' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'stamp_paper' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        DB::beginTransaction();

        try {
            $tvet = TvetData::create([
                'tvet_number' => TvetData::generateTvetNumber(),
                'entry_date' => now(),
                'full_name' => $request->full_name,
                'sex' => $request->sex,
                'age' => $request->age,
                'cnic' => $request->cnic,
                'disability' => $request->disability,
                'education_level' => $request->education_level,
                'training_trade' => $request->training_trade,
                'contact_no' => $request->contact_no,
                'current_working_status' => $request->current_working_status,
                'nature_of_work' => $request->nature_of_work,
                'current_monthly_income' => $request->current_monthly_income,
                'post_training_plan' => $request->post_training_plan,
                'potential_employers' => $request->potential_employers,
                'self_employment_supporter' => $request->self_employment_supporter,
                'self_employment_location' => $request->self_employment_location,
                'expected_monthly_income' => $request->expected_monthly_income,
                'business_name' => $request->business_name,
                'completed_tvet_course' => $request->completed_tvet_course,
                'completed_tvet_organization' => $request->completed_tvet_organization,
                'age_between_18_35' => $request->age_between_18_35,
                'fitness' => $request->fitness,
                'market_suitable' => $request->market_suitable,
                'attend_full_duration' => $request->attend_full_duration,
                'travel_training' => $request->travel_training,
                'livelihood_remarks' => $request->livelihood_remarks,
                'district_id' => $request->district_id,
                'tehsil_id' => $request->tehsil_id,
                'uc_id' => $request->uc_id,
                'village_id' => $request->village_id,
                'created_by' => Auth::id(),
                'status' => TvetData::STATUS_FORWARDED,
            ]);

            $this->saveUpload($tvet, $request->file('cnic_front'), 'cnic_front');
            $this->saveUpload($tvet, $request->file('cnic_back'), 'cnic_back');
            $this->saveUpload($tvet, $request->file('father_cnic_front'), 'father_cnic_front');
            $this->saveUpload($tvet, $request->file('father_cnic_back'), 'father_cnic_back');
            $this->saveUpload($tvet, $request->file('domicile_certificate'), 'domicile_certificate');
            $this->saveUpload($tvet, $request->file('passport_photo'), 'passport_photo');
            $this->saveUpload($tvet, $request->file('police_verification_certificate'), 'police_verification_certificate');
            $this->saveUpload($tvet, $request->file('stamp_paper'), 'stamp_paper');

            foreach ($request->file('academic_certificates') as $academicFile) {
                $this->saveUpload($tvet, $academicFile, 'academic_certificate');
            }

            $tvet->statuses()->create([
                'status' => TvetData::STATUS_FORWARDED,
                'comments' => 'TVET created and forwarded to Head Office',
                'user_id' => Auth::id(),
            ]);

            DB::commit();

            return redirect()->route('tvet-index')->with('success', 'TVET created and forwarded for approval');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('TVET store failed', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'TVET creation failed: ' . $e->getMessage());
        }
    }

  public function show($id)
{
    $tvet = TvetData::with(['district','tehsil','uc','village','creator','approver'])->findOrFail($id);

    $canUpdateCompletion = $tvet->status === TvetData::STATUS_APPROVED
        && $tvet->canUpdateCompletionStatusBy(Auth::user());

    $completionOptions = [
        TvetData::COMPLETION_NOT_STARTED => 'Not Started',
        TvetData::COMPLETION_CONTINUING  => 'Continuing',
        TvetData::COMPLETION_COMPLETED   => 'Completed',
        TvetData::COMPLETION_DROPPED_OUT => 'Dropped Out',
    ];

    return view('content.apps.tvet.tvet-show', compact('tvet', 'canUpdateCompletion', 'completionOptions'));
}
   
public function edit($id)
{
    $tvet = TvetData::with(['documents'])->findOrFail($id);
        if ($this->isManagement(Auth::user())) {
            abort(403, 'View only access');
        }
    $districts = Location::where('type', 1)->get();
    $trades = TvetTrade::where('is_active', true)->orderBy('name')->get();
    return view('content.apps.tvet.tvet-edit', compact('tvet', 'districts', 'trades'));
}

    public function update(Request $request, $id)
    {
        $tvet = TvetData::findOrFail($id);

        if (!$tvet->canBeEditedBy(Auth::user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'full_name' => 'required|string|max:255',
            'sex' => 'required|in:male,female',
            'age' => 'required|integer|min:1|max:120',
              'cnic' => [
        'required',
        'string',
        'max:30',
        Rule::unique('tvet_data', 'cnic')->ignore($id),
    ],
            'disability' => 'required|boolean',
            'education_level' => 'required|string|max:255',
            'training_trade' => 'required|string|max:255',
            'contact_no' => 'nullable|string|max:50',
            'current_working_status' => 'required|in:employed,self_employed,unemployed',
            'nature_of_work' => 'required_if:current_working_status,employed,self_employed|nullable|string|max:255',
            'current_monthly_income' => 'required_if:current_working_status,employed,self_employed|nullable|numeric',
            'post_training_plan' => 'required|in:employment,self_employment,business',
            'potential_employers' => 'required_if:post_training_plan,employment|nullable|string|max:500',
            'self_employment_supporter' => 'required_if:post_training_plan,self_employment|nullable|string|max:500',
            'self_employment_location' => 'required_if:post_training_plan,self_employment|nullable|string|max:500',
            'expected_monthly_income' => 'required_if:post_training_plan,self_employment|nullable|numeric',
            'business_name' => 'required_if:post_training_plan,business|nullable|string|max:255',
            'completed_tvet_course' => 'required|boolean',
            'completed_tvet_organization' => 'required_if:completed_tvet_course,1|nullable|string|max:255',
            'age_between_18_35' => 'required|boolean',
            'fitness' => 'required|boolean',
            'market_suitable' => 'required|boolean',
            'attend_full_duration' => 'required|boolean',
            'travel_training' => 'required|boolean',
            'livelihood_remarks' => 'nullable|string',
            'district_id' => 'required|exists:locations,id',
            'tehsil_id' => 'required|exists:locations,id',
            'uc_id' => 'required|exists:locations,id',
            'village_id' => 'required|exists:locations,id',
            'cnic_front' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'cnic_back' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'father_cnic_front' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'father_cnic_back' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'domicile_certificate' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'passport_photo' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'academic_certificates.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'police_verification_certificate' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'stamp_paper' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        DB::beginTransaction();

        try {
            $tvet->update([
                'full_name' => $request->full_name,
                'sex' => $request->sex,
                'age' => $request->age,
                'cnic' => $request->cnic,
                'disability' => $request->disability,
                'education_level' => $request->education_level,
                'training_trade' => $request->training_trade,
                'contact_no' => $request->contact_no,
                'current_working_status' => $request->current_working_status,
                'nature_of_work' => $request->nature_of_work,
                'current_monthly_income' => $request->current_monthly_income,
                'post_training_plan' => $request->post_training_plan,
                'potential_employers' => $request->potential_employers,
                'self_employment_supporter' => $request->self_employment_supporter,
                'self_employment_location' => $request->self_employment_location,
                'expected_monthly_income' => $request->expected_monthly_income,
                'business_name' => $request->business_name,
                'completed_tvet_course' => $request->completed_tvet_course,
                'completed_tvet_organization' => $request->completed_tvet_organization,
                'age_between_18_35' => $request->age_between_18_35,
                'fitness' => $request->fitness,
                'market_suitable' => $request->market_suitable,
                'attend_full_duration' => $request->attend_full_duration,
                'travel_training' => $request->travel_training,
                'livelihood_remarks' => $request->livelihood_remarks,
                'district_id' => $request->district_id,
                'tehsil_id' => $request->tehsil_id,
                'uc_id' => $request->uc_id,
                'village_id' => $request->village_id,
            ]);

            if ($request->hasFile('cnic_front')) {
                $this->replaceDocument($tvet, $request->file('cnic_front'), 'cnic_front');
            }
            if ($request->hasFile('cnic_back')) {
                $this->replaceDocument($tvet, $request->file('cnic_back'), 'cnic_back');
            }
            if ($request->hasFile('father_cnic_front')) {
                $this->replaceDocument($tvet, $request->file('father_cnic_front'), 'father_cnic_front');
            }
            if ($request->hasFile('father_cnic_back')) {
                $this->replaceDocument($tvet, $request->file('father_cnic_back'), 'father_cnic_back');
            }
            if ($request->hasFile('domicile_certificate')) {
                $this->replaceDocument($tvet, $request->file('domicile_certificate'), 'domicile_certificate');
            }
            if ($request->hasFile('passport_photo')) {
                $this->replaceDocument($tvet, $request->file('passport_photo'), 'passport_photo');
            }
            if ($request->hasFile('police_verification_certificate')) {
                $this->replaceDocument($tvet, $request->file('police_verification_certificate'), 'police_verification_certificate');
            }
            if ($request->hasFile('stamp_paper')) {
                $this->replaceDocument($tvet, $request->file('stamp_paper'), 'stamp_paper');
            }
            if ($request->hasFile('academic_certificates')) {
                foreach ($request->file('academic_certificates') as $academicFile) {
                    $this->saveUpload($tvet, $academicFile, 'academic_certificate');
                }
            }

            DB::commit();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'message' => 'TVET updated successfully']);
            }

            return redirect()->route('tvet.show', $tvet->id)->with('success', 'TVET updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('TVET update failed', ['error' => $e->getMessage()]);

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['error' => $e->getMessage()], 500);
            }

            return back()->withInput()->with('error', 'TVET update failed: ' . $e->getMessage());
        }
    }

    public function submitForApproval(Request $request, $id)
    {
        $tvet = TvetData::findOrFail($id);

        if (!$tvet->canBeEditedBy(Auth::user())) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        if (!in_array($tvet->status, [TvetData::STATUS_DRAFT, TvetData::STATUS_UNDER_REVIEW])) {
            return redirect()->back()->with('error', 'TVET can only be submitted from Draft or Under Review status');
        }

        $oldStatus = $tvet->status;
        $tvet->update(['status' => TvetData::STATUS_FORWARDED]);
        $tvet->statuses()->create([
            'status' => TvetData::STATUS_FORWARDED,
            'comments' => $oldStatus === TvetData::STATUS_UNDER_REVIEW ? 'Corrections submitted and forwarded to Head Office' : 'TVET submitted and forwarded to Head Office',
            'user_id' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'TVET submitted for approval');
    }

    public function approve(Request $request, $id)
    {
        $tvet = TvetData::findOrFail($id);

        if (!$tvet->canBeApprovedBy(Auth::user())) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        $tvet->update([
            'status' => TvetData::STATUS_APPROVED,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);
        $tvet->statuses()->create([
            'status' => TvetData::STATUS_APPROVED,
            'comments' => 'TVET approved by ' . Auth::user()->name,
            'user_id' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'TVET approved successfully');
    }

    public function sendToUnderReview(Request $request, $id)
    {
        $request->validate(['comments' => 'required|string']);

        $tvet = TvetData::findOrFail($id);
        if (!$tvet->canBeApprovedBy(Auth::user())) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        if (!in_array($tvet->status, [TvetData::STATUS_FORWARDED, TvetData::STATUS_UNDER_REVIEW])) {
            return redirect()->back()->with('error', 'TVET cannot be sent for modifications');
        }

        $tvet->update(['status' => TvetData::STATUS_UNDER_REVIEW, 'rejection_reason' => $request->comments]);
        $tvet->statuses()->create([
            'status' => TvetData::STATUS_UNDER_REVIEW,
            'comments' => $request->comments,
            'user_id' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'TVET sent for modifications');
    }

    public function reject(Request $request, $id)
    {
        $request->validate(['reason' => 'required|string']);

        $tvet = TvetData::findOrFail($id);
        if (!$tvet->canBeApprovedBy(Auth::user())) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        $tvet->update(['status' => TvetData::STATUS_REJECTED, 'rejection_reason' => $request->reason]);
        $tvet->statuses()->create([
            'status' => TvetData::STATUS_REJECTED,
            'comments' => $request->reason,
            'user_id' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'TVET rejected');
    }



    public function updateCompletionStatus(Request $request, $id)
{
    $request->validate([
        'completion_status' => 'required|in:not_started,continuing,completed,dropped_out',
    ]);

    $tvet = TvetData::findOrFail($id);

    if (!$tvet->canUpdateCompletionStatusBy(Auth::user())) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    $tvet->update(['completion_status' => $request->completion_status]);

    return response()->json(['success' => true, 'completion_status' => $tvet->completion_status]);
}

    public function getFilterOptions()
    {
        $user = Auth::user();

        if ($user->hasRole('district_staff') && $user->district_id) {
            $districts = Location::where('type', 1)->where('id', $user->district_id)->get();
        } else {
            $districts = Location::where('type', 1)->get();
        }

        return response()->json([
            'districts' => $districts,
            'statuses' => [
                ['value' => 'all', 'label' => 'All'],
                ['value' => 'draft', 'label' => 'Draft'],
                ['value' => 'forwarded', 'label' => 'Forwarded'],
                ['value' => 'under_review', 'label' => 'Under Review'],
                ['value' => 'approved', 'label' => 'Approved'],
                ['value' => 'rejected', 'label' => 'Rejected'],
            ],
        ]);
    }

    public function getTehsilsByDistrict($districtId)
    {
        return response()->json(Location::where('type', 2)->where('parent_id', $districtId)->get());
    }

    public function getUcsByTehsil($tehsilId)
    {
        return response()->json(Location::where('type', 3)->where('parent_id', $tehsilId)->get());
    }

    public function getVillagesByUc($ucId)
    {
        return response()->json(Location::where('type', 4)->where('parent_id', $ucId)->get());
    }

    private function saveUpload(TvetData $tvet, $file, string $type): void
    {
        if (!$file) {
            return;
        }

        $path = $file->store('tvet_documents', 'public');

        $tvet->documents()->create([
            'type' => $type,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
        ]);
    }

    private function replaceDocument(TvetData $tvet, $file, string $type): void
    {
        $existing = $tvet->documents()->where('type', $type)->get();
        foreach ($existing as $document) {
            Storage::disk('public')->delete($document->file_path);
            $document->delete();
        }

        $this->saveUpload($tvet, $file, $type);
    }
}