<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PWRData;
use App\Models\pwr_status;
use Illuminate\Support\Facades\DB;
use App\Models\Location;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PWRController extends Controller
{
    // Display the PWR data page
    public function index(Request $request)
    {
        $status = $request->get('status', 'pending');
        return view('content.apps.app-pwr', compact('status'));
    }

   public function getPWRData(Request $request)
    {
        $user = Auth::user();

         // Get status from URL parameter (default to 'pending')
        $status = $request->get('status', 'pending');

        // Find duplicate CNICs
          $duplicateCnic = PWRData::where('status', $status)
              ->select('cnic')
              ->groupBy('cnic')
              ->havingRaw('COUNT(*) > 1')
              ->pluck('cnic')
              ->toArray();

         // Start query with dynamic status
        $query = PWRData::with(['district', 'tehsil', 'uc', 'village'])
            ->where('status', $status);

        // Add district filter for field_team users
        if (($user->hasRole('district_staff') || $user->hasRole('dpc')) && $user->district_id) {
            $query->where('district_id', $user->district_id);
        }

        // Get records
        $records = $query->get();


$data = [];
foreach($records as $index => $item) {
    $dataRow = [
        'id' => $item->id,
        'district' => $item->district ? $item->district->name : 'N/A',
        'tehsil' => $item->tehsil ? $item->tehsil->name : 'N/A',
        'uc' => $item->uc ? $item->uc->name : 'N/A',
        'village' => $item->village ? $item->village->name : 'N/A',
        'household_name' => $item->household_name ?? 'N/A',
        'contact_no' => $item->contact_no ?? 'N/A',
        'cnic' => $item->cnic ?? 'N/A',
        'is_duplicate' => in_array($item->cnic, $duplicateCnic),
        'wealth_ranking' => $item->wealth_ranking ?? 'N/A',
        'status' => $item->status ?? 'pending',
        'enumerator_name' => $item->enumerator_name ?? 'N/A',
        'approved_by' => 'N/A',
    ];
    
    // For approved status, show who approved it
    if ($status === 'approved') {
        $approvedStatus = $item->statuses->firstWhere('status', 'approved');
        $approvedBy = $approvedStatus && $approvedStatus->user
            ? $approvedStatus->user->name
            : 'N/A';
        $dataRow['approved_by'] = $approvedBy;
    }
    
    $data[] = $dataRow;
}        


        // Statistics with district filter
        $statsQuery = PWRData::where('status', $status);

        if (($user->hasRole('district_staff') || $user->hasRole('dpc')) && $user->district_id) {
            $statsQuery->where('district_id', $user->district_id);
        }

         $stats = [
        'total_submissions' => $statsQuery->count(),
        'total_districts' => $statsQuery->whereNotNull('district_id')->distinct('district_id')->count('district_id'),
        'total_tehsils' => $statsQuery->whereNotNull('tehsil_id')->distinct('tehsil_id')->count('tehsil_id'),
        'total_ucs' => $statsQuery->whereNotNull('uc_id')->distinct('uc_id')->count('uc_id'),
        'total_villages' => $statsQuery->whereNotNull('village_id')->distinct('village_id')->count('village_id'),
        'total_households' => $statsQuery->count(),
    ];

        return response()->json([
            'data' => $data,
            'stats' => $stats
        ]);
    }


    public function getFilterOptions(Request $request)
    {
          $user = Auth::user();
            $status = $request->get('status', 'pending');

            // Get districts based on user role and current status
            if (($user->hasRole('district_staff') || $user->hasRole('dpc')) && $user->district_id) {
                $districts = Location::where('id', $user->district_id)
                    ->orderBy('name')
                    ->pluck('name', 'id');
            } else {
                // Get districts that have records with the current status
                $districts = Location::whereIn('id', PWRData::where('status', $status)->pluck('district_id')->unique())
                    ->orderBy('name')
                    ->pluck('name', 'id');
            }

        // Get wealth rankings based on user role
        $wealthQuery = PWRData::where('status', $status);

        if (($user->hasRole('district_staff') || $user->hasRole('dpc')) && $user->district_id) {
            $wealthQuery->where('district_id', $user->district_id);
        }

        // Get wealth rankings from pending records
        $wealthRankings = ['Non_Poor', 'Transitory_Poor', 'Ultra_Poor', 'Vulnerale_Poor'];

        // Only show rankings that exist in data
        $existingRankings = $wealthQuery->distinct('wealth_ranking')
        ->whereNotNull('wealth_ranking')
        ->pluck('wealth_ranking')
        ->toArray();
          $availableRankings = array_intersect($wealthRankings, $existingRankings);


        return response()->json([
            'districts' => $districts,
            'wealth_rankings' => $availableRankings
        ]);
    }

       public function sync()
        {
            try {
                Artisan::call('pwr:sync');

                return response()->json([
                    'success' => true,
                    'message' => 'Sync completed successfully'
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sync failed: ' . $e->getMessage()
                ], 500);
            }
        }

        public function show($id)
        {
              $pwrData = PWRData::with(['district', 'tehsil', 'uc', 'village', 'statuses.user'])
            ->where('id', $id)
            ->firstOrFail();

                // Check if CNIC is duplicate in the same status
                $isDuplicate = PWRData::where('cnic', $pwrData->cnic)
                    ->where('status', $pwrData->status)
                    ->count() > 1;

              $districts = Location::where('type', 1)->orderBy('name')->get();
              $tehsils = Location::where('type', 2)->orderBy('name')->get();
              $ucs = Location::where('type', 3)->orderBy('name')->get();
              $villages = Location::where('type', 4)->orderBy('name')->get();


            return view('content.apps.pwr-profile-user',compact(['pwrData', 'districts', 'tehsils', 'ucs', 'villages','isDuplicate']));
        }

        public function pending()
        {
            $user = Auth::user();

            $query = PWRData::with(['district', 'tehsil', 'uc', 'village'])
                ->where('status', 'pending');

            // Field team can only see their district data
            if (($user->hasRole('district_staff') || $user->hasRole('dpc')) && $user->district_id) {
                $query->where('district_id', $user->district_id);
            }

            $records = $query->get();

            return view('pwr.pending', compact('records'));
        }

        public function update(Request $request, $id)
        {
              $pwrData = PWRData::findOrFail($id);

              // Allow editing for pending OR rejected records
              if (!in_array($pwrData->status, ['pending', 'under_review'])) {
                  return response()->json([
                      'success' => false,
                      'message' => 'Only pending or Under Review records can be updated'
                  ], 422);
              }

	         // Validate the request
              $validated = $request->validate([
                  'household_name' => 'required|string|max:255',
                  'contact_no' => 'required|string|max:20',
                  'cnic' => [
                      'required',
                      'string',
                      'regex:/^[0-9]{5}-[0-9]{7}-[0-9]$/',
                      'max:15',
                      // Optional: Check for unique CNIC excluding current record
                      Rule::unique('pwr_data', 'cnic')->ignore($id),
                  ],
                  'wealth_ranking' => 'required', // Adjust values as per your enum
                  'justification' => 'required|string|min:10|max:500', // Adjust min/max as needed
              ], [
                  'cnic.regex' => 'CNIC must be in format: 12345-1234567-1',
                  'cnic.unique' => 'This CNIC already exists in the system',
                  'wealth_ranking.in' => 'Wealth ranking must be A, B, C, or D',
                  'justification.min' => 'Justification must be at least 10 characters',
                  'justification.required' => 'Justification is required when updating wealth ranking',
              ]);

              // Update only editable fields (district, tehsil, uc, village, wealth_ranking, enumerator_name are NOT updated)
              $pwrData->household_name = $request->household_name;
              $pwrData->contact_no = $request->contact_no;
              $pwrData->cnic = $request->cnic;
               $pwrData->wealth_ranking = $request->wealth_ranking;
              $pwrData->justification = $request->justification;
              $pwrData->save();

              return response()->json([
                  'success' => true,
                  'message' => 'Data updated successfully',
                    'updated_data' => [
                    'household_name' => $pwrData->household_name,
                    'contact_no' => $pwrData->contact_no,
                    'cnic' => $pwrData->cnic,
                    'justification' => $pwrData->justification,
                    'wealth_ranking' => $pwrData->wealth_ranking
                ]
              ]);
          }

         public function approve(Request $request, $id)
          {
              $pwrData = PWRData::findOrFail($id);
              $user = Auth::user();

              $pwrData->status = 'forwarded';
              $pwrData->save();



              pwr_status::create([
                  'pwr_id' => $pwrData->id,
                  'status' => 'forwarded',
                  'comments' => $request->comments,
                  'user_id' => $user->id
              ]);

              return response()->json([
                  'success' => true,
                  'message' => 'Record forwarded successfully',
                  'user_name' => $user->name,
                  'user_role' => $user->getRoleNames()->first()
              ]);
          }

          public function reject(Request $request, $id)
          {
              $pwrData = PWRData::findOrFail($id);
              $user = Auth::user();

              $pwrData->status = 'under_review';
              $pwrData->save();

              pwr_status::create([
                  'pwr_id' => $pwrData->id,
                  'status' => 'under_review',
                  'comments' => $request->comments,
                  'user_id' => $user->id
              ]);

              return response()->json([
                  'success' => true,
                  'message' => 'Record under review successfully',
                  'user_name' => $user->name,
                  'user_role' => $user->getRoleNames()->first()
              ]);
          }

          public function archive(Request $request, $id)
          {
              $pwrData = PWRData::findOrFail($id);
              $user = Auth::user();

              if (!$user->hasRole('Admin') && !$user->hasRole('head_office')) {
                  return response()->json([
                      'success' => false,
                      'message' => 'Only admin can archive records'
                  ], 403);
              }

              $pwrData->status = 'approved';
              $pwrData->save();

              pwr_status::create([
                  'pwr_id' => $pwrData->id,
                  'status' => 'approved',
                  'comments' => $request->comments,
                  'user_id' => $user->id
              ]);

              return response()->json([
                  'success' => true,
                  'message' => 'Record approved successfully',
                  'user_name' => $user->name,
                  'user_role' => $user->getRoleNames()->first()
              ]);
          }




}
