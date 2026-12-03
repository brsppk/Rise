<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PWRData;
use App\Models\Location;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PWRDashboardController extends Controller
{
    public function index()
    {
        return view('content.dashboard.pwr-dashboard');
    }

    public function getFilterOptions()
    {
            $districts = location::where('type', 1)->orderBy('name')->get(['id', 'name']);
            $tehsils = location::where('type', 2)->orderBy('name')->get(['id', 'name', 'parent_id']);
            $ucs = location::where('type', 3)->orderBy('name')->get(['id', 'name', 'parent_id']);
            $villages = location::where('type', 4)->orderBy('name')->get(['id', 'name', 'parent_id']);

            return response()->json([
                'districts' => $districts,
                'tehsils' => $tehsils,
                'ucs' => $ucs,
                'villages' => $villages,
            ]);
    }



    public function getDashboardData(Request $request)
    {
        $user = Auth::user();

        // Cluster → district mapping
        $clusterMap = [
            'cluster_1' => [3, 4, 5],
            'cluster_2' => [1, 2, 6],
        ];


       

        // Get filter values
        $districtIds = $request->get('districts') ? explode(',', $request->get('districts')) : [];
        $tehsilIds = $request->get('tehsils') ? explode(',', $request->get('tehsils')) : [];
        $ucIds = $request->get('ucs') ? explode(',', $request->get('ucs')) : [];
        $villageIds = $request->get('villages') ? explode(',', $request->get('villages')) : [];
        $wealthRankings = $request->get('wealth_rankings') ? explode(',', $request->get('wealth_rankings')) : [];
        $statuses = $request->get('statuses') ? explode(',', $request->get('statuses')) : [];
         $clusterIds = $request->get('clusters') ? explode(',', $request->get('clusters')) : [];


                // Apply cluster mapping into districtIds
        $clusterApplied = false;
        if (!empty($clusterIds)) {
            $clusterDistrictIds = collect($clusterIds)
                ->flatMap(fn($c) => $clusterMap[$c] ?? [])
                ->unique()
                ->values()
                ->all();

            // If user also selected a district, intersect so both filters apply.
            // If intersection is empty, we force zero results.
            $districtIds = !empty($districtIds)
                ? array_values(array_intersect($districtIds, $clusterDistrictIds))
                : $clusterDistrictIds;

            $clusterApplied = true;
        }

        // Build base query
        $query = PWRData::query();


         // Apply filters
        if (!empty($districtIds)) {
            $query->whereIn('district_id', $districtIds);
        } elseif ($clusterApplied) {
            // Cluster selected but district intersection empty → no results
            $query->whereRaw('1 = 0');
        }

        // Apply filters
      //  if (!empty($districtIds)) {
        //    $query->whereIn('district_id', $districtIds);
       // }
        if (!empty($tehsilIds)) {
            $query->whereIn('tehsil_id', $tehsilIds);
        }
        if (!empty($ucIds)) {
            $query->whereIn('uc_id', $ucIds);
        }
        if (!empty($villageIds)) {
            $query->whereIn('village_id', $villageIds);
        }
        if (!empty($wealthRankings)) {
            $query->whereIn('wealth_ranking', $wealthRankings);
        }
        if (!empty($statuses)) {
            $query->whereIn('status', $statuses);
        }

        // Field team restriction
        if ($user->hasRole('field_team') && $user->district_id) {
            $query->where('district_id', $user->district_id);
        }

        // Get counts
        $totalSubmissions = $query->count();

        // Status breakdown
        $statusData = [
            'pending' => (clone $query)->where('status', 'pending')->count(),
            'forwarded' => (clone $query)->where('status', 'forwarded')->count(),
            'under_review' => (clone $query)->where('status', 'under_review')->count(),
            'approved' => (clone $query)->where('status', 'approved')->count(),
        ];

        // Wealth ranking breakdown
        $wealthData = [
            'Ultra_Poor' => (clone $query)->where('wealth_ranking', 'Ultra_Poor')->count(),
            'Vulnerale_Poor' => (clone $query)->where('wealth_ranking', 'Vulnerale_Poor')->count(),
            'Transitory_Poor' => (clone $query)->where('wealth_ranking', 'Transitory_Poor')->count(),
            'Non_Poor' => (clone $query)->where('wealth_ranking', 'Non_Poor')->count(),
        ];

        // Location counts
        $locationCounts = [
            'districts' => (clone $query)->distinct('district_id')->count('district_id'),
            'tehsils' => (clone $query)->distinct('tehsil_id')->count('tehsil_id'),
            'ucs' => (clone $query)->distinct('uc_id')->count('uc_id'),
            'villages' => (clone $query)->distinct('village_id')->count('village_id'),
        ];

        // Last 7 days submissions
        $last7DaysData = (clone $query)
            ->select(DB::raw("DATE(submitted_at) as date"), DB::raw('count(*) as total'))
            ->whereNotNull('submitted_at')
            ->where('submitted_at', '>=', DB::raw("NOW() - INTERVAL '7 days'"))
            ->groupBy(DB::raw("DATE(submitted_at)"))
            ->orderBy('date', 'asc')
            ->get()
            ->map(function($item) {
                return [
                    'date' => date('M d', strtotime($item->date)),
                    'day' => date('D', strtotime($item->date)),
                    'total' => $item->total
                ];
            });

        // Fill missing dates
        $dates = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $dateKey = date('M d', strtotime($date));
            $dayKey = date('D', strtotime($date));
            $existing = $last7DaysData->firstWhere('date', $dateKey);
            $dates[] = [
                'date' => $dateKey,
                'day' => $dayKey,
                'total' => $existing ? $existing['total'] : 0
            ];
        }

        // Top districts
        $topDistricts = (clone $query)
            ->select('district_id', DB::raw('count(*) as total'))
            ->whereNotNull('district_id')
            ->groupBy('district_id')
            ->orderBy('total', 'desc')
            ->limit(10)
            ->with('district')
            ->get()
            ->map(function($item) {
                return [
                    'name' => $item->district->name ?? 'Unknown',
                    'total' => $item->total
                ];
            });

            // District-wise submissions for last 7 days
            $districtLast7Days = (clone $query)
                ->select('district_id', DB::raw('DATE(submitted_at) as date'), DB::raw('count(*) as total'))
                ->whereNotNull('submitted_at')
                ->where('submitted_at', '>=', DB::raw("NOW() - INTERVAL '7 days'"))
                ->whereNotNull('district_id')
                ->groupBy('district_id', DB::raw('DATE(submitted_at)'))
                ->orderBy('district_id')
                ->orderBy('date', 'asc')
                ->get()
                ->groupBy('district_id')
                ->map(function($items) {
                    $districtName = $items->first()->district->name ?? 'Unknown';
                    $dailyData = [];
                    for ($i = 6; $i >= 0; $i--) {
                        $date = date('Y-m-d', strtotime("-$i days"));
                        $dateKey = date('M d', strtotime($date));
                        $item = $items->firstWhere('date', $date);
                        $dailyData[] = [
                            'date' => $dateKey,
                            'total' => $item ? $item->total : 0
                        ];
                    }
                    return [
                        'district_name' => $districtName,
                        'data' => $dailyData
                    ];
                })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'total_submissions' => $totalSubmissions,
                'status_breakdown' => $statusData,
                'wealth_breakdown' => $wealthData,
                'location_counts' => $locationCounts,
                'last_7_days' => $dates,
                'top_districts' => $topDistricts,
                'district_last_7_days' => $districtLast7Days,
            ]
        ]);
    }
}
