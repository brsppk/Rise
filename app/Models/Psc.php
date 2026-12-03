<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use OwenIt\Auditing\Contracts\Auditable;

class Psc extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasUuids;
     use \OwenIt\Auditing\Auditable;

    protected $table = 'pscs';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'project_id', 'hhid', 'form_id', 'submission_id', 'project_name', 'submitted_at', 'instance_id',
        'district_id', 'tehsil_id', 'uc_id', 'village_id',
        'district_name', 'tehsil_name', 'uc_name', 'village_name',
        'geo_location', 'latitude', 'longitude',
        'cnic_no', 'cnic_front', 'cnic_back', 'consent_form','beneficiary_name', 'contact_no',
        'justification', 'wealth_ranking', 'total_members', 'males', 'females',
        'disables', 'ills', 'dependents', 'school_going_children', 'school_not_going_children',
        'head_education', 'head_nic', 'status',
        'occupancy_status', 'wall_material', 'other_wall_material',
        'roof_material', 'other_roof_material', 'rooms', 'cooking_fuel', 'other_cooking_fuel',
        'toilet_type', 'water_source', 'other_water_source',
        'electricity_connection', 'electricity_bill_paid', 'gas_connection', 'ptcl_connection',
        'livestock_raw', 'buffalo_count', 'cow_count', 'goat_count', 'horse_count', 'camel_count',
        'own_agriculture_land', 'land_area', 'land_unit', 'operate_land', 'operated_land_area',
        'operated_land_unit', 'assets_raw',
        'has_refrigerator', 'has_ac', 'has_washing_machine', 'has_car', 'has_microwave',
        'has_cooking_stove', 'has_fan', 'has_freezer', 'has_generator', 'has_geyser',
        'has_heater', 'has_internet', 'has_mobile_phone', 'has_motorcycle', 'has_computer',
        'has_sewing_machine', 'has_tractor', 'has_tv', 'has_vcr_dvd', 'has_cart', 'has_air_cooler',
        'loan_source', 'other_loan_source', 'govt_assistance', 'migration', 'infant_death',
        'dispute_resolution', 'other_dispute_resolution', 'respondent', 'final_result'
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'deleted_at' => 'datetime',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'electricity_connection' => 'boolean',
        'gas_connection' => 'boolean',
        'ptcl_connection' => 'boolean',
        'own_agriculture_land' => 'boolean',
        'operate_land' => 'boolean',
        'has_refrigerator' => 'boolean',
        'has_ac' => 'boolean',
        'has_washing_machine' => 'boolean',
        'has_car' => 'boolean',
        'has_microwave' => 'boolean',
        'has_cooking_stove' => 'boolean',
        'has_fan' => 'boolean',
        'has_freezer' => 'boolean',
        'has_generator' => 'boolean',
        'has_geyser' => 'boolean',
        'has_heater' => 'boolean',
        'has_internet' => 'boolean',
        'has_mobile_phone' => 'boolean',
        'has_motorcycle' => 'boolean',
        'has_computer' => 'boolean',
        'has_sewing_machine' => 'boolean',
        'has_tractor' => 'boolean',
        'has_tv' => 'boolean',
        'has_vcr_dvd' => 'boolean',
        'has_cart' => 'boolean',
        'has_air_cooler' => 'boolean',
    ];

    // Relationships
    public function members()
    {
        return $this->hasMany(PscMember::class, 'psc_id');
    }

      // Relationships
    public function cnicMember()
    {
        return $this->hasOne(PscMember::class, 'member_cnic', 'cnic_no');
    }

    public function getCnicExpiryAttribute()
    {
        $member = $this->cnicMember;
        return $member ? $member->cnic_expiry : 'N/A';
    }

    public function getAgeAttribute()
    {
        $member = $this->cnicMember;
        return $member ? $member->age : 'N/A';
    }

    public function age()
    {
        return $this->hasOne(PscMember::class, 'member_cnic');
    }


    public function district()
    {
        return $this->belongsTo(Location::class, 'district_id');
    }

    public function tehsil()
    {
        return $this->belongsTo(Location::class, 'tehsil_id');
    }

    public function uc()
    {
        return $this->belongsTo(Location::class, 'uc_id');
    }

    public function village()
    {
        return $this->belongsTo(Location::class, 'village_id');
    }

    public function statuses()
    {
        return $this->hasMany(PscStatus::class, 'psc_id');
    }
	
     public function pwrData()
    {
        return $this->hasOne(PWRData::class, 'cnic', 'cnic_no');
    }

    /**
     * Resolve map coordinates for this household.
     * Prefers latitude/longitude columns; falls back to parsing geo_location
     * (Kobo/ODK format: "lat lon altitude accuracy").
     *
     * @return array{lat: float, lng: float}|null
     */
    public function getMapCoordinates(): ?array
    {
        if ($this->latitude !== null && $this->longitude !== null
            && (float) $this->latitude !== 0.0 && (float) $this->longitude !== 0.0) {
            return [
                'lat' => (float) $this->latitude,
                'lng' => (float) $this->longitude,
            ];
        }

        $raw = trim((string) $this->geo_location);

        if ($raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded) && isset($decoded['coordinates']) && is_array($decoded['coordinates']) && count($decoded['coordinates']) >= 2) {
            [$lng, $lat] = $decoded['coordinates'];
            return $this->validCoordinates((float) $lat, (float) $lng);
        }

        if (preg_match('/POINT\s*\(\s*(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s*\)/i', $raw, $m)) {
            return $this->validCoordinates((float) $m[2], (float) $m[1]);
        }

        $parts = preg_split('/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        if (count($parts) >= 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
            return $this->validCoordinates((float) $parts[0], (float) $parts[1]);
        }

        return null;
    }

    /**
     * Sanity-check a lat/lng pair (guards against 0,0 and out-of-range values).
     */
    protected function validCoordinates(float $lat, float $lng): ?array
    {
        if ($lat === 0.0 && $lng === 0.0) {
            return null;
        }

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }

        return ['lat' => $lat, 'lng' => $lng];
    }






        // ============ PSC SCORING FUNCTIONS ============

    /**
     * Question 1: Get vulnerable members count (under 18 or over 65)
     */
    // public function getVulnerableMembersCount()
    // {
    //     $members = $this->members;
    //     $count = 0;

    //     foreach ($members as $member) {
    //         $age = $member->age;
    //         if ($age < 18 || $age > 65) {
    //             $count++;
    //         }
    //     }

    //     return $count;
    // }

    public function getVulnerableMembersCount()
    {
        $members = $this->members;
        $count = 0;

        foreach ($members as $member) {
            $count++;
        }

        return $count;
    }

    /**
     * Question 1: Calculate score based on vulnerable members
     * 0-2 members: 15 points
     * 3-4 members: 10 points
     * 5-6 members: 5 points
     * 7 or more: 0 points
     */
    public function getVulnerableScore()
    {
        $count = $this->getVulnerableMembersCount();

        if ($count >= 0 && $count <= 2) {
            return 15;
        } elseif ($count >= 3 && $count <= 4) {
            return 10;
        } elseif ($count >= 5 && $count <= 6) {
            return 5;
        } else {
            return 0;
        }
    }

    /**
     * Get vulnerable members list with details
     */
    public function getVulnerableMembers()
    {
        $vulnerable = [];
        foreach ($this->members as $member) {
            $age = $member->age;
            if ($age < 18 || $age > 65) {
                $vulnerable[] = [
                    'name' => $member->member_name,
                    'age' => $age,
                    'gender' => $member->gender,
                    'relationship' => $member->relationship,
                    'type' => $age < 18 ? 'Child (Under 18)' : 'Senior (Over 65)'
                ];
            }
        }
        return $vulnerable;
    }

    /**
     * Question 2: Get head of household (head_flag = 1)
     */
    public function getHeadOfHousehold()
    {
        return $this->members()
            ->where('head_flag', '1')
            ->first();
    }

    /**
     * Question 2: Get head's schooling details
     * schooling format: first digit (1=not attended, 2=attended) + education level
     */
/**
 * Get head's schooling details from psc_member table
 */
public function getHeadSchoolingDetails()
{
    $head = $this->getHeadOfHousehold();

    if (!$head) {
        return [
            'attended' => false,
            'level_code' => null,
            'level_name' => 'Unknown',
            'raw_value' => null
        ];
    }

    // Get schooling value from psc_member table
    $schoolingValue = (string)$head->schooling;

    // Check if there's a separate edu_level column
    $eduLevel = $head->edu_level ?? null;

    // Determine if attended school
    // Method 1: If schooling starts with '2'
    $attended = (substr($schoolingValue, 0, 1) == '2');

    // Method 2: If there's an edu_level column with value > 0
    if (!$attended && $eduLevel && $eduLevel > 0) {
        $attended = true;
    }

    // Get the education level code
    $levelCode = null;

    // Try to get from edu_level column first
    if ($eduLevel && $eduLevel > 0) {
        $levelCode = (int)$eduLevel;
    }
    // If not, extract from schooling string
    elseif ($attended && strlen($schoolingValue) > 1) {
        $levelCode = (int)substr($schoolingValue, 1);
    }

    return [
        'attended' => $attended,
        'level_code' => $levelCode,
        'level_name' => $attended ? $this->getEducationLevelName($levelCode) : 'Never attended school',
        'raw_value' => $schoolingValue,
        'edu_level_column' => $eduLevel
    ];
}

/**
 * Calculate head education score from psc_member table
 */
    public function getHeadEducationScore()
{
    $head = $this->getHeadOfHousehold();

    if (!$head) {
        return 0;
    }

    // If both values are missing, return 0
    if (is_null($head->edu_level) && (is_null($head->schooling) || $head->schooling === '')) {
        return 0;
    }

    // Use edu_level only if it has a valid value
    if (!is_null($head->edu_level) && $head->edu_level !== '') {

        $levelCode = (int) $head->edu_level;

        if ($levelCode >= 1 && $levelCode <= 5) {
            return 1;
        } elseif ($levelCode >= 6 && $levelCode <= 10) {
            return 3;
        } elseif ($levelCode >= 11 && $levelCode <= 19) {
            return 10;
        }

        return 0;
    }

    // Fallback to schooling
    $schoolingValue = trim((string) $head->schooling);

    if ($schoolingValue === '' || $schoolingValue === '1') {
        return 0;
    }

    if (substr($schoolingValue, 0, 1) === '2') {
        $levelCode = (int) substr($schoolingValue, 1);

        if ($levelCode >= 1 && $levelCode <= 5) {
            return 1;
        } elseif ($levelCode >= 6 && $levelCode <= 10) {
            return 3;
        } elseif ($levelCode >= 11 && $levelCode <= 19) {
            return 10;
        }
    }

    return 0;
}
    /**
     * Question 2: Get head's education level name
     */
    public function getHeadEducationLevel()
    {
        $details = $this->getHeadSchoolingDetails();

        if (!$details['attended']) {
            return 'Never attended school';
        }

        return $details['level_name'];
    }

    /**
     * Get education level name from code
     */
    public function getEducationLevelName($code)
    {
        if ($code === null) {
            return 'Never attended school';
        }

        $code = (string)$code;

        $levels = [
            '0' => 'Nursery',
            '1' => 'Grade 1',
            '2' => 'Grade 2',
            '3' => 'Grade 3',
            '4' => 'Grade 4',
            '5' => 'Grade 5',
            '6' => 'Grade 6',
            '7' => 'Grade 7',
            '8' => 'Grade 8',
            '9' => 'Grade 9',
            '10' => 'Grade 10',
            '11' => 'Polytechnic Diploma',
            '12' => 'FA/FSc/ICOM',
            '13' => 'BA/BSc/BCom/BEd',
            '14' => 'Post Graduate (MA/MSc/MBA/MEd)',
            '15' => 'Engineering Degree',
            '16' => 'Medical Degree',
            '17' => 'Agriculture Degree',
            '18' => 'Law Degree',
            '19' => 'MPhil/PhD',
            '20' => 'Never attended School',
        ];

        return $levels[$code] ?? 'Unknown';
    }


    /**
 * Question 3: Get school age children (5-16 years) with attendance status
 */
public function getSchoolAgeChildren()
{
    $members = $this->members;
    $schoolAgeChildren = [];

    foreach ($members as $member) {
        $age = $member->age;

        // Check if child is between 5 and 16 years old
        if ($age >= 5 && $age <= 16) {
            // Determine if attending school
            // schooling = 2 or 3 means attending school, schooling = 1 means not attending
            $schoolingValue = (string)$member->schooling;
            $isAttending = ($schoolingValue == '2' || $schoolingValue == '3');

            // Get education level if available
            $eduLevel = $member->edu_level ?? null;

            $schoolAgeChildren[] = [
                'member' => $member,
                'age' => $age,
                'attending' => $isAttending,
                'schooling_value' => $schoolingValue,
                'edu_level' => $eduLevel,
                'edu_level_name' => $this->getEducationLevelName($eduLevel)
            ];
        }
    }

    return $schoolAgeChildren;
}

/**
 * Question 3: Get school attendance statistics
 */
public function getSchoolAttendanceStats()
{
    $children = $this->getSchoolAgeChildren();
    $total = count($children);
    $attending = count(array_filter($children, function($c) {
        return $c['attending'] === true;
    }));

    return [
        'total_children' => $total,
        'attending_school' => $attending,
        'not_attending_school' => $total - $attending,
        'children_detail' => $children
    ];
}

/**
 * Question 3: Calculate school attendance score
 * - No children in this age group (5-16): 15 points
 * - All children attending school: 15 points
 * - Some children attending school: 5 points
 * - None attending school: 0 points
 */
public function getSchoolAttendanceScore()
{
    $stats = $this->getSchoolAttendanceStats();
    $totalChildren = $stats['total_children'];
    $attendingChildren = $stats['attending_school'];

    // Option 1: No children between 5-16 years old
    if ($totalChildren == 0) {
        return 4;
    }

    // Option 2: All children are attending school
    if ($attendingChildren == $totalChildren) {
        return 4;
    }
    // Option 3: Some children are attending school
    elseif ($attendingChildren > 0 && $attendingChildren < $totalChildren) {
        return 3;
    }
    // Option 4: None of the children are attending school
    else {
        return 0;
    }
}

    /**
     * Helper: Check if a child is attending school
     */
    private function isChildAttendingSchool($member)
    {
        if (isset($member->schooling)) {
            $schoolingValue = (string)$member->schooling;
            // If schooling starts with 2, they are attending school
            if (substr($schoolingValue, 0, 1) == '2') {
                // Check if not marked as school_not_going_child
                if (isset($member->school_not_going_child)) {
                    $notGoing = $member->school_not_going_child;
                    if ($notGoing == '1' || $notGoing == 't' || $notGoing == 'true' || $notGoing === true) {
                        return false;
                    }
                }
                return true;
            }
        }
        return false;
    }

       // ============ QUESTION 4: NUMBER OF ROOMS ============

    public function getRoomsScore()
    {
        $rooms = (int)$this->rooms;

        if ($rooms >= 0 && $rooms <= 2) {
            return 0;
        } elseif ($rooms > 2 && $rooms <= 3) {
            return 2;
        } elseif ($rooms > 3 && $rooms <= 4) {
            return 4;
        } elseif ($rooms > 4) {
            return 12;
        }

        return 0;
    }

    // ============ QUESTION 5: TYPE OF TOILET ============

   /**
 * Question 5: Calculate score based on toilet type
 * Flush connected (1,2,3): 3 points
 * Dry raised latrine or dry pit latrine (4,5): 2 points
 * No toilet (6): 0 points
 */
public function getToiletScore()
{
    $toiletType = (string)$this->toilet_type;

    // Flush connected toilets (options 1,2,3) - Score 3
    // 1 = Flush connected to public sewerage
    // 2 = Flush connected to pit
    // 3 = Flush connected to open drain
    $flushConnected = ['1'];

    // Dry latrines (options 4,5) - Score 2
    // 4 = Open latrine / Dry raised latrine
    // 5 = Pit latrine / Dry pit latrine
    $dryLatrine = ['2','3','4', '5'];

    // No toilet (option 6) - Score 0
    if ($toiletType == '6') {
        return 0;
    }
    // Flush connected toilet
    elseif (in_array($toiletType, $flushConnected)) {
        return 3;
    }
    // Dry latrine
    elseif (in_array($toiletType, $dryLatrine)) {
        return 2;
    }

    return 0;
}

/**
 * Get toilet type name in English
 */
public function getToiletTypeName()
{
    $toiletTypes = [
        '1' => 'Flush connected to public sewerage',
        '2' => 'Flush connected to pit',
        '3' => 'Flush connected to open drain',
        '4' => 'Dry raised latrine',
        '5' => 'Dry pit latrine',
        '6' => 'No toilet in household'
    ];

    return $toiletTypes[(string)$this->toilet_type] ?? 'Unknown';
}

    // ============ QUESTION 6: REFRIGERATOR, FREEZER OR WASHING MACHINE ============

    public function getAppliancesScore()
    {
        if ($this->has_refrigerator || $this->has_freezer || $this->has_washing_machine) {
            return 3;
        }
        return 0;
    }

    // ============ QUESTION 7: AC, AIR COOLER, GEYSER OR HEATER ============

    public function getCoolingHeatingScore()
    {
        if ($this->has_ac || $this->has_air_cooler || $this->has_geyser || $this->has_heater) {
            return 9;
        }
        return 0;
    }

    // ============ QUESTION 8: COOKING STOVE OR MICROWAVE ============

    public function getCookingAppliancesScore()
    {
        if ($this->has_cooking_stove || $this->has_microwave) {
            return 5;
        }
        return 0;
    }

    // ============ QUESTION 9: ENGINE DRIVE VEHICLES ============

    public function getVehiclesScore()
    {
        $hasCarOrTractor = ($this->has_car || $this->has_tractor);
        $hasMotorcycle = $this->has_motorcycle;

        if ($hasCarOrTractor) {
            return 24;
        } elseif (!$hasCarOrTractor && $hasMotorcycle) {
            return 7;
        } else {
            return 0;
        }
    }

    // ============ QUESTION 10: TV ============

    public function getTvScore()
    {
        return $this->has_tv ? 2 : 0;
    }

    // ============ QUESTION 11: LIVESTOCK ============

    public function getLivestockScore()
    {
        $hasBuffalo = ($this->buffalo_count > 0);
        $hasCow = ($this->cow_count > 0);
        $hasGoat = ($this->goat_count > 0);

        $hasCowOrGoat = ($hasCow || $hasGoat);

        if ($hasBuffalo) {
            return 6;
        } elseif (!$hasBuffalo && $hasCowOrGoat) {
            return 2;
        } else {
            return 0;
        }
    }

    // ============ QUESTION 12: AGRICULTURAL LAND ============

    public function getAgriculturalLandScore()
    {
        $landArea = (float)$this->land_area;

        if ($landArea == 0) {
            return 0;
        } elseif ($landArea > 0 && $landArea <= 12) {
            return 4;
        } elseif ($landArea > 12) {
            return 7;
        }

        return 0;
    }

    // ============ TOTAL SCORE CALCULATION ============

    public function calculateTotalScore()
    {
        $scores = [
            'q1_vulnerable_members' => $this->getVulnerableScore(),
            'q2_head_education' => $this->getHeadEducationScore(),
            'q3_school_attendance' => $this->getSchoolAttendanceScore(),
            'q4_rooms' => $this->getRoomsScore(),
            'q5_toilet' => $this->getToiletScore(),
            'q6_appliances' => $this->getAppliancesScore(),
            'q7_cooling_heating' => $this->getCoolingHeatingScore(),
            'q8_cooking' => $this->getCookingAppliancesScore(),
            'q9_vehicles' => $this->getVehiclesScore(),
            'q10_tv' => $this->getTvScore(),
            'q11_livestock' => $this->getLivestockScore(),
            'q12_agricultural_land' => $this->getAgriculturalLandScore()
        ];

        $total = array_sum($scores);

        $maxPossible = 100; // 15+10+4+12+3+3+9+5+24+2+6+7 = 100

        return [
            'scores' => $scores,
            'total_score' => $total,
            'max_possible_score' => $maxPossible,
            'percentage' => round(($total / $maxPossible) * 100, 2)
        ];
    }

    // ============ COMPLETE DETAILED BREAKDOWN ============

    public function getCompleteScoreDetails()
    {
        $scores = $this->calculateTotalScore();

        return [
            'psc_id' => $this->id,
            'beneficiary_name' => $this->beneficiary_name,
            'cnic' => $this->cnic_no,

            'question_1_vulnerable_members' => [
                'score' => $this->getVulnerableScore(),
                'max_score' => 15,
                'details' => $this->getVulnerableMembersCount() . ' vulnerable members',
                'vulnerable_list' => $this->getVulnerableMembers()
            ],

            'question_2_head_education' => [
                'score' => $this->getHeadEducationScore(),
                'max_score' => 10,
                'details' => $this->getHeadEducationLevel()
            ],

            'question_3_school_attendance' => [
                'score' => $this->getSchoolAttendanceScore(),
                'max_score' => 4,
                'details' => $this->getSchoolAttendanceStats()
            ],

            'question_4_rooms' => [
                'score' => $this->getRoomsScore(),
                'max_score' => 12,
                'details' => $this->rooms . ' rooms'
            ],

            'question_5_toilet' => [
                'score' => $this->getToiletScore(),
                'max_score' => 3,
                'details' => $this->getToiletTypeName()
            ],

            'question_6_appliances' => [
                'score' => $this->getAppliancesScore(),
                'max_score' => 3,
                'details' => [
                    'refrigerator' => $this->has_refrigerator,
                    'freezer' => $this->has_freezer,
                    'washing_machine' => $this->has_washing_machine
                ]
            ],

            'question_7_cooling_heating' => [
                'score' => $this->getCoolingHeatingScore(),
                'max_score' => 9,
                'details' => [
                    'ac' => $this->has_ac,
                    'air_cooler' => $this->has_air_cooler,
                    'geyser' => $this->has_geyser,
                    'heater' => $this->has_heater
                ]
            ],

            'question_8_cooking' => [
                'score' => $this->getCookingAppliancesScore(),
                'max_score' => 5,
                'details' => [
                    'cooking_stove' => $this->has_cooking_stove,
                    'microwave' => $this->has_microwave
                ]
            ],

            'question_9_vehicles' => [
                'score' => $this->getVehiclesScore(),
                'max_score' => 24,
                'details' => [
                    'car' => $this->has_car,
                    'tractor' => $this->has_tractor,
                    'motorcycle' => $this->has_motorcycle
                ]
            ],

            'question_10_tv' => [
                'score' => $this->getTvScore(),
                'max_score' => 2,
                'details' => $this->has_tv ? 'Has TV' : 'No TV'
            ],

            'question_11_livestock' => [
                'score' => $this->getLivestockScore(),
                'max_score' => 6,
                'details' => [
                    'buffalo_count' => $this->buffalo_count,
                    'cow_count' => $this->cow_count,
                    'goat_count' => $this->goat_count
                ]
            ],

            'question_12_agricultural_land' => [
                'score' => $this->getAgriculturalLandScore(),
                'max_score' => 7,
                'details' => $this->land_area . ' acres'
            ],

            'total' => [
                'score' => $scores['total_score'],
                'max_score' => $scores['max_possible_score'],
                'percentage' => $scores['percentage']
            ]
        ];
    }




      /**
       * Get poverty category based on total score
       * 0-11: Ultra Poor
       * 12-18: Vulnerable Poor
       * 19-23: Transitory Poor
       * 24-39: Poor
       * 40 and above: Non Poor
       */
      public function getPovertyCategory()
      {
          $score = $this->calculateTotalScore();
          $totalScore = $score['total_score'];

          if ($totalScore >= 0 && $totalScore <= 23) {
              return [
                  'category' => 'Ultra Poor',
                  'category_urdu' => '??????? ????',
                  'color' => 'danger',
                  'icon' => 'ri-alert-line',
                  'range' => '0-11',
                  'score' => $totalScore
              ];
          } elseif ($totalScore >= 12 && $totalScore <= 18) {
              return [
                  'category' => 'Vulnerable Poor',
                  'category_urdu' => '????? ????',
                  'color' => 'warning',
                  'icon' => 'ri-error-warning-line',
                  'range' => '12-18',
                  'score' => $totalScore
              ];
          } elseif ($totalScore >= 19 && $totalScore <= 23) {
              return [
                  'category' => 'Transitory Poor',
                  'category_urdu' => '????? ????',
                  'color' => 'info',
                  'icon' => 'ri-bar-chart-line',
                  'range' => '19-23',
                  'score' => $totalScore
              ];
          } elseif ($totalScore >= 24 && $totalScore <= 100) {
              return [
                   'category' => 'Non Poor',
                  'category_urdu' => '??? ????',
                  'color' => 'success',
                  'icon' => 'ri-checkbox-circle-line',
                  'range' => '40+',
                  'score' => $totalScore
              ];
          } else {
              return [
                  'category' => 'Non Poor',
                  'category_urdu' => '??? ????',
                  'color' => 'success',
                  'icon' => 'ri-checkbox-circle-line',
                  'range' => '40+',
                  'score' => $totalScore
              ];
          }
      }

      /**
       * Get just the category name
       */
      public function getPovertyCategoryName()
      {
          return $this->getPovertyCategory()['category'];
      }

      /**
       * Get just the category color
       */
      public function getPovertyCategoryColor()
      {
          return $this->getPovertyCategory()['color'];
      }

}
