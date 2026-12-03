<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\SocialEngagement;
use App\Models\SocialEngagementDocument;
use App\Models\SocialEngagementStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SocialEngagementController extends Controller
{
    private function isManagement($user): bool
    {
        return $user && $user->hasAnyRole(['management', 'Management']);
    }
   
public function index(Request $request)
{
    $allowed = ['forwarded', 'under_review', 'approved'];
    $status = $request->get('status', 'forwarded');
    if (!in_array($status, $allowed)) {
        $status = 'forwarded';
    }

    $districtId = $request->get('district_id');
    $tehsilId = $request->get('tehsil_id');

    $query = SocialEngagement::query()->with(['district', 'tehsil'])->where('status', $status);
    if (!Auth::user()->hasAnyRole(['Admin', 'admin', 'Head Office', 'head_office', 'head-office']) && !$this->isManagement(Auth::user())) {
            $query->where('district_id', Auth::user()->district_id ?? null);
    }

    if (!empty($districtId)) {
        $query->where('district_id', $districtId);
    }

    if (!empty($tehsilId)) {
        $query->where('tehsil_id', $tehsilId);
    }

    $engagements = $query->latest()->get();

    $user = Auth::user();
    $isHeadOfficeOrAdmin = $user->hasAnyRole(['Admin', 'admin', 'Head Office', 'head_office', 'head-office']) || $this->isManagement($user);
    if ($isHeadOfficeOrAdmin) {
        $districts = Location::whereIn('type', [1, 'district'])->orderBy('name')->get();
    } else {
        $districts = Location::whereIn('type', [1, 'district'])
            ->where('id', $user->district_id)
            ->orderBy('name')
            ->get();
        if (empty($districtId)) {
            $districtId = $user->district_id;
        }
    }

    $tehsils = collect();
    if (!empty($districtId)) {
        $tehsils = Location::where('parent_id', $districtId)->whereIn('type', [2, 'tehsil'])->orderBy('name')->get();
    }

    // ===== Statistics (scoped to district/tehsil filter, independent of status tab) =====
    $statsQuery = SocialEngagement::query();

    if (!$isHeadOfficeOrAdmin) {
        $statsQuery->where('district_id', $user->district_id ?? null);
    }

    if (!empty($districtId)) {
        $statsQuery->where('district_id', $districtId);
    }

    if (!empty($tehsilId)) {
        $statsQuery->where('tehsil_id', $tehsilId);
    }

    $totalEvents = (clone $statsQuery)->count();
    $totalMale = (clone $statsQuery)->sum('attendance_male');
    $totalFemale = (clone $statsQuery)->sum('attendance_female');
    $totalParticipants = $totalMale + $totalFemale;

    $statusCounts = (clone $statsQuery)
        ->selectRaw('status, count(*) as total')
        ->groupBy('status')
        ->pluck('total', 'status');

    $forwardedCount = $statusCounts['forwarded'] ?? 0;
    $underReviewCount = $statusCounts['under_review'] ?? 0;
    $approvedCount = $statusCounts['approved'] ?? 0;

    $activityTypeBreakdown = (clone $statsQuery)
        ->selectRaw('event_type, count(*) as total')
        ->groupBy('event_type')
        ->orderByDesc('total')
        ->get();

    return view('content.apps.social-engagement.index', compact(
        'engagements', 'status', 'districts', 'tehsils', 'districtId', 'tehsilId',
        'totalEvents', 'totalMale', 'totalFemale', 'totalParticipants',
        'forwardedCount', 'underReviewCount', 'approvedCount', 'activityTypeBreakdown'
    ));
}



    public function create()
    {
        if ($this->isManagement(Auth::user())) {
            abort(403, 'View only access');
        }
        $districts = Location::whereIn('type', [1, 'district'])->orderBy('name')->get();
        return view('content.apps.social-engagement.create', compact('districts'));
    }

    public function store(Request $request)
    {
        if ($this->isManagement(Auth::user())) {
            abort(403, 'View only access');
        }
 ini_set('memory_limit', '256M');
        $validated = $request->validate([
            'event_level' => 'required|string',
            'district_id' => 'required|integer',
            'tehsil_id' => 'required|integer',
            'event_type' => 'required|string|max:255',
            'activity_title' => 'required|string|max:10000',
            'activity_date' => 'required|date',
            'venue' => 'required|string|max:255',
            'attendance_male' => 'required|integer|min:0',
            'attendance_female' => 'required|integer|min:0',
            'total_participants' => 'nullable|integer|min:0',
            'attendance_report' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'stakeholder_info' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'image_1' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'image_2' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'image_3' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
        ]);

        $user = Auth::user();
        if ($user->hasAnyRole(['district_staff','dpc'])) {
            // enforce district ownership
            $validated['district_id'] = $user->district_id;
            // ensure tehsil belongs to district
            if (!empty($validated['tehsil_id'])) {
                $tehsilOk = Location::where('id', $validated['tehsil_id'])
                    ->where('parent_id', $user->district_id)
                    ->exists();
                if (! $tehsilOk) {
                    return back()->withErrors(['tehsil_id' => 'Selected tehsil is not valid for your district.'])->withInput();
                }
            }
        }
        // ensure total participants matches male+female if not provided
        if (empty($validated['total_participants'])) {
            $validated['total_participants'] = (int) $request->input('attendance_male', 0) + (int) $request->input('attendance_female', 0);
        }

        // Additional participants structure when event_type is not one of the default categories
        $noExtraFieldsFor = ['Themetic seminar', 'Sports Actvity', 'Culture event'];
        $eventType = $request->input('event_type');
        if (!in_array($eventType, $noExtraFieldsFor)) {
            $request->validate([
                'participants' => 'nullable|array',
                'participants.*.name' => 'required|string|max:255',
                'participants.*.designation' => 'nullable|string|max:255',
                'participants.*.contact' => 'nullable|numeric',
                'participants.*.role' => 'required|string|in:participant,organization,trainer,guest,chief_guest,other',
            ]);
            $validated['participants'] = $request->input('participants', []);
        } else {
            $validated['participants'] = null;
        }

            $createdBy = Auth::id();
            if (!is_numeric($createdBy)) {
              
                $createdBy = null;
            }

            $engagement = SocialEngagement::create(array_merge($validated, [
                'status' => 'forwarded',
                'created_by' => $createdBy,
            ]));

        $this->storeDocuments($engagement, $request);
        $engagement->statuses()->create(['status' => 'forwarded', 'comments' => 'Created', 'user_id' => Auth::id()]);

        return redirect()->route('social-engagement.index')->with('success', 'Social engagement created successfully.');
    }

   // public function show($id)
    //{
      //  $engagement = SocialEngagement::with(['documents', 'statuses.user'])->findOrFail($id);

        //if (!Auth::user()->hasRole('Admin') && !Auth::user()->hasRole('Head Office') && $engagement->district_id != (Auth::user()->district_id ?? null)) {
         //   abort(403);
        //}

        //return view('content.apps.social-engagement.show', compact('engagement'));
    //}



public function show($id)
{
    $engagement = SocialEngagement::with(['documents', 'statuses.user'])->findOrFail($id);

    $user = Auth::user();
    
    // Check if user has Head Office or Admin role 
    $isHeadOfficeOrAdmin = $user->hasAnyRole(['Admin', 'admin', 'Head Office', 'head_office', 'head-office']);
    if (!$isHeadOfficeOrAdmin && !$this->isManagement($user) && $engagement->district_id != ($user->district_id ?? null)) {
            abort(403);
    }

    return view('content.apps.social-engagement.show', compact('engagement'));
}



    public function edit($id)
    {
        $engagement = SocialEngagement::findOrFail($id);
        $districts = Location::whereIn('type', [1, 'district'])->orderBy('name')->get();

        $user = Auth::user();

        // Approved events are immutable
        if ($engagement->status === 'approved') {
            abort(403, 'Approved events cannot be edited.');
        }

        // Admin/Head Office can edit any (except approved)
        //if ($user->hasRole('Admin') || $user->hasRole('Head Office')) {
if ($user->hasAnyRole(['Admin', 'admin', 'Head Office', 'head_office', 'head-office'])) {

            // allowed
        } elseif ($user->hasAnyRole(['district_staff','dpc'])) {
            // district staff / dpc can edit events for their district only and only if status allows
            if (($user->district_id ?? null) != $engagement->district_id) {
                abort(403);
            }
            if (! in_array($engagement->status, ['forwarded', 'under_review'])) {
                abort(403);
            }
        } else {
            abort(403);
        }

        return view('content.apps.social-engagement.edit', compact('engagement', 'districts'));
    }

    public function update(Request $request, $id)
    {
        $engagement = SocialEngagement::findOrFail($id);
        $user = Auth::user();

        // Prevent updates to approved events
        if ($engagement->status === 'approved') {
            abort(403, 'Approved events cannot be modified.');
        }

        // Authorization: Admin/Head Office OR district staff/dpc for same district when status allows
        //if ($user->hasRole('Admin') || $user->hasRole('Head Office')) {
if ($user->hasAnyRole(['Admin', 'admin', 'Head Office', 'head_office', 'head-office'])) {

            // allowed
        } elseif ($user->hasAnyRole(['district_staff','dpc'])) {
            if (($user->district_id ?? null) != $engagement->district_id) {
                abort(403);
            }
            if (! in_array($engagement->status, ['forwarded', 'under_review'])) {
                abort(403);
            }
        } else {
            abort(403);
        }
        $validated = $request->validate([
            'event_level' => 'required|string',
            'district_id' => 'required|integer',
            'tehsil_id' => 'required|integer',
            'event_type' => 'required|string|max:255',
            'activity_title' => 'required|string|max:10000',
            'activity_date' => 'required|date',
            'venue' => 'required|string|max:255',
            'attendance_male' => 'required|integer|min:0',
            'attendance_female' => 'required|integer|min:0',
            'total_participants' => 'nullable|integer|min:0',
            'attendance_report' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'stakeholder_info' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'image_1' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'image_2' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'image_3' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($user->hasAnyRole(['district_staff','dpc'])) {
            // enforce district ownership on update
            $validated['district_id'] = $user->district_id;
            if (!empty($validated['tehsil_id'])) {
                $tehsilOk = Location::where('id', $validated['tehsil_id'])
                    ->where('parent_id', $user->district_id)
                    ->exists();
                if (! $tehsilOk) {
                    return back()->withErrors(['tehsil_id' => 'Selected tehsil is not valid for your district.'])->withInput();
                }
            }
        }

        if (empty($validated['total_participants'])) {
            $validated['total_participants'] = (int) $request->input('attendance_male', 0) + (int) $request->input('attendance_female', 0);
        }

        $noExtraFieldsFor = ['Themetic seminar', 'Sports Actvity', 'Culture event'];
        $eventType = $request->input('event_type');
        if (!in_array($eventType, $noExtraFieldsFor)) {
            $request->validate([
                'participants' => 'nullable|array',
                'participants.*.name' => 'required|string|max:255',
                'participants.*.designation' => 'nullable|string|max:255',
                'participants.*.contact' => 'nullable|numeric',
                'participants.*.role' => 'required|string|in:participant,organization,trainer,guest,chief_guest,other',
            ]);
            $validated['participants'] = $request->input('participants', []);
        } else {
            $validated['participants'] = null;
        }

        $engagement->update($validated);
        $this->storeDocuments($engagement, $request);

        return redirect()->route('social-engagement.show', $engagement->id)->with('success', 'Social engagement updated successfully.');
    }

    
public function submitForApproval($id)
{
    $engagement = SocialEngagement::findOrFail($id);
    $user = Auth::user();

    if ($engagement->status === 'approved') {
        abort(403, 'Approved events cannot be submitted.');
    }

    // Only district staff/dpc for the same district (or admins) can submit
    if ($user->hasAnyRole(['district_staff', 'dpc'])) {
        if (($user->district_id ?? null) != $engagement->district_id) {
            abort(403);
        }
    } elseif (! $user->hasAnyRole(['Admin', 'admin', 'Head Office', 'head_office', 'head-office'])) {
        abort(403);
    }

    $engagement->status = 'forwarded';
    $engagement->save();
    $engagement->statuses()->create(['status' => 'forwarded', 'comments' => 'Submitted for review', 'user_id' => Auth::id()]);

    return back()->with('success', 'Submitted for review.');
}

public function sendToUnderReview(Request $request, $id)
{
    $engagement = SocialEngagement::findOrFail($id);
    $user = Auth::user();

    // Only head office/admin can send back to district for corrections
    if (! $user->hasAnyRole(['Admin', 'admin', 'Head Office', 'head_office', 'head-office'])) {
        abort(403);
    }

    if ($engagement->status === 'approved') {
        abort(403, 'Approved events cannot be sent back to under review.');
    }

    $engagement->status = 'under_review';
    $engagement->rejection_reason = $request->comment ?? null;
    $engagement->save();
    $engagement->statuses()->create(['status' => 'under_review', 'comments' => $request->comment, 'user_id' => Auth::id()]);

    return back()->with('success', 'Returned to district for corrections.');
}

public function approve($id)
{
    $engagement = SocialEngagement::findOrFail($id);
    $user = Auth::user();

    if (! $user->hasAnyRole(['Admin', 'admin', 'Head Office', 'head_office', 'head-office'])) {
        abort(403);
    }

    if ($engagement->status === 'approved') {
        return back()->with('info', 'Already approved.');
    }

    $engagement->status = 'approved';
    $engagement->approved_by = Auth::id();
    $engagement->approved_at = now();
    $engagement->save();
    $engagement->statuses()->create(['status' => 'approved', 'comments' => 'Approved', 'user_id' => Auth::id()]);

    return back()->with('success', 'Approved successfully.');
}






    protected function storeDocuments(SocialEngagement $engagement, Request $request): void
    {
        $documentTypes = ['attendance_report', 'stakeholder_info', 'image_1', 'image_2', 'image_3'];
        foreach ($documentTypes as $type) {
            if ($request->hasFile($type)) {
                $existing = $engagement->documents()->where('type', $type)->first();
                if ($existing) {
                    try {
                        Storage::disk('public')->delete($existing->file_path);
                    } catch (\Exception $e) {
                        // ignore deletion errors
                    }
                    $existing->delete();
                }

                $file = $request->file($type);
                $path = $file->store('social-engagements', 'public');
                $engagement->documents()->create([
                    'type' => $type,
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                ]);
            }
        }
    }
}
