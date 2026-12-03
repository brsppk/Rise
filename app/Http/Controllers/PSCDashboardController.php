<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Psc;
use App\Models\Location;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PSCDashboardController extends Controller
{
    /**
     * Display the PSC dashboard page
     */
    public function index()
    {
        return view('content.dashboard.psc-dashboard');
    }

    /**
     * Get filter options for PSC dashboard
     */
    public function getFilterOptions()
    {
        try {
            $districts = Location::where('type', 1)->orderBy('name')->get(['id', 'name']);
            $tehsils = Location::where('type', 2)->orderBy('name')->get(['id', 'name', 'parent_id']);
            $ucs = Location::where('type', 3)->orderBy('name')->get(['id', 'name', 'parent_id']);
            $villages = Location::where('type', 4)->orderBy('name')->get(['id', 'name', 'parent_id']);

            // PSC specific statuses - Only 3 statuses
            $pscStatuses = [
                'forwarded' => 'Forwarded',
                'under_review' => 'Under Review',
                'approved' => 'Approved',
            ];

            // Poverty categories from Psc model
            $povertyCategories = [
                'Ultra Poor' => 'Ultra Poor',
                'Vulnerable Poor' => 'Vulnerable Poor',
                'Transitory Poor' => 'Transitory Poor',
                'Non Poor' => 'Non Poor'
            ];

            return response()->json([
                'success' => true,
                'districts' => $districts,
                'tehsils' => $tehsils,
                'ucs' => $ucs,
                'villages' => $villages,
                'psc_statuses' => $pscStatuses,
                'poverty_categories' => $povertyCategories,
            ]);
        } catch (\Exception $e) {
            Log::error('PSC Filter Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching filter options: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get PSC dashboard data with filters
     */
    public function getDashboardData(Request $request)
    {
        try {
            Log::info('PSC Dashboard Data Request', $request->all());
            
            $user = Auth::user();

            // Get filter values
            $districtIds = $request->get('districts') ? explode(',', $request->get('districts')) : [];
            $tehsilIds = $request->get('tehsils') ? explode(',', $request->get('tehsils')) : [];
            $ucIds = $request->get('ucs') ? explode(',', $request->get('ucs')) : [];
            $villageIds = $request->get('villages') ? explode(',', $request->get('villages')) : [];
            $povertyCategories = $request->get('poverty_categories') ? explode(',', $request->get('poverty_categories')) : [];
            $statuses = $request->get('statuses') ? explode(',', $request->get('statuses')) : [];

            Log::info('Filters:', [
                'districts' => $districtIds,
                'tehsils' => $tehsilIds,
                'ucs' => $ucIds,
                'villages' => $villageIds,
                'poverty' => $povertyCategories,
                'statuses' => $statuses
            ]);

            // Build base query
            $query = Psc::query();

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

            // Field team restriction
            if ($user && $user->hasRole('field_team') && $user->district_id) {
                $query->where('district_id', $user->district_id);
            }

            Log::info('SQL Query:', ['sql' => $query->toSql(), 'bindings' => $query->getBindings()]);

            // Get all PSC records with their members
            $pscRecords = $query->with('members')->get();
            
            Log::info('Total PSC Records Found: ' . $pscRecords->count());

            // If no records, return empty data
            if ($pscRecords->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'data' => $this->getEmptyDashboardData()
                ]);
            }

            // Filter by poverty category if selected
            if (!empty($povertyCategories)) {
                $pscRecords = $pscRecords->filter(function($psc) use ($povertyCategories) {
                    try {
                        $category = $psc->getPovertyCategory()['category'] ?? 'Non Poor';
                        return in_array($category, $povertyCategories);
                    } catch (\Exception $e) {
                        Log::error('Error getting poverty category for PSC ' . $psc->id . ': ' . $e->getMessage());
                        return false;
                    }
                });
            }

            Log::info('Filtered PSC Records: ' . $pscRecords->count());

            // Calculate dashboard data
            $dashboardData = $this->calculateDashboardData($pscRecords);

            return response()->json([
                'success' => true,
                'data' => $dashboardData
            ]);

        } catch (\Exception $e) {
            Log::error('PSC Dashboard Error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Error fetching dashboard data: ' . $e->getMessage(),
                'data' => $this->getEmptyDashboardData()
            ], 500);
        }
    }

    /**
     * Calculate all dashboard data from PSC records
     */
    private function calculateDashboardData($pscRecords)
    {
        // Total submissions
        $totalSubmissions = $pscRecords->count();

        // Status breakdown - Only 3 statuses
        $statusBreakdown = [
            'forwarded' => 0,
            'under_review' => 0,
            'approved' => 0,
        ];

        // Poverty category breakdown
        $categoryBreakdown = [
            'Ultra Poor' => 0,
            'Vulnerable Poor' => 0,
            'Transitory Poor' => 0,
            'Non Poor' => 0,
        ];

        // Demographics
        $demographics = [
            'total_members' => 0,
            'total_households' => 0,
            'total_males' => 0,
            'total_females' => 0,
            'total_children' => 0,
            'total_adults' => 0,
            'total_elderly' => 0,
            'total_pwds' => 0,
            'female_headed_households' => 0,
            'male_headed_households' => 0,
            'school_going_children' => 0,
            'school_not_going_children' => 0,
        ];

        // Age categories
        $ageCategories = [
            'below_5' => 0,
            '5_to_12' => 0,
            '13_to_18' => 0,
            '19_to_40' => 0,
            '41_to_60' => 0,
            'above_60' => 0,
        ];

        // Education breakdown
        $educationBreakdown = [
            'never_attended' => 0,
            'primary' => 0,
            'middle' => 0,
            'secondary' => 0,
            'higher_secondary' => 0,
            'graduate' => 0,
            'post_graduate' => 0,
            'technical' => 0,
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

        // Process each PSC record
        foreach ($pscRecords as $psc) {
            // Status breakdown
            $status = $psc->status ?? 'forwarded';
            if (isset($statusBreakdown[$status])) {
                $statusBreakdown[$status]++;
            }

            // Poverty category
            try {
                $povertyInfo = $psc->getPovertyCategory();
                $category = $povertyInfo['category'] ?? 'Non Poor';
                if (isset($categoryBreakdown[$category])) {
                    $categoryBreakdown[$category]++;
                }
            } catch (\Exception $e) {
                Log::error('Error getting poverty category: ' . $e->getMessage());
                $categoryBreakdown['Non Poor']++;
            }

            // Demographics from model fields
            $demographics['total_households']++;
            $demographics['total_members'] += (int)($psc->total_members ?? 0);
            $demographics['total_males'] += (int)($psc->males ?? 0);
            $demographics['total_females'] += (int)($psc->females ?? 0);
            $demographics['total_pwds'] += (int)($psc->disables ?? 0);
            $demographics['school_going_children'] += (int)($psc->school_going_children ?? 0);
            $demographics['school_not_going_children'] += (int)($psc->school_not_going_children ?? 0);

            // Head of household
            try {
                $head = $psc->getHeadOfHousehold();
                if ($head) {
                    if (($head->gender ?? 0) == 2) {
                        $demographics['female_headed_households']++;
                    } else {
                        $demographics['male_headed_households']++;
                    }

                    // Education level
                    $eduLevel = $head->edu_level ?? null;
                    $eduCategory = $this->getEducationLevelCategory($eduLevel);
                    if (isset($educationBreakdown[$eduCategory])) {
                        $educationBreakdown[$eduCategory]++;
                    }
                }
            } catch (\Exception $e) {
                Log::error('Error processing head of household: ' . $e->getMessage());
            }

            // Process members
            try {
                foreach ($psc->members as $member) {
                    $age = (int)($member->age ?? 0);
                    
                    // Age categories
                    if ($age < 5) {
                        $ageCategories['below_5']++;
                    } elseif ($age >= 5 && $age <= 12) {
                        $ageCategories['5_to_12']++;
                    } elseif ($age >= 13 && $age <= 18) {
                        $ageCategories['13_to_18']++;
                    } elseif ($age >= 19 && $age <= 40) {
                        $ageCategories['19_to_40']++;
                    } elseif ($age >= 41 && $age <= 60) {
                        $ageCategories['41_to_60']++;
                    } elseif ($age > 60) {
                        $ageCategories['above_60']++;
                    }

                    // Child, adult, elderly
                    if ($age < 18) {
                        $demographics['total_children']++;
                    } elseif ($age >= 18 && $age <= 60) {
                        $demographics['total_adults']++;
                    } elseif ($age > 60) {
                        $demographics['total_elderly']++;
                    }
                }
            } catch (\Exception $e) {
                Log::error('Error processing members: ' . $e->getMessage());
            }

            // Top districts
            if ($psc->district_id) {
                $districtName = $psc->district->name ?? 'Unknown';
                if (!isset($districtData[$districtName])) {
                    $districtData[$districtName] = 0;
                }
                $districtData[$districtName]++;
            }
        }

        // Location counts
        $locationCounts = [
            'districts' => $pscRecords->unique('district_id')->filter()->count(),
            'tehsils' => $pscRecords->unique('tehsil_id')->filter()->count(),
            'ucs' => $pscRecords->unique('uc_id')->filter()->count(),
            'villages' => $pscRecords->unique('village_id')->filter()->count(),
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

        // Last 7 days submissions
        $last7Days = $this->getLast7DaysData($pscRecords);

        // Wealth breakdown (for chart - using category breakdown)
        $wealthBreakdown = [
            'Ultra_Poor' => $categoryBreakdown['Ultra Poor'] ?? 0,
            'Vulnerale_Poor' => $categoryBreakdown['Vulnerable Poor'] ?? 0,
            'Transitory_Poor' => $categoryBreakdown['Transitory Poor'] ?? 0,
            'Non_Poor' => $categoryBreakdown['Non Poor'] ?? 0,
        ];

        return [
            'total_submissions' => $totalSubmissions,
            'status_breakdown' => $statusBreakdown,
            'category_breakdown' => $categoryBreakdown,
            'wealth_breakdown' => $wealthBreakdown,
            'demographics' => $demographics,
            'age_categories' => $ageCategories,
            'education_breakdown' => $educationBreakdown,
            'location_counts' => $locationCounts,
            'last_7_days' => $last7Days,
            'top_districts' => $topDistricts,
        ];
    }

    /**
     * Get last 7 days data
     */
    private function getLast7DaysData($pscRecords)
    {
        $result = [];
        
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $dateKey = date('M d', strtotime($date));
            
            $count = $pscRecords->filter(function($psc) use ($date) {
                return $psc->submitted_at && $psc->submitted_at->format('Y-m-d') == $date;
            })->count();
            
            $result[] = [
                'date' => $dateKey,
                'day' => date('D', strtotime($date)),
                'total' => $count
            ];
        }
        
        return $result;
    }

    /**
     * Get education level category
     */
    private function getEducationLevelCategory($eduLevel)
    {
        if ($eduLevel === null || $eduLevel == '') {
            return 'never_attended';
        }

        $level = (int)$eduLevel;

        if ($level == 0) {
            return 'never_attended';
        } elseif ($level >= 1 && $level <= 5) {
            return 'primary';
        } elseif ($level >= 6 && $level <= 8) {
            return 'middle';
        } elseif ($level >= 9 && $level <= 10) {
            return 'secondary';
        } elseif ($level >= 11 && $level <= 12) {
            return 'higher_secondary';
        } elseif ($level >= 13 && $level <= 14) {
            return 'graduate';
        } elseif ($level >= 15) {
            return 'post_graduate';
        }

        return 'never_attended';
    }

    /**
     * Get empty dashboard data structure
     */
    private function getEmptyDashboardData()
    {
        return [
            'total_submissions' => 0,
            'status_breakdown' => [
                'forwarded' => 0,
                'under_review' => 0,
                'approved' => 0,
            ],
            'category_breakdown' => [
                'Ultra Poor' => 0,
                'Vulnerable Poor' => 0,
                'Transitory Poor' => 0,
                'Non Poor' => 0,
            ],
            'wealth_breakdown' => [
                'Ultra_Poor' => 0,
                'Vulnerale_Poor' => 0,
                'Transitory_Poor' => 0,
                'Non_Poor' => 0,
            ],
            'demographics' => [
                'total_members' => 0,
                'total_households' => 0,
                'total_males' => 0,
                'total_females' => 0,
                'total_children' => 0,
                'total_adults' => 0,
                'total_elderly' => 0,
                'total_pwds' => 0,
                'female_headed_households' => 0,
                'male_headed_households' => 0,
                'school_going_children' => 0,
                'school_not_going_children' => 0,
            ],
            'age_categories' => [
                'below_5' => 0,
                '5_to_12' => 0,
                '13_to_18' => 0,
                '19_to_40' => 0,
                '41_to_60' => 0,
                'above_60' => 0,
            ],
            'education_breakdown' => [
                'never_attended' => 0,
                'primary' => 0,
                'middle' => 0,
                'secondary' => 0,
                'higher_secondary' => 0,
                'graduate' => 0,
                'post_graduate' => 0,
                'technical' => 0,
            ],
            'location_counts' => [
                'districts' => 0,
                'tehsils' => 0,
                'ucs' => 0,
                'villages' => 0,
            ],
            'last_7_days' => [],
            'top_districts' => [],
        ];
    }
}