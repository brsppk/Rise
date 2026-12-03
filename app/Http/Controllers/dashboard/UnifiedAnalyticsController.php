<?php

namespace App\Http\Controllers\dashboard;

use App\Http\Controllers\Controller;
use App\Models\IGG;
use App\Models\Location;
use App\Models\LipData;
use App\Models\PWRData;
use App\Models\Psc;
use App\Models\PscMember;
use App\Models\TvetData;
use App\Models\SocialEngagement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UnifiedAnalyticsController extends Controller
{
    private const BALOCHISTAN_LAT_MIN = 24.35;
    private const BALOCHISTAN_LAT_MAX = 32.8;
    private const BALOCHISTAN_LNG_MIN = 60.8;
    private const BALOCHISTAN_LNG_MAX = 71.3;

    public function index()
    {
        return view('content.dashboard.dashboards-modules-analytics');
    }

    public function getFilterOptions()
    {
        $districts = Location::where('type', 1)->orderBy('name')->get(['id', 'name']);
        $tehsils = Location::where('type', 2)->orderBy('name')->get(['id', 'name', 'parent_id']);
        $ucs = Location::where('type', 3)->orderBy('name')->get(['id', 'name', 'parent_id']);
        $villages = Location::where('type', 4)->orderBy('name')->get(['id', 'name', 'parent_id']);

        return response()->json([
            'districts' => $districts,
            'tehsils' => $tehsils,
            'ucs' => $ucs,
            'villages' => $villages,
        ]);
    }

    public function getData(Request $request)
    {
        $districtIds = $request->get('districts') ? explode(',', $request->get('districts')) : [];
        $tehsilIds = $request->get('tehsils') ? explode(',', $request->get('tehsils')) : [];
        $ucIds = $request->get('ucs') ? explode(',', $request->get('ucs')) : [];
        $villageIds = $request->get('villages') ? explode(',', $request->get('villages')) : [];
        $wealthRankings = $request->get('wealth_rankings') ? explode(',', $request->get('wealth_rankings')) : [];
        $statuses = $request->get('statuses') ? explode(',', $request->get('statuses')) : [];
        $clusterIds = $request->get('clusters') ? explode(',', $request->get('clusters')) : []; 

         $clusterMap = [
        'cluster_1' => [3, 4, 5],
        'cluster_2' => [1, 2, 6],
    ];

        $clusterApplied = false;
    if (!empty($clusterIds)) {
        $clusterDistrictIds = collect($clusterIds)
            ->flatMap(fn($c) => $clusterMap[$c] ?? [])
            ->unique()
            ->values()
            ->all();

        $districtIds = !empty($districtIds)
            ? array_values(array_intersect($districtIds, $clusterDistrictIds))
            : $clusterDistrictIds;

        $clusterApplied = true;
    }

        $pwrQuery = PWRData::query();
        $pscQuery = Psc::query();
        $pscMapQuery = Psc::query();
        $lipQuery = LipData::query();
        $iggQuery = IGG::query();
        $tvetQuery = TvetData::query();

        if ($clusterApplied && empty($districtIds)) {
    $pwrQuery->whereRaw('1 = 0');
    $pscQuery->whereRaw('1 = 0');
    $pscMapQuery->whereRaw('1 = 0');
    $lipQuery->whereRaw('1 = 0');
    $iggQuery->whereRaw('1 = 0');
    $tvetQuery->whereRaw('1 = 0');
}

        $this->applyLocationFilters($pwrQuery, $districtIds, $tehsilIds, $ucIds, $villageIds);
        $this->applyLocationFilters($pscQuery, $districtIds, $tehsilIds, $ucIds, $villageIds);
        $this->applyLocationFilters($lipQuery, $districtIds, $tehsilIds, $ucIds, $villageIds);
        $this->applyLocationFilters($iggQuery, $districtIds, $tehsilIds, $ucIds, $villageIds);
        $this->applyLocationFilters($tvetQuery, $districtIds, $tehsilIds, $ucIds, $villageIds);

        $tvetApprovedQuery = TvetData::query();
        $this->applyLocationFilters($tvetApprovedQuery, $districtIds, $tehsilIds, $ucIds, $villageIds);
        $tvetApprovedQuery->where('status', 'approved');

        $this->applyStatusFilters($pwrQuery, $pscQuery, $lipQuery, $tvetQuery, $statuses);
        $this->applyWealthFilters($pwrQuery, $pscQuery, $wealthRankings);

        if (!empty($statuses)) {
            $pscMapQuery->whereIn('status', $statuses);
        }
        if (!empty($wealthRankings)) {
            $pscMapQuery->whereIn('wealth_ranking', $wealthRankings);
        }

        $totalPwr = (clone $pwrQuery)->count();
        $totalPsc = (clone $pscQuery)->count();
        $totalLip = (clone $lipQuery)->count();
        $totalIgg = (clone $iggQuery)->count();
        $totalTvet = (clone $tvetQuery)->count();

        $pwrStatus = $this->moduleStatusCounts($pwrQuery, ['pending', 'forwarded', 'under_review', 'approved'], 'status');
        $pscStatus = $this->moduleStatusCounts($pscQuery, ['pending', 'forwarded', 'under_review', 'approved'], 'status');
        $lipStatus = $this->moduleStatusCounts($lipQuery, ['draft', 'pending', 'forwarded', 'under_review', 'approved', 'rejected'], 'status');
        $tvetStatus = $this->moduleStatusCounts($tvetQuery, ['draft', 'forwarded', 'under_review', 'approved', 'rejected'], 'status');

        $pwrWealth = $this->buildPwrWealthBreakdown($pwrQuery);
        $pscWealth = $this->buildPscWealthBreakdown($pscQuery);
        $pscAgeGroups = $this->buildPscAgeGroups($pscQuery);
        $pscEducation = $this->buildPscHeadEducationBreakdown($pscQuery);
        $pscMapPoints = $this->buildPscMapPoints($pscMapQuery);
        $pscMale = (clone $pscQuery)->sum(DB::raw('COALESCE(males, 0)'));
        $pscFemale = (clone $pscQuery)->sum(DB::raw('COALESCE(females, 0)'));
        $pscBeneficiaries = (clone $pscQuery)->sum(DB::raw('COALESCE(total_members, 0)'));
        $pscFallbackMembers = $pscBeneficiaries ?: (clone $pscQuery)->sum(DB::raw('COALESCE(males, 0) + COALESCE(females, 0)'));
        $pscFemaleHeaded = $this->countFemaleHeadedPsc($pscQuery);
        $pscPwds = (clone $pscQuery)->sum(DB::raw('COALESCE(disables, 0)'));
        $pscChildrenUnder18 = $pscAgeGroups['<18'] ?? 0;
        $pscElderly = $pscAgeGroups['55+'] ?? 0;
        $pscHouseholds = $totalPsc;
        $pscAverageFamilySize = $pscHouseholds > 0 ? round(($pscBeneficiaries ?: $pscFallbackMembers) / $pscHouseholds, 1) : 0;

        $lipBusinessCategories = $this->buildLipBusinessCategories($lipQuery);
        $lipAgeGroups = $this->buildLipAgeGroups($lipQuery);
        $lipBusinessExists = $this->buildLipBusinessExists($lipQuery);

        $tvetDistrictWise = $this->buildIggLocationBreakdown($tvetApprovedQuery, 'district_id');
        $tvetTrainingTrade = $this->buildTvetTrainingTradeBreakdown($tvetApprovedQuery);
        $tvetEducationLevel = $this->buildTvetEducationLevelBreakdown($tvetApprovedQuery);
        $tvetSex = $this->buildTvetSexBreakdown($tvetApprovedQuery);
        $tvetAgeGroups = $this->buildTvetAgeGroups($tvetApprovedQuery);
        $tvetAgeGroupsByGender = $this->buildTvetAgeGroupsByGender($tvetApprovedQuery);

        $iggDistrictWise = $this->buildIggLocationBreakdown($iggQuery, 'district_id');
        $iggUcWise = $this->buildIggLocationBreakdown($iggQuery, 'uc_id');
	$iggCoverage = $this->buildIggCoverageMeta($iggQuery, $districtIds, $tehsilIds, $ucIds);
	$iggStatus = $this->moduleStatusCounts($iggQuery, ['forwarded', 'under_review', 'igg_under_review', 'approved'], 'status');        
	
$seQuery = SocialEngagement::query();
if (!empty($districtIds)) {
    $seQuery->whereIn('district_id', $districtIds);
}
if (!empty($tehsilIds)) {
    $seQuery->whereIn('tehsil_id', $tehsilIds);
}

$seTotal = (clone $seQuery)->count();
$seMale = (int) (clone $seQuery)->sum('attendance_male');
$seFemale = (int) (clone $seQuery)->sum('attendance_female');
$seStatusCounts = (clone $seQuery)
    ->selectRaw('status, count(*) as total')
    ->groupBy('status')
    ->pluck('total', 'status');
        




$iggAgeGroups = $this->buildIggAgeGroups($iggQuery);
        $iggAgeGroupsByGender = $this->buildIggAgeGroupsByGender($iggQuery);
        
        $iggGender = $this->buildIggGenderBreakdown($iggQuery);
        $iggTrade = $this->buildIggTradeBreakdown($iggQuery);
        $iggMapPoints = $this->buildIggMapPoints($iggQuery);

        $trendDates = [];
        $start = Carbon::now()->subDays(6);
        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i);
            $trendDates[] = [
                'date' => $date->format('Y-m-d'),
                'label' => $date->format('M d'),
            ];
        }

        $pwrTrend = $this->buildDailyTrend((clone $pwrQuery), 'submitted_at', $trendDates);
        $pscTrend = $this->buildDailyTrend((clone $pscQuery), 'submitted_at', $trendDates);
        $lipTrend = $this->buildDailyTrend((clone $lipQuery), 'entry_date', $trendDates);
        $tvetTrend = $this->buildDailyTrend((clone $tvetQuery), 'entry_date', $trendDates);

        $combinedWealth = $this->buildWealthBreakdown($pwrQuery, $pscQuery);

        $topDistricts = $this->buildTopDistricts($pwrQuery, $pscQuery, $lipQuery, $tvetQuery);

        $pwrWithPsc = $this->countMatchingCnic($pwrQuery, 'pwr_data', 'cnic', 'pscs', 'cnic_no');
        $pscWithLip = $this->countMatchingCnic($pscQuery, 'pscs', 'cnic_no', 'lip_data', 'cnic');
        $pwrWithLip = $this->countMatchingCnic($pwrQuery, 'pwr_data', 'cnic', 'lip_data', 'cnic');

        return response()->json([
            'success' => true,
            'data' => [
                'pwr' => [
                    'total' => $totalPwr,
                    'status' => $pwrStatus,
                    'wealth_breakdown' => $pwrWealth,
                ],
                'psc' => [
                    'total' => $pscHouseholds,
                    'households' => $pscHouseholds,
                    'beneficiaries' => $pscBeneficiaries ?: $pscFallbackMembers,
                    'avg_family_size' => $pscAverageFamilySize,
                    'status' => $pscStatus,
                    'wealth_breakdown' => $pscWealth,
                    'age_groups' => $pscAgeGroups,
                    'head_education' => $pscEducation,
                    'males' => $pscMale,
                    'females' => $pscFemale,
                    'children' => $pscChildrenUnder18,
                    'elderly' => $pscElderly,
                    'female_headed' => $pscFemaleHeaded,
                    'pwds' => $pscPwds,
                    'map_points' => $pscMapPoints,
                ],
                'lip' => [
                    'total' => $totalLip,
                    'status' => $lipStatus,
                    'business_categories' => $lipBusinessCategories,
                    'age_groups' => $lipAgeGroups,
                    'business_exists' => $lipBusinessExists,
                    'pwd_total' => 0,
                ],
                'tvet' => [
                    'total' => $totalTvet,
                    'status' => $tvetStatus,
                    'district_wise' => $tvetDistrictWise,
                    'training_trade' => $tvetTrainingTrade,
                    'education_level' => $tvetEducationLevel,
                    'sex' => $tvetSex,
                    'age_groups' => $tvetAgeGroups,
                    'age_groups_by_gender' => $tvetAgeGroupsByGender,
                ],
                'igg' => [
                    'total_beneficiaries' => $totalIgg,
		    'status' => $iggStatus,
                    'district_wise' => $iggDistrictWise,
                    'uc_wise' => $iggUcWise,
		    'coverage' => $iggCoverage, 
                    'age_groups' => $iggAgeGroups,
                    'age_groups_by_gender' => $iggAgeGroupsByGender,
                    'gender' => $iggGender,
                    'trade' => $iggTrade,
                    'map_points' => $iggMapPoints,
                ],


'social' => [
    'total' => $seTotal,
    'males' => $seMale,
    'females' => $seFemale,
    'participants' => $seMale + $seFemale,
    'forwarded' => (int) ($seStatusCounts['forwarded'] ?? 0),
    'under_review' => (int) ($seStatusCounts['under_review'] ?? 0),
    'approved' => (int) ($seStatusCounts['approved'] ?? 0),
],


                'module_totals' => [
                    'pwr' => $totalPwr,
                    'psc' => $totalPsc,
                    'lip' => $totalLip,
                    'igg' => $totalIgg,
                    'tvet' => $totalTvet,
                ],
                'status_breakdown' => [
                    'pwr' => $pwrStatus,
                    'psc' => $pscStatus,
                    'lip' => $lipStatus,
                    'tvet' => $tvetStatus,
                ],
                'trend_labels' => array_column($trendDates, 'label'),
                'trend_data' => [
                    'pwr' => $pwrTrend,
                    'psc' => $pscTrend,
                    'lip' => $lipTrend,
                    'tvet' => $tvetTrend,
                ],
                'wealth_breakdown' => $combinedWealth,
                'top_districts' => $topDistricts,
                'conversion' => [
                    'pwr_with_psc' => $pwrWithPsc,
                    'psc_with_lip' => $pscWithLip,
                    'pwr_with_lip' => $pwrWithLip,
                    'total_pwr' => $totalPwr,
                    'total_psc' => $totalPsc,
                ],
            ],
        ]);
    }

    protected function buildPwrWealthBreakdown($query)
    {
        $rankings = ['Ultra_Poor', 'Vulnerale_Poor', 'Transitory_Poor', 'Non_Poor'];
        $counts = (clone $query)
            ->whereIn('wealth_ranking', $rankings)
            ->select('wealth_ranking', DB::raw('count(*) as total'))
            ->groupBy('wealth_ranking')
            ->pluck('total', 'wealth_ranking')
            ->toArray();

        $breakdown = [];
        foreach ($rankings as $ranking) {
            $breakdown[$ranking] = $counts[$ranking] ?? 0;
        }

        return $breakdown;
    }

    protected function buildPscWealthBreakdown($query)
    {
        $rankings = ['Ultra_Poor', 'Vulnerale_Poor', 'Transitory_Poor', 'Non_Poor'];
        $counts = (clone $query)
            ->whereIn('wealth_ranking', $rankings)
            ->select('wealth_ranking', DB::raw('count(*) as total'))
            ->groupBy('wealth_ranking')
            ->pluck('total', 'wealth_ranking')
            ->toArray();

        $breakdown = [];
        foreach ($rankings as $ranking) {
            $breakdown[$ranking] = $counts[$ranking] ?? 0;
        }

        return $breakdown;
    }

    protected function buildPscAgeGroups($query)
    {
        $pscIds = (clone $query)->pluck('id')->toArray();
        if (empty($pscIds)) {
            return ['<18' => 0, '18-25' => 0, '26-35' => 0, '36-45' => 0, '46-55' => 0, '55+' => 0];
        }

        $row = PscMember::query()
            ->whereIn('psc_id', $pscIds)
            ->selectRaw(
                'SUM(CASE WHEN age < 18 THEN 1 ELSE 0 END) AS lt18,
                SUM(CASE WHEN age BETWEEN 18 AND 25 THEN 1 ELSE 0 END) AS between_18_25,
                SUM(CASE WHEN age BETWEEN 26 AND 35 THEN 1 ELSE 0 END) AS between_26_35,
                SUM(CASE WHEN age BETWEEN 36 AND 45 THEN 1 ELSE 0 END) AS between_36_45,
                SUM(CASE WHEN age BETWEEN 46 AND 55 THEN 1 ELSE 0 END) AS between_46_55,
                SUM(CASE WHEN age >= 56 THEN 1 ELSE 0 END) AS over_55'
            )
            ->first();

        return [
            '<18' => $row->lt18 ?? 0,
            '18-25' => $row->between_18_25 ?? 0,
            '26-35' => $row->between_26_35 ?? 0,
            '36-45' => $row->between_36_45 ?? 0,
            '46-55' => $row->between_46_55 ?? 0,
            '55+' => $row->over_55 ?? 0,
        ];
    }

    protected function buildPscHeadEducationBreakdown($query)
    {
        $rows = (clone $query)
            ->select('head_education', DB::raw('count(*) as total'))
            ->groupBy('head_education')
            ->get();

        $categories = [
            'Never attended' => 0,
            'Primary' => 0,
            'Middle' => 0,
            'Secondary' => 0,
            'Higher' => 0,
            'Unknown' => 0,
        ];

        foreach ($rows as $row) {
            $category = $this->normalizePscHeadEducationCategory($row->head_education);
            if (!array_key_exists($category, $categories)) {
                $category = 'Unknown';
            }
            $categories[$category] += $row->total;
        }

        return $categories;
    }

    protected function normalizePscHeadEducationCategory($value)
    {
        if ($value === null || trim((string)$value) === '') {
            return 'Unknown';
        }

        $normalized = strtolower(trim((string)$value));

        if (is_numeric($normalized)) {
            $code = (int) $normalized;
            if ($code === 1) {
                return 'Never attended';
            }
            if ($code === 2) {
                return 'Primary';
            }
            if ($code === 3) {
                return 'Middle';
            }
            if ($code === 4) {
                return 'Secondary';
            }
            if ($code >= 5) {
                return 'Higher';
            }
        }

        if (str_contains($normalized, 'never') || str_contains($normalized, 'no')) {
            return 'Never attended';
        }
        if (str_contains($normalized, 'primary')) {
            return 'Primary';
        }
        if (str_contains($normalized, 'middle')) {
            return 'Middle';
        }
        if (str_contains($normalized, 'secondary') || str_contains($normalized, 'matric') || str_contains($normalized, 'high')) {
            return 'Secondary';
        }
        if (str_contains($normalized, 'higher') || str_contains($normalized, 'graduate') || str_contains($normalized, 'degree') || str_contains($normalized, 'college') || str_contains($normalized, 'university')) {
            return 'Higher';
        }

        return 'Unknown';
    }

    protected function countFemaleHeadedPsc($query)
    {
        $pscIds = (clone $query)->pluck('id')->toArray();
        if (empty($pscIds)) {
            return 0;
        }

        return PscMember::query()
            ->whereIn('psc_id', $pscIds)
            ->where('head_flag', 1)
            ->where(function ($sub) {
                $sub->whereRaw("LOWER(gender) = 'female'")
                    ->orWhere('gender', '2')
                    ->orWhere('gender', 'Female')
                    ->orWhere('gender', 'female');
            })
            ->count();
    }

    protected function buildLipBusinessCategories($query)
    {
        $rows = (clone $query)
            ->select('business_name', DB::raw('count(*) as total'))
            ->groupBy('business_name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return $rows->map(function ($row) {
            return [
                'name' => $row->business_name ?: 'Unknown',
                'total' => $row->total,
            ];
        })->toArray();
    }

    protected function buildLipAgeGroups($query)
    {
        $row = (clone $query)
            ->selectRaw(
                'SUM(CASE WHEN age < 18 THEN 1 ELSE 0 END) AS lt18,
                SUM(CASE WHEN age BETWEEN 18 AND 25 THEN 1 ELSE 0 END) AS between_18_25,
                SUM(CASE WHEN age BETWEEN 26 AND 35 THEN 1 ELSE 0 END) AS between_26_35,
                SUM(CASE WHEN age BETWEEN 36 AND 45 THEN 1 ELSE 0 END) AS between_36_45,
                SUM(CASE WHEN age BETWEEN 46 AND 55 THEN 1 ELSE 0 END) AS between_46_55,
                SUM(CASE WHEN age >= 56 THEN 1 ELSE 0 END) AS over_55'
            )
            ->first();

        return [
            '<18' => $row->lt18 ?? 0,
            '18-25' => $row->between_18_25 ?? 0,
            '26-35' => $row->between_26_35 ?? 0,
            '36-45' => $row->between_36_45 ?? 0,
            '46-55' => $row->between_46_55 ?? 0,
            '55+' => $row->over_55 ?? 0,
        ];
    }

    protected function buildLipBusinessExists($query)
    {
        $row = (clone $query)
            ->selectRaw(
                "SUM(CASE WHEN business_exists IS TRUE THEN 1 ELSE 0 END) AS yes,
                SUM(CASE WHEN business_exists IS FALSE THEN 1 ELSE 0 END) AS no"
            )
            ->first();

        return [
            'yes' => $row->yes ?? 0,
            'no' => $row->no ?? 0,
        ];
    }

    protected function buildTvetTrainingTradeBreakdown($query, int $limit = 8)
    {
        return (clone $query)
            ->selectRaw("COALESCE(NULLIF(TRIM(training_trade), ''), 'Unknown') as training_trade, count(*) as total")
            ->groupByRaw("COALESCE(NULLIF(TRIM(training_trade), ''), 'Unknown')")
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                return [
                    'name' => $row->training_trade,
                    'total' => (int) $row->total,
                ];
            })->values()->all();
    }

    protected function buildTvetEducationLevelBreakdown($query, int $limit = 8)
    {
        return (clone $query)
            ->selectRaw("COALESCE(NULLIF(TRIM(education_level), ''), 'Unknown') as education_level, count(*) as total")
            ->groupByRaw("COALESCE(NULLIF(TRIM(education_level), ''), 'Unknown')")
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                return [
                    'name' => $this->titleCaseLabel($row->education_level),
                    'total' => (int) $row->total,
                ];
            })->values()->all();
    }

    protected function buildTvetSexBreakdown($query)
    {
        $rows = (clone $query)
            ->selectRaw("COALESCE(NULLIF(TRIM(LOWER(sex)), ''), 'unknown') as sex, count(*) as total")
            ->groupByRaw("COALESCE(NULLIF(TRIM(LOWER(sex)), ''), 'unknown')")
            ->orderByDesc('total')
            ->get();

        $result = ['Male' => 0, 'Female' => 0, 'Unknown' => 0];

        foreach ($rows as $row) {
            $key = match ($row->sex) {
                'male', 'm', '1' => 'Male',
                'female', 'f', '2' => 'Female',
                default => 'Unknown',
            };

            $result[$key] += (int) $row->total;
        }

        return $result;
    }

    protected function buildTvetAgeGroups($query)
    {
        $row = (clone $query)
            ->selectRaw(
                'SUM(CASE WHEN age < 18 THEN 1 ELSE 0 END) AS lt18,
                SUM(CASE WHEN age BETWEEN 18 AND 25 THEN 1 ELSE 0 END) AS between_18_25,
                SUM(CASE WHEN age BETWEEN 26 AND 35 THEN 1 ELSE 0 END) AS between_26_35,
                SUM(CASE WHEN age BETWEEN 36 AND 45 THEN 1 ELSE 0 END) AS between_36_45,
                SUM(CASE WHEN age BETWEEN 46 AND 55 THEN 1 ELSE 0 END) AS between_46_55,
                SUM(CASE WHEN age >= 56 THEN 1 ELSE 0 END) AS over_55'
            )
            ->first();

        return [
            '<18' => (int) ($row->lt18 ?? 0),
            '18-25' => (int) ($row->between_18_25 ?? 0),
            '26-35' => (int) ($row->between_26_35 ?? 0),
            '36-45' => (int) ($row->between_36_45 ?? 0),
            '46-55' => (int) ($row->between_46_55 ?? 0),
            '55+' => (int) ($row->over_55 ?? 0),
        ];
    }

    protected function buildIggLocationBreakdown($query, string $column, int $limit = 10)
    {
        $rows = (clone $query)
            ->whereNotNull($column)
            ->select($column, DB::raw('count(*) as total'))
            ->groupBy($column)
            ->orderByDesc('total')
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $locationNames = Location::whereIn('id', $rows->pluck($column)->filter()->unique()->values())
            ->pluck('name', 'id')
            ->toArray();

        return $rows->map(function ($row) use ($column, $locationNames) {
            $locationId = $row->{$column};
            return [
                'name' => $locationNames[$locationId] ?? 'Unknown',
                'total' => (int) $row->total,
            ];
        })->values()->all();
    }

protected function buildIggCoverageMeta($iggQuery, array $districtIds, array $tehsilIds, array $ucIds, int $limit = 10): array
{
    $districtScope = Location::where('type', 1);
    if (!empty($districtIds)) {
        $districtScope->whereIn('id', $districtIds);
    }
    $districtTotal = $districtScope->count();

    $districtCovered = (clone $iggQuery)
        ->whereNotNull('district_id')
        ->distinct()
        ->count('district_id');

    $ucScope = Location::where('type', 3);
    if (!empty($ucIds)) {
        $ucScope->whereIn('id', $ucIds);
    } elseif (!empty($tehsilIds)) {
        $ucScope->whereIn('parent_id', $tehsilIds);
    } elseif (!empty($districtIds)) {
        $tehsilsInDistricts = Location::where('type', 2)
            ->whereIn('parent_id', $districtIds)
            ->pluck('id');
        $ucScope->whereIn('parent_id', $tehsilsInDistricts);
    }
    $ucTotal = $ucScope->count();

    $ucCovered = (clone $iggQuery)
        ->whereNotNull('uc_id')
        ->distinct()
        ->count('uc_id');

    return [
        'district' => [
            'total'   => $districtTotal,
            'covered' => $districtCovered,
            'shown'   => min($districtCovered, $limit),
        ],
        'uc' => [
            'total'   => $ucTotal,
            'covered' => $ucCovered,
            'shown'   => min($ucCovered, $limit),
        ],
    ];
}

    protected function buildIggAgeGroups($query)
    {
        $cnicMembersSubquery = DB::table('psc_members')
            ->selectRaw(
                $this->cleanCnicExpression('member_cnic') . ' as cleaned_cnic,
                MAX(age) as age,
                MAX(LOWER(TRIM(CAST(gender AS TEXT)))) as gender_norm'
            )
            ->whereNotNull('member_cnic')
            ->where('member_cnic', '!=', '')
            ->groupByRaw($this->cleanCnicExpression('member_cnic'));

        $pscHeadByCnicSubquery = DB::table('pscs as p')
            ->join('psc_members as pm_head', function ($join) {
                $join->on('pm_head.psc_id', '=', 'p.id')
                    ->where('pm_head.head_flag', 1);
            })
            ->selectRaw(
                $this->cleanCnicExpression('p.cnic_no') . ' as cleaned_cnic,
                MAX(pm_head.age) as age,
                MAX(LOWER(TRIM(CAST(pm_head.gender AS TEXT)))) as gender_norm'
            )
            ->whereNotNull('p.cnic_no')
            ->where('p.cnic_no', '!=', '')
            ->groupByRaw($this->cleanCnicExpression('p.cnic_no'));

        $row = (clone $query)
            ->leftJoin('psc_members as pm_roster', 'igg.roster_id', '=', 'pm_roster.id')
            ->leftJoinSub($cnicMembersSubquery, 'pm_cnic', function ($join) {
                $join->on(DB::raw($this->cleanCnicExpression('igg.cnic')), '=', 'pm_cnic.cleaned_cnic');
            })
            ->leftJoinSub($pscHeadByCnicSubquery, 'psc_head_cnic', function ($join) {
                $join->on(DB::raw($this->cleanCnicExpression('igg.cnic')), '=', 'psc_head_cnic.cleaned_cnic');
            })
            ->selectRaw(
                'SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) < 18 THEN 1 ELSE 0 END) AS lt18,
                SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 18 AND 25 THEN 1 ELSE 0 END) AS between_18_25,
                SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 26 AND 35 THEN 1 ELSE 0 END) AS between_26_35,
                SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 36 AND 45 THEN 1 ELSE 0 END) AS between_36_45,
                SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 46 AND 55 THEN 1 ELSE 0 END) AS between_46_55,
                SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) >= 56 THEN 1 ELSE 0 END) AS over_55'
            )
            ->first();

        return [
            '<18' => (int) ($row->lt18 ?? 0),
            '18-25' => (int) ($row->between_18_25 ?? 0),
            '26-35' => (int) ($row->between_26_35 ?? 0),
            '36-45' => (int) ($row->between_36_45 ?? 0),
            '46-55' => (int) ($row->between_46_55 ?? 0),
            '55+' => (int) ($row->over_55 ?? 0),
        ];
    }


protected function buildTvetAgeGroupsByGender($query)
{
    $row = (clone $query)
        ->selectRaw(
            "SUM(CASE WHEN age < 18 AND LOWER(sex) IN ('male','m','1') THEN 1 ELSE 0 END) AS lt18_male,
            SUM(CASE WHEN age < 18 AND LOWER(sex) IN ('female','f','2') THEN 1 ELSE 0 END) AS lt18_female,

            SUM(CASE WHEN age BETWEEN 18 AND 25 AND LOWER(sex) IN ('male','m','1') THEN 1 ELSE 0 END) AS a18_25_male,
            SUM(CASE WHEN age BETWEEN 18 AND 25 AND LOWER(sex) IN ('female','f','2') THEN 1 ELSE 0 END) AS a18_25_female,

            SUM(CASE WHEN age BETWEEN 26 AND 35 AND LOWER(sex) IN ('male','m','1') THEN 1 ELSE 0 END) AS a26_35_male,
            SUM(CASE WHEN age BETWEEN 26 AND 35 AND LOWER(sex) IN ('female','f','2') THEN 1 ELSE 0 END) AS a26_35_female,

            SUM(CASE WHEN age BETWEEN 36 AND 45 AND LOWER(sex) IN ('male','m','1') THEN 1 ELSE 0 END) AS a36_45_male,
            SUM(CASE WHEN age BETWEEN 36 AND 45 AND LOWER(sex) IN ('female','f','2') THEN 1 ELSE 0 END) AS a36_45_female,

            SUM(CASE WHEN age BETWEEN 46 AND 55 AND LOWER(sex) IN ('male','m','1') THEN 1 ELSE 0 END) AS a46_55_male,
            SUM(CASE WHEN age BETWEEN 46 AND 55 AND LOWER(sex) IN ('female','f','2') THEN 1 ELSE 0 END) AS a46_55_female,

            SUM(CASE WHEN age >= 56 AND LOWER(sex) IN ('male','m','1') THEN 1 ELSE 0 END) AS over_55_male,
            SUM(CASE WHEN age >= 56 AND LOWER(sex) IN ('female','f','2') THEN 1 ELSE 0 END) AS over_55_female"
        )
        ->first();

    return [
        '<18' => ['male' => (int) ($row->lt18_male ?? 0), 'female' => (int) ($row->lt18_female ?? 0)],
        '18-25' => ['male' => (int) ($row->a18_25_male ?? 0), 'female' => (int) ($row->a18_25_female ?? 0)],
        '26-35' => ['male' => (int) ($row->a26_35_male ?? 0), 'female' => (int) ($row->a26_35_female ?? 0)],
        '36-45' => ['male' => (int) ($row->a36_45_male ?? 0), 'female' => (int) ($row->a36_45_female ?? 0)],
        '46-55' => ['male' => (int) ($row->a46_55_male ?? 0), 'female' => (int) ($row->a46_55_female ?? 0)],
        '55+' => ['male' => (int) ($row->over_55_male ?? 0), 'female' => (int) ($row->over_55_female ?? 0)],
    ];
}



    protected function buildIggGenderBreakdown($query)
    {
        $cnicMembersSubquery = DB::table('psc_members')
            ->selectRaw(
                $this->cleanCnicExpression('member_cnic') . ' as cleaned_cnic,
                MAX(age) as age,
                MAX(LOWER(TRIM(CAST(gender AS TEXT)))) as gender_norm'
            )
            ->whereNotNull('member_cnic')
            ->where('member_cnic', '!=', '')
            ->groupByRaw($this->cleanCnicExpression('member_cnic'));

        $pscHeadByCnicSubquery = DB::table('pscs as p')
            ->join('psc_members as pm_head', function ($join) {
                $join->on('pm_head.psc_id', '=', 'p.id')
                    ->where('pm_head.head_flag', 1);
            })
            ->selectRaw(
                $this->cleanCnicExpression('p.cnic_no') . ' as cleaned_cnic,
                MAX(pm_head.age) as age,
                MAX(LOWER(TRIM(CAST(pm_head.gender AS TEXT)))) as gender_norm'
            )
            ->whereNotNull('p.cnic_no')
            ->where('p.cnic_no', '!=', '')
            ->groupByRaw($this->cleanCnicExpression('p.cnic_no'));

        $row = (clone $query)
            ->leftJoin('psc_members as pm_roster', 'igg.roster_id', '=', 'pm_roster.id')
            ->leftJoinSub($cnicMembersSubquery, 'pm_cnic', function ($join) {
                $join->on(DB::raw($this->cleanCnicExpression('igg.cnic')), '=', 'pm_cnic.cleaned_cnic');
            })
            ->leftJoinSub($pscHeadByCnicSubquery, 'psc_head_cnic', function ($join) {
                $join->on(DB::raw($this->cleanCnicExpression('igg.cnic')), '=', 'psc_head_cnic.cleaned_cnic');
            })
            ->selectRaw(
                "SUM(CASE WHEN COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('male', 'm', '1') THEN 1 ELSE 0 END) AS male,
                SUM(CASE WHEN COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('female', 'f', '2') THEN 1 ELSE 0 END) AS female"
            )
            ->first();

        return [
            'male' => (int) ($row->male ?? 0),
            'female' => (int) ($row->female ?? 0),
        ];
    }


protected function buildIggAgeGroupsByGender($query)
{
    $cnicMembersSubquery = DB::table('psc_members')
        ->selectRaw(
            $this->cleanCnicExpression('member_cnic') . ' as cleaned_cnic,
            MAX(age) as age,
            MAX(LOWER(TRIM(CAST(gender AS TEXT)))) as gender_norm'
        )
        ->whereNotNull('member_cnic')
        ->where('member_cnic', '!=', '')
        ->groupByRaw($this->cleanCnicExpression('member_cnic'));

    $pscHeadByCnicSubquery = DB::table('pscs as p')
        ->join('psc_members as pm_head', function ($join) {
            $join->on('pm_head.psc_id', '=', 'p.id')
                ->where('pm_head.head_flag', 1);
        })
        ->selectRaw(
            $this->cleanCnicExpression('p.cnic_no') . ' as cleaned_cnic,
            MAX(pm_head.age) as age,
            MAX(LOWER(TRIM(CAST(pm_head.gender AS TEXT)))) as gender_norm'
        )
        ->whereNotNull('p.cnic_no')
        ->where('p.cnic_no', '!=', '')
        ->groupByRaw($this->cleanCnicExpression('p.cnic_no'));

    $row = (clone $query)
        ->leftJoin('psc_members as pm_roster', 'igg.roster_id', '=', 'pm_roster.id')
        ->leftJoinSub($cnicMembersSubquery, 'pm_cnic', function ($join) {
            $join->on(DB::raw($this->cleanCnicExpression('igg.cnic')), '=', 'pm_cnic.cleaned_cnic');
        })
        ->leftJoinSub($pscHeadByCnicSubquery, 'psc_head_cnic', function ($join) {
            $join->on(DB::raw($this->cleanCnicExpression('igg.cnic')), '=', 'psc_head_cnic.cleaned_cnic');
        })
        ->selectRaw(
            "SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) < 18 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('male', 'm', '1') THEN 1 ELSE 0 END) AS lt18_male,
            SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) < 18 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('female', 'f', '2') THEN 1 ELSE 0 END) AS lt18_female,

            SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 18 AND 25 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('male', 'm', '1') THEN 1 ELSE 0 END) AS a18_25_male,
            SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 18 AND 25 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('female', 'f', '2') THEN 1 ELSE 0 END) AS a18_25_female,

            SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 26 AND 35 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('male', 'm', '1') THEN 1 ELSE 0 END) AS a26_35_male,
            SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 26 AND 35 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('female', 'f', '2') THEN 1 ELSE 0 END) AS a26_35_female,

            SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 36 AND 45 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('male', 'm', '1') THEN 1 ELSE 0 END) AS a36_45_male,
            SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 36 AND 45 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('female', 'f', '2') THEN 1 ELSE 0 END) AS a36_45_female,

            SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 46 AND 55 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('male', 'm', '1') THEN 1 ELSE 0 END) AS a46_55_male,
            SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) BETWEEN 46 AND 55 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('female', 'f', '2') THEN 1 ELSE 0 END) AS a46_55_female,

            SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) >= 56 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('male', 'm', '1') THEN 1 ELSE 0 END) AS over_55_male,
            SUM(CASE WHEN COALESCE(pm_roster.age, pm_cnic.age, psc_head_cnic.age) >= 56 AND COALESCE(LOWER(TRIM(CAST(pm_roster.gender AS TEXT))), pm_cnic.gender_norm, psc_head_cnic.gender_norm) IN ('female', 'f', '2') THEN 1 ELSE 0 END) AS over_55_female"
        )
        ->first();

    return [
        '<18' => ['male' => (int) ($row->lt18_male ?? 0), 'female' => (int) ($row->lt18_female ?? 0)],
        '18-25' => ['male' => (int) ($row->a18_25_male ?? 0), 'female' => (int) ($row->a18_25_female ?? 0)],
        '26-35' => ['male' => (int) ($row->a26_35_male ?? 0), 'female' => (int) ($row->a26_35_female ?? 0)],
        '36-45' => ['male' => (int) ($row->a36_45_male ?? 0), 'female' => (int) ($row->a36_45_female ?? 0)],
        '46-55' => ['male' => (int) ($row->a46_55_male ?? 0), 'female' => (int) ($row->a46_55_female ?? 0)],
        '55+' => ['male' => (int) ($row->over_55_male ?? 0), 'female' => (int) ($row->over_55_female ?? 0)],
    ];
}


    protected function buildIggTradeBreakdown($query, int $limit = 10)
    {
        return (clone $query)
            ->whereNotNull('preferred_trade_enterprise')
            ->where('preferred_trade_enterprise', '!=', '')
            ->select('preferred_trade_enterprise', DB::raw('count(*) as total'))
            ->groupBy('preferred_trade_enterprise')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                return [
                    'name' => $row->preferred_trade_enterprise,
                    'total' => (int) $row->total,
                ];
            })->values()->all();
    }

    protected function titleCaseLabel($value)
    {
        $label = trim((string) $value);
        if ($label === '') {
            return 'Unknown';
        }

        return ucwords(str_replace(['_', '-'], ' ', $label));
    }

    protected function buildIggMapPoints($query)
    {
        $records = (clone $query)
            ->select('id', 'district_id', 'beneficiary_name', 'contact_no', 'cnic', 'roster_id', 'hh_id', 'preferred_trade_enterprise')
            ->limit(500)
            ->get();

        if ($records->isEmpty()) {
            return [];
        }

        $hhIds = $records->pluck('hh_id')->filter()->unique()->values();
        $rosterIds = $records->pluck('roster_id')->filter()->unique()->values();
        $cleanedCnics = $records->pluck('cnic')
            ->map(fn($value) => $this->normalizeCnicValue($value))
            ->filter()
            ->unique()
            ->values();

        $pscById = Psc::query()
            ->whereIn('id', $hhIds)
            ->select('id', 'district_id', 'latitude', 'longitude', 'geo_location', 'beneficiary_name', 'cnic_no')
            ->get()
            ->keyBy('id');

        $rosterMembers = PscMember::query()
            ->whereIn('id', $rosterIds)
            ->select('id', 'psc_id', 'member_name', 'member_cnic')
            ->get()
            ->keyBy('id');

        $pscFromRoster = Psc::query()
            ->whereIn('id', $rosterMembers->pluck('psc_id')->filter()->unique()->values())
            ->select('id', 'district_id', 'latitude', 'longitude', 'geo_location', 'beneficiary_name', 'cnic_no')
            ->get()
            ->keyBy('id');

        $pscByCleanCnicRows = DB::table('pscs')
            ->selectRaw('id, district_id, latitude, longitude, geo_location, beneficiary_name, cnic_no, ' . $this->cleanCnicExpression('cnic_no') . ' as cleaned_cnic')
            ->whereNotNull('cnic_no')
            ->where('cnic_no', '!=', '')
            ->whereIn(DB::raw($this->cleanCnicExpression('cnic_no')), $cleanedCnics)
            ->orderByDesc('submitted_at')
            ->get();

        $pscByCleanCnic = [];
        foreach ($pscByCleanCnicRows as $row) {
            if (!isset($pscByCleanCnic[$row->cleaned_cnic])) {
                $pscByCleanCnic[$row->cleaned_cnic] = $row;
            }
        }

        $pscByMemberCnicRows = DB::table('psc_members as pm')
            ->join('pscs as p', 'pm.psc_id', '=', 'p.id')
            ->selectRaw('p.id, p.district_id, p.latitude, p.longitude, p.geo_location, p.beneficiary_name, p.cnic_no, pm.member_name, pm.member_cnic, ' . $this->cleanCnicExpression('pm.member_cnic') . ' as cleaned_member_cnic')
            ->whereNotNull('pm.member_cnic')
            ->where('pm.member_cnic', '!=', '')
            ->whereIn(DB::raw($this->cleanCnicExpression('pm.member_cnic')), $cleanedCnics)
            ->orderByDesc('p.submitted_at')
            ->get();

        $pscByMemberCnic = [];
        foreach ($pscByMemberCnicRows as $row) {
            if (!isset($pscByMemberCnic[$row->cleaned_member_cnic])) {
                $pscByMemberCnic[$row->cleaned_member_cnic] = $row;
            }
        }

        $matchedPscIds = collect($pscById)->pluck('id')
            ->merge($pscFromRoster->pluck('id'))
            ->merge(collect($pscByCleanCnic)->pluck('id'))
            ->merge(collect($pscByMemberCnic)->pluck('id'))
            ->filter()
            ->unique()
            ->values();

        $headsByPsc = PscMember::query()
            ->whereIn('psc_id', $matchedPscIds)
            ->where('head_flag', 1)
            ->select('psc_id', 'member_name', 'member_cnic')
            ->orderBy('id')
            ->get()
            ->groupBy('psc_id')
            ->map(fn($items) => $items->first());

        $matchedDistrictIds = collect($pscById)->pluck('district_id')
            ->merge($pscFromRoster->pluck('district_id'))
            ->merge(collect($pscByCleanCnic)->pluck('district_id'))
            ->merge(collect($pscByMemberCnic)->pluck('district_id'))
            ->filter()
            ->unique()
            ->values();

        $districtNames = Location::whereIn('id', $records->pluck('district_id')->merge($matchedDistrictIds)->filter()->unique()->values())
            ->pluck('name', 'id')
            ->toArray();

        $points = [];

        foreach ($records as $record) {
            $matched = null;
            $source = null;

            if (!empty($record->hh_id) && isset($pscById[$record->hh_id])) {
                $matched = $pscById[$record->hh_id];
                $source = 'hh_id';
            }

            if ($matched === null && !empty($record->roster_id) && isset($rosterMembers[$record->roster_id])) {
                $member = $rosterMembers[$record->roster_id];
                if (!empty($member->psc_id) && isset($pscFromRoster[$member->psc_id])) {
                    $matched = $pscFromRoster[$member->psc_id];
                    $source = 'roster_id';
                }
            }

            $cleanedCnic = $this->normalizeCnicValue($record->cnic);

            if ($matched === null && $cleanedCnic && isset($pscByCleanCnic[$cleanedCnic])) {
                $matched = $pscByCleanCnic[$cleanedCnic];
                $source = 'psc_cnic';
            }

            if ($matched === null && $cleanedCnic && isset($pscByMemberCnic[$cleanedCnic])) {
                $matched = $pscByMemberCnic[$cleanedCnic];
                $source = 'member_cnic';
            }

            if ($matched === null) {
                continue;
            }

            $lat = $this->toFloatCoordinate($matched->latitude ?? null);
            $lng = $this->toFloatCoordinate($matched->longitude ?? null);

            if ($lat !== null && $lng !== null) {
                [$lat, $lng] = $this->resolveCoordinateOrder($lat, $lng);
            }

            if (($lat === null || $lng === null) && !empty($matched->geo_location)) {
                [$parsedLat, $parsedLng] = $this->extractCoordinatesFromGeoLocation($matched->geo_location);
                $lat = $lat ?? $parsedLat;
                $lng = $lng ?? $parsedLng;
            }

            if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180) {
                continue;
            }

            $matchedPscId = $matched->id ?? null;
            $head = $matchedPscId ? ($headsByPsc[$matchedPscId] ?? null) : null;
            $districtId = $matched->district_id ?? $record->district_id;

            $points[] = [
                'id' => $record->id,
                'lat' => $lat,
                'lng' => $lng,
                'district_id' => $districtId,
                'district_name' => $districtNames[$districtId] ?? 'Unknown',
                'beneficiary_name' => $record->beneficiary_name,
                'cnic' => $record->cnic,
                'contact_no' => $record->contact_no,
                'head_name' => $head?->member_name,
                'head_cnic' => $head?->member_cnic,
                'trade' => $record->preferred_trade_enterprise,
                'match_source' => $source,
            ];
        }

        return array_values($points);
    }

    protected function normalizeCnicValue($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim((string) $value));
        if ($normalized === '') {
            return null;
        }

        return str_replace(['-', ' ', '�', '.', '_'], '', $normalized);
    }

    protected function buildDailyTrend($query, string $dateField, array $trendDates)
    {
        $records = (clone $query)
            ->select(DB::raw("DATE($dateField) as date"), DB::raw('count(*) as total'))
            ->whereNotNull($dateField)
            ->whereDate($dateField, '>=', Carbon::now()->subDays(6)->format('Y-m-d'))
            ->groupBy(DB::raw("DATE($dateField)"))
            ->pluck('total', 'date')
            ->toArray();

        return array_map(function ($row) use ($records) {
            return $records[$row['date']] ?? 0;
        }, $trendDates);
    }

    protected function buildWealthBreakdown($pwrQuery, $pscQuery)
    {
        $rankings = ['Ultra_Poor', 'Vulnerale_Poor', 'Transitory_Poor', 'Non_Poor'];

        $pwrCounts = (clone $pwrQuery)
            ->whereIn('wealth_ranking', $rankings)
            ->select('wealth_ranking', DB::raw('count(*) as total'))
            ->groupBy('wealth_ranking')
            ->pluck('total', 'wealth_ranking')
            ->toArray();

        $pscCounts = (clone $pscQuery)
            ->whereIn('wealth_ranking', $rankings)
            ->select('wealth_ranking', DB::raw('count(*) as total'))
            ->groupBy('wealth_ranking')
            ->pluck('total', 'wealth_ranking')
            ->toArray();

        $combined = [];
        foreach ($rankings as $ranking) {
            $combined[$ranking] = ($pwrCounts[$ranking] ?? 0) + ($pscCounts[$ranking] ?? 0);
        }

        return $combined;
    }

    protected function buildTopDistricts($pwrQuery, $pscQuery, $lipQuery, $tvetQuery)
    {
        $districtTotals = [];
        foreach (['pwr' => $pwrQuery, 'psc' => $pscQuery, 'lip' => $lipQuery, 'tvet' => $tvetQuery] as $module => $query) {
            $rows = (clone $query)
                ->whereNotNull('district_id')
                ->select('district_id', DB::raw('count(*) as total'))
                ->groupBy('district_id')
                ->get();

            foreach ($rows as $row) {
                $districtTotals[$row->district_id] = ($districtTotals[$row->district_id] ?? 0) + $row->total;
            }
        }

        if (empty($districtTotals)) {
            return [];
        }

        $locationNames = Location::whereIn('id', array_keys($districtTotals))
            ->pluck('name', 'id')
            ->toArray();

        arsort($districtTotals);

        return array_slice(array_map(function ($total, $districtId) use ($locationNames) {
            return [
                'name' => $locationNames[$districtId] ?? 'Unknown',
                'total' => $total,
            ];
        }, $districtTotals, array_keys($districtTotals)), 0, 10);
    }

    protected function moduleStatusCounts($query, array $statuses, string $field)
    {
        $counts = [];
        foreach ($statuses as $status) {
            $counts[$status] = (clone $query)->where($field, $status)->count();
        }
        return $counts;
    }

    protected function applyLocationFilters($query, array $districtIds, array $tehsilIds, array $ucIds, array $villageIds)
    {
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
    }

    protected function applyStatusFilters($pwrQuery, $pscQuery, $lipQuery, $tvetQuery, array $statuses)
    {
        if (empty($statuses)) {
            return;
        }

        $pwrQuery->whereIn('status', $statuses);
        $pscQuery->whereIn('status', $statuses);
        $lipQuery->whereIn('status', $statuses);
        $tvetQuery->whereIn('status', $statuses);
    }

    protected function applyWealthFilters($pwrQuery, $pscQuery, array $wealthRankings)
    {
        if (empty($wealthRankings)) {
            return;
        }

        $pwrQuery->whereIn('wealth_ranking', $wealthRankings);
        $pscQuery->whereIn('wealth_ranking', $wealthRankings);
    }

    protected function countMatchingCnic($query, string $leftTable, string $leftColumn, string $rightTable, string $rightColumn)
    {
        return (clone $query)
            ->whereExists(function ($subQuery) use ($leftTable, $leftColumn, $rightTable, $rightColumn) {
                $subQuery->select(DB::raw('1'))
                    ->from($rightTable)
                    ->whereRaw($this->cleanCnicExpression("$leftTable.$leftColumn") . ' = ' . $this->cleanCnicExpression("$rightTable.$rightColumn"));
            })->count();
    }

    protected function cleanCnicExpression(string $column)
    {
        

return "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE($column, '-', ''), ' ', ''), CHR(160), ''), '.', ''), '_', ''))";

   }

    protected function buildPscMapPoints($query)
    {
        $records = (clone $query)
            ->where(function ($subQuery) {
                $subQuery->where(function ($coordQuery) {
                    $coordQuery->whereNotNull('latitude')->whereNotNull('longitude');
                })->orWhere(function ($geoQuery) {
                    $geoQuery->whereNotNull('geo_location')->where('geo_location', '!=', '');
                });
            })
            ->with(['members' => function ($memberQuery) {
                $memberQuery->select('psc_id', 'member_name', 'member_cnic', 'head_flag')
                    ->where('head_flag', 1)
                    ->orderBy('id');
            }])
            ->select('id', 'latitude', 'longitude', 'geo_location', 'beneficiary_name', 'cnic_no', 'contact_no', 'district_id')
            ->limit(500)
            ->get();

        $districtNames = Location::whereIn('id', $records->pluck('district_id')->filter()->unique()->values())
            ->pluck('name', 'id')
            ->toArray();

        return $records->map(function ($record) {
            $lat = $this->toFloatCoordinate($record->latitude);
            $lng = $this->toFloatCoordinate($record->longitude);

            if ($lat !== null && $lng !== null) {
                [$lat, $lng] = $this->resolveCoordinateOrder($lat, $lng);
            }

            if (($lat === null || $lng === null) && !empty($record->geo_location)) {
                [$parsedLat, $parsedLng] = $this->extractCoordinatesFromGeoLocation($record->geo_location);
                $lat = $lat ?? $parsedLat;
                $lng = $lng ?? $parsedLng;
            }

            if ($lat === null || $lng === null) {
                return null;
            }

            // Some records store coordinates swapped; fix before sending to frontend.
            if (abs($lat) > 90 && abs($lng) <= 90) {
                [$lat, $lng] = [$lng, $lat];
            }

            if (abs($lat) > 90 || abs($lng) > 180) {
                return null;
            }

            $head = $record->members->first();

            return [
                'id' => $record->id,
                'lat' => $lat,
                'lng' => $lng,
                'district_id' => $record->district_id,
                'district_name' => $districtNames[$record->district_id] ?? 'Unknown',
                'beneficiary_name' => $record->beneficiary_name,
                'cnic' => $record->cnic_no,
                'contact_no' => $record->contact_no,
                'head_name' => $head?->member_name,
                'head_cnic' => $head?->member_cnic,
            ];
        })->filter()->values()->all();
    }

    protected function toFloatCoordinate($value): ?float
    {
        if ($value === null) {
            return null;
        }

        $normalized = str_replace(',', '.', trim((string) $value));
        if ($normalized === '' || !is_numeric($normalized)) {
            return null;
        }

        return (float) $normalized;
    }

    protected function extractCoordinatesFromGeoLocation(?string $geoLocation): array
    {
        if ($geoLocation === null || trim($geoLocation) === '') {
            return [null, null];
        }

        preg_match_all('/-?\d+(?:\.\d+)?/', $geoLocation, $matches);
        $parts = $matches[0] ?? [];
        if (!is_array($parts) || count($parts) < 2) {
            return [null, null];
        }

        $first = $this->toFloatCoordinate($parts[0]);
        $second = $this->toFloatCoordinate($parts[1]);

        if ($first === null || $second === null) {
            return [null, null];
        }

        return $this->resolveCoordinateOrder($first, $second);
    }

    protected function resolveCoordinateOrder(float $first, float $second): array
    {
        $asIsInBalochistan = $this->isInBalochistanBounds($first, $second);
        $swappedInBalochistan = $this->isInBalochistanBounds($second, $first);

        if ($asIsInBalochistan && !$swappedInBalochistan) {
            return [$first, $second];
        }

        if ($swappedInBalochistan && !$asIsInBalochistan) {
            return [$second, $first];
        }

        // Fallback to generic lat/lng ordering rules.
        if (abs($first) <= 90 && abs($second) <= 180) {
            return [$first, $second];
        }

        if (abs($second) <= 90 && abs($first) <= 180) {
            return [$second, $first];
        }

        return [$first, $second];
    }

    protected function isInBalochistanBounds(float $lat, float $lng): bool
    {
        return $lat >= self::BALOCHISTAN_LAT_MIN &&
            $lat <= self::BALOCHISTAN_LAT_MAX &&
            $lng >= self::BALOCHISTAN_LNG_MIN &&
            $lng <= self::BALOCHISTAN_LNG_MAX;
    }
}
