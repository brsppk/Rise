<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LipData;
use App\Models\Location;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LIPDashboardController extends Controller
{
    /**
     * Display the LIP dashboard page
     */
    public function index()
    {
        return view('content.dashboard.lip-dashboard');
    }

    /**
     * Get filter options for LIP dashboard
     */
    public function getFilterOptions()
    {
        try {
            // Get only locations that have LIP data
            $districts = Location::where('type', 1)
                ->whereExists(function($query) {
                    $query->select(DB::raw(1))
                        ->from('lip_data')
                        ->whereColumn('lip_data.district_id', 'locations.id');
                })
                ->orderBy('name')
                ->get(['id', 'name']);
            
            $tehsils = Location::where('type', 2)
                ->whereExists(function($query) {
                    $query->select(DB::raw(1))
                        ->from('lip_data')
                        ->whereColumn('lip_data.tehsil_id', 'locations.id');
                })
                ->orderBy('name')
                ->get(['id', 'name', 'parent_id']);
            
            $ucs = Location::where('type', 3)
                ->whereExists(function($query) {
                    $query->select(DB::raw(1))
                        ->from('lip_data')
                        ->whereColumn('lip_data.uc_id', 'locations.id');
                })
                ->orderBy('name')
                ->get(['id', 'name', 'parent_id']);
            
            $villages = Location::where('type', 4)
                ->whereExists(function($query) {
                    $query->select(DB::raw(1))
                        ->from('lip_data')
                        ->whereColumn('lip_data.village_id', 'locations.id');
                })
                ->orderBy('name')
                ->get(['id', 'name', 'parent_id']);

            // LIP statuses
            $lipStatuses = [
                'draft' => 'Draft',
                'pending' => 'Pending',
                'forwarded' => 'Forwarded',
                'under_review' => 'Under Review',
                'approved' => 'Approved',
                'rejected' => 'Rejected',
            ];

            // Gender options
            $genders = [
                'male' => 'Male',
                'female' => 'Female',
                'other' => 'Other',
            ];

            return response()->json([
                'success' => true,
                'districts' => $districts,
                'tehsils' => $tehsils,
                'ucs' => $ucs,
                'villages' => $villages,
                'lip_statuses' => $lipStatuses,
                'genders' => $genders,
            ]);
        } catch (\Exception $e) {
            Log::error('LIP Filter Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching filter options: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get LIP dashboard data with filters
     */
    public function getDashboardData(Request $request)
    {
        try {
            Log::info('LIP Dashboard Data Request', $request->all());
            
            $user = Auth::user();

            // Get filter values
            $districtIds = $request->get('districts') ? explode(',', $request->get('districts')) : [];
            $tehsilIds = $request->get('tehsils') ? explode(',', $request->get('tehsils')) : [];
            $ucIds = $request->get('ucs') ? explode(',', $request->get('ucs')) : [];
            $villageIds = $request->get('villages') ? explode(',', $request->get('villages')) : [];
            $statuses = $request->get('statuses') ? explode(',', $request->get('statuses')) : [];
            $genders = $request->get('genders') ? explode(',', $request->get('genders')) : [];

            // Build base query
            $query = LipData::with(['earnings', 'expenses', 'materials', 'skills', 'district', 'tehsil', 'uc', 'village']);

            // Apply location filters
            if (!empty($districtIds)) {
                $query->whereIn('district_id', $districtIds);
            }
            if (!empty($tehsilIds)) {
                $query->whereIn('tehsil_id', $tehsilIds);
            }
            if (!empty($ucIds)) {
                $query->whereIn('uc_id', $ucIds);
            }
            if (!empty($villageIds)) {
                $query->whereIn('village_id', $villageIds);
            }

            // Apply status filters
            if (!empty($statuses)) {
                $query->whereIn('status', $statuses);
            }

            // Apply gender filters
            if (!empty($genders)) {
                $query->whereIn('gender', $genders);
            }

            // Field team restriction
            if ($user && $user->hasRole('field_team') && $user->district_id) {
                $query->where('district_id', $user->district_id);
            }

            Log::info('SQL Query:', ['sql' => $query->toSql(), 'bindings' => $query->getBindings()]);

            // Get all LIP records
            $lipRecords = $query->get();
            
            Log::info('Total LIP Records Found: ' . $lipRecords->count());

            // If no records, return empty data
            if ($lipRecords->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'data' => $this->getEmptyDashboardData()
                ]);
            }

            // Calculate dashboard data
            $dashboardData = $this->calculateDashboardData($lipRecords);

            return response()->json([
                'success' => true,
                'data' => $dashboardData
            ]);

        } catch (\Exception $e) {
            Log::error('LIP Dashboard Error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Error fetching dashboard data: ' . $e->getMessage(),
                'data' => $this->getEmptyDashboardData()
            ], 500);
        }
    }

    /**
     * Calculate all dashboard data from LIP records
     */
    private function calculateDashboardData($lipRecords)
    {
        // Total submissions
        $totalSubmissions = $lipRecords->count();

        // Status breakdown
        $statusBreakdown = [
            'draft' => 0,
            'pending' => 0,
            'forwarded' => 0,
            'under_review' => 0,
            'approved' => 0,
            'rejected' => 0,
        ];

        // Gender breakdown
        $genderBreakdown = [
            'male' => 0,
            'female' => 0,
            'other' => 0,
        ];

        // Age categories
        $ageCategories = [
            'below_18' => 0,
            '18_to_25' => 0,
            '26_to_35' => 0,
            '36_to_45' => 0,
            '46_to_55' => 0,
            'above_55' => 0,
        ];

        // Business stats
        $businessStats = [
            'has_business' => 0,
            'no_business' => 0,
            'total_businesses' => 0,
        ];

        // Location counts
        $locationCounts = [
            'districts' => 0,
            'tehsils' => 0,
            'ucs' => 0,
            'villages' => 0,
        ];

        // Top districts
        $districtData = [];

        // Business Analysis - Group by business name
        $businessAnalysis = [];

        // Skills Analysis
        $skillsData = [];

        // Materials Analysis
        $materialsData = [];

        // Process each LIP record
        foreach ($lipRecords as $lip) {
            // Status breakdown
            $status = $lip->status ?? 'draft';
            if (isset($statusBreakdown[$status])) {
                $statusBreakdown[$status]++;
            }

            // Gender breakdown
            $gender = $lip->gender ?? 'other';
            if (isset($genderBreakdown[$gender])) {
                $genderBreakdown[$gender]++;
            }

            // Age categories
            $age = (int)($lip->age ?? 0);
            if ($age < 18) {
                $ageCategories['below_18']++;
            } elseif ($age >= 18 && $age <= 25) {
                $ageCategories['18_to_25']++;
            } elseif ($age >= 26 && $age <= 35) {
                $ageCategories['26_to_35']++;
            } elseif ($age >= 36 && $age <= 45) {
                $ageCategories['36_to_45']++;
            } elseif ($age >= 46 && $age <= 55) {
                $ageCategories['46_to_55']++;
            } elseif ($age > 55) {
                $ageCategories['above_55']++;
            }

            // Business stats
            if ($lip->business_exists) {
                $businessStats['has_business']++;
                $businessStats['total_businesses']++;
            } else {
                $businessStats['no_business']++;
            }

            // Business Analysis - Group by business name
            if ($lip->business_name) {
                $businessName = $lip->business_name;
                if (!isset($businessAnalysis[$businessName])) {
                    $businessAnalysis[$businessName] = [
                        'business_name' => $businessName,
                        'applications' => 0,
                        'approved_count' => 0,
                        'pending_count' => 0,
                        'forwarded_count' => 0,
                        'under_review_count' => 0,
                        'rejected_count' => 0,
                    ];
                }
                
                $businessAnalysis[$businessName]['applications']++;
                
                // Status counts per business
                if ($lip->status == 'approved') {
                    $businessAnalysis[$businessName]['approved_count']++;
                } elseif ($lip->status == 'pending') {
                    $businessAnalysis[$businessName]['pending_count']++;
                } elseif ($lip->status == 'forwarded') {
                    $businessAnalysis[$businessName]['forwarded_count']++;
                } elseif ($lip->status == 'under_review') {
                    $businessAnalysis[$businessName]['under_review_count']++;
                } elseif ($lip->status == 'rejected') {
                    $businessAnalysis[$businessName]['rejected_count']++;
                }
            }

            // Skills Analysis
            foreach ($lip->skills as $skill) {
                $skillName = $skill->skill_name ?? $skill->name ?? 'Unknown Skill';
                if (!isset($skillsData[$skillName])) {
                    $skillsData[$skillName] = 0;
                }
                $skillsData[$skillName]++;
            }

            // Materials Analysis - collect materials from lip_materials
            foreach ($lip->materials as $material) {
                $materialName = $material->name_detail ?? $material->name ?? 'Unknown Material';
                if (!isset($materialsData[$materialName])) {
                    $materialsData[$materialName] = 0;
                }
                $materialsData[$materialName]++;
            }

            // Top districts
            if ($lip->district_id) {
                $districtName = $lip->district->name ?? 'Unknown';
                if (!isset($districtData[$districtName])) {
                    $districtData[$districtName] = 0;
                }
                $districtData[$districtName]++;
            }
        }

        // Location counts
        $locationCounts = [
            'districts' => $lipRecords->unique('district_id')->filter()->count(),
            'tehsils' => $lipRecords->unique('tehsil_id')->filter()->count(),
            'ucs' => $lipRecords->unique('uc_id')->filter()->count(),
            'villages' => $lipRecords->unique('village_id')->filter()->count(),
        ];

        // Sort districts and get top 10
        arsort($districtData);
        $topDistricts = [];
        $counter = 0;
        foreach ($districtData as $name => $total) {
            if ($counter >= 10) break;
            $topDistricts[] = ['name' => $name, 'total' => $total];
            $counter++;
        }

        // Sort business analysis by applications and get top 20
        usort($businessAnalysis, function($a, $b) {
            return $b['applications'] - $a['applications'];
        });
        $topBusinesses = array_slice($businessAnalysis, 0, 20);

        // Sort skills and get top 15
        arsort($skillsData);
        $skillsData = array_slice($skillsData, 0, 15);

        // Sort materials and get top 15
        arsort($materialsData);
        $materialsData = array_slice($materialsData, 0, 15);

        return [
            'total_submissions' => $totalSubmissions,
            'status_breakdown' => $statusBreakdown,
            'gender_breakdown' => $genderBreakdown,
            'age_categories' => $ageCategories,
            'business_stats' => $businessStats,
            'location_counts' => $locationCounts,
            'top_districts' => $topDistricts,
            'top_businesses' => $topBusinesses,
            'skills_data' => $skillsData,
            'materials_data' => $materialsData,
        ];
    }

    /**
     * Get empty dashboard data structure
     */
    private function getEmptyDashboardData()
    {
        return [
            'total_submissions' => 0,
            'status_breakdown' => [
                'draft' => 0,
                'pending' => 0,
                'forwarded' => 0,
                'under_review' => 0,
                'approved' => 0,
                'rejected' => 0,
            ],
            'gender_breakdown' => [
                'male' => 0,
                'female' => 0,
                'other' => 0,
            ],
            'age_categories' => [
                'below_18' => 0,
                '18_to_25' => 0,
                '26_to_35' => 0,
                '36_to_45' => 0,
                '46_to_55' => 0,
                'above_55' => 0,
            ],
            'business_stats' => [
                'has_business' => 0,
                'no_business' => 0,
                'total_businesses' => 0,
            ],
            'location_counts' => [
                'districts' => 0,
                'tehsils' => 0,
                'ucs' => 0,
                'villages' => 0,
            ],
            'top_districts' => [],
            'top_businesses' => [],
            'skills_data' => [],
            'materials_data' => [],
        ];
    }
}