<?php

// app/Http/Controllers/PSCController.php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\NactaPerson;
use App\Models\Psc;
use App\Models\PscMember;
use App\Models\PscStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class PSCController extends Controller
{


public function updateImage(Request $request, $id, $field)
{
    $user = Auth::user();

    if (! $user->hasAnyRole(['admin', 'Admin'])) {
        return response()->json(['success' => false, 'message' => 'Only admin can edit images.'], 403);
    }

    if (! in_array($field, ['cnic_front', 'cnic_back', 'consent_form'], true)) {
        return response()->json(['success' => false, 'message' => 'Invalid image field.'], 422);
    }

    $request->validate([
        'image' => 'required|image|mimes:jpeg,jpg,png|max:10240',
    ]);

    $psc = Psc::findOrFail($id);
    $current = $psc->{$field};

    $subdir = ($current && dirname($current) !== '.') ? dirname($current).'/' : '';
    $base = $current ? pathinfo($current, PATHINFO_FILENAME) : $field.'_'.$psc->id;
    $base = preg_replace('/_edited_\d+$/', '', $base);

    $newName = $subdir.$base.'_edited_'.time().'.jpg';
    $dir = public_path('psc_images/'.$subdir);

    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $request->file('image')->move($dir, basename($newName));

    // Original file is left on disk as a backup; only the DB pointer changes.
    $psc->{$field} = $newName;
    $psc->save();

    Log::info('PSC image edited', [
        'psc_id' => $psc->id, 'field' => $field, 'user_id' => $user->id,
        'old' => $current, 'new' => $newName,
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Image updated successfully.',
        'url' => asset('psc_images/'.$newName),
    ]);
}
    public function index(Request $request)
    {
        $status = $request->get('status', 'forwarded');

        return view('content.apps.app-psc', compact('status'));
    }




public function getPSCData(Request $request)
{

set_time_limit(0);
    ini_set('memory_limit', '1024M');
    $user = Auth::user();
    $status = $request->get('status', 'forwarded');

    if (! in_array($status, ['forwarded', 'under_review', 'approved'])) {
        return response()->json(['error' => 'Invalid status'], 400);
    }

    $duplicateCnic = Psc::where('status', $status)
        ->whereNotNull('cnic_no')
        ->select('cnic_no')
        ->groupBy('cnic_no')
        ->havingRaw('COUNT(*) > 1')
        ->pluck('cnic_no')
        ->toArray();

    $query = Psc::with(['district', 'tehsil', 'uc', 'village', 'members', 'statuses.user', 'cnicMember'])
        ->where('status', $status);

    if (($user->hasRole('district_staff') || $user->hasRole('dpc')) && $user->district_id) {
        $query->where('district_id', $user->district_id);
    }

    $records = $query->get();

    // Get all CNICs that have IGG records (for highlighting)
    $iggCnics = \App\Models\IGG::pluck('cnic')->toArray();

    // CNICs currently on the NACTA list (exit_date IS NULL), keyed by digits-only CNIC
    
    $canSeeNacta = $user->hasAnyRole(['admin', 'Admin', 'head_office', 'head-office', 'Head Office']);
    $nactaMap = $canSeeNacta ? NactaPerson::activeMap() : [];

    // Family members on the NACTA list: ONE query (digits-only CNIC compare) instead of looping every member in PHP
    $nactaMembersByPsc = [];
    if ($nactaMap) {
        $nactaMembersByPsc = PscMember::whereIn(
            DB::raw("regexp_replace(member_cnic, '[^0-9]', '', 'g')"),
            array_map('strval', array_keys($nactaMap))
        )
            ->get(['psc_id', 'member_name', 'beneficiary_name', 'member_cnic'])
            ->groupBy('psc_id')
            ->map(fn ($g) => $g
                // mb_scrub: ODK names can hold malformed UTF-8, which would make json_encode fail
                ->map(fn ($m) => mb_scrub((string) ($m->member_name ?: ($m->beneficiary_name ?: $m->member_cnic)), 'UTF-8'))
                ->unique()->take(5)->values()->all())
            ->all();
    }

    // Keep only the oldest record per duplicate CNIC; drop the rest from the listing.
    $records = $records
        ->sortBy('submitted_at')
        ->groupBy(function ($item) {
            return $item->cnic_no ?: 'no-cnic-'.$item->id;
        })
        ->map(function ($group) {
            return $group->first();
        })
        ->values()
        ->sortByDesc('submitted_at')
        ->values();

    $data = [];
    foreach ($records as $item) {
        // Calculate category only
        $categoryData = $item->getPovertyCategory();

        // Check if this PSC has an IGG record
        $hasIgg = in_array($item->cnic_no, $iggCnics);

        // All roster CNICs (with dashes and digits-only) so searching a member's CNIC finds the head's row
        $memberCnics = $item->members
            ->pluck('member_cnic')
            ->filter()
            ->flatMap(fn ($c) => [$c, preg_replace('/\D/', '', $c)])
            ->unique()
            ->implode(' ');

        // NACTA check: household head CNIC (pscs.cnic_no) + every family member CNIC (psc_members.member_cnic)
        $nactaHead = NactaPerson::isActive($item->cnic_no, $nactaMap);
        $nactaNames = $nactaMembersByPsc[$item->id] ?? [];
        $isNacta = $nactaHead || count($nactaNames) > 0;

        $data[] = [
            'id' => $item->id,
            'district' => $item->district ? $item->district->name : (is_numeric($item->district_name) ? 'N/A' : ($item->district_name ?? 'N/A')),
            'tehsil' => $item->tehsil ? $item->tehsil->name : (is_numeric($item->tehsil_name) ? 'N/A' : ($item->tehsil_name ?? 'N/A')),
            'uc' => $item->uc ? $item->uc->name : (is_numeric($item->uc_name) ? 'N/A' : ($item->uc_name ?? 'N/A')),
            'village' => $item->village ? $item->village->name : (is_numeric($item->village_name) ? 'N/A' : ($item->village_name ?? 'N/A')),
            'beneficiary_name' => $item->beneficiary_name ?? $item->pwrData->household_name ?? 'N/A',
            'contact_no' => $item->contact_no ?? $item->pwrData->contact_no ?? 'N/A',
            'cnic_no' => $item->cnic_no ?? 'N/A',
            'dob' => optional($item->cnicMember)->dob ? date('d-m-Y', strtotime(optional($item->cnicMember)->dob)) : 'N/A',
            'cnic_expiry' => $item->cnic_expiry ? (strtotime($item->cnic_expiry) ? date('d-m-Y', strtotime($item->cnic_expiry)) : 'N/A') : 'N/A',
            'age' => $item->age,
            'is_duplicate' => in_array($item->cnic_no, $duplicateCnic),
            'wealth_ranking' => $item->wealth_ranking ?? 'N/A',
            'total_members' => $item->members->count(),
            'poverty_category' => $categoryData['category'],
            'poverty_color' => $categoryData['color'],
            'poverty_icon' => $categoryData['icon'],
            'status' => $item->status ?? 'forwarded',
            'has_igg' => $hasIgg,  // NEW: Flag to indicate if IGG exists for this beneficiary
	    'member_cnics' => $memberCnics,            
            'is_nacta' => $isNacta,
            'nacta_match' => $isNacta ? ($nactaHead ? 'head' : 'member') : null,
            'nacta_names' => implode(', ', array_slice(array_unique($nactaNames), 0, 5)),
        ];
    }

    $statsQuery = Psc::where('status', $status);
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
        'stats' => $stats,
    ]);
}

    public function getFilterOptions(Request $request)
    {
        $user = Auth::user();
        $status = $request->get('status', 'forwarded');

        if (($user->hasRole('district_staff') || $user->hasRole('dpc')) && $user->district_id) {
            $districts = Location::where('id', $user->district_id)
                ->orderBy('name')
                ->pluck('name', 'id');
        } else {
            $districts = Location::whereIn('id', Psc::where('status', $status)->pluck('district_id')->unique())
                ->orderBy('name')
                ->pluck('name', 'id');
        }

        return response()->json([
            'districts' => $districts,
        ]);
    }

   public function sync()
{
    set_time_limit(0);
    ini_set('max_execution_time', 0);
    ini_set('memory_limit', '1024M');
    ignore_user_abort(true);

    try {
        // 1. Normalize function: strip 'uuid:' prefix and trim
        $normalizeId = function ($val) {
            if (!$val) return '';
            $str = trim((string) $val);
            return str_replace('uuid:', '', $str);
        };

        // 2. Build fast lookup maps for existing records
        $existingInstanceIds = Psc::pluck('instance_id')
            ->map($normalizeId)
            ->flip()
            ->toArray();

        $existingMemberKeys = PscMember::pluck('member_key')
            ->map($normalizeId)
            ->flip()
            ->toArray();

        // ========== GET LAST HHID (NUMERIC SORT) ==========
        $lastPsc = Psc::whereNotNull('hhid')->orderByRaw('CAST(hhid AS INTEGER) DESC')->first();
        $lastHhid = 0;
        if ($lastPsc && $lastPsc->hhid) {
            $lastHhid = intval($lastPsc->hhid);
        }

        // Get data from ODK PSC Single View
        $odkData = DB::connection('pgsql_odk')->table('rise_psc_single')->get();

        // Helper functions for type conversion
        $toBoolean = function ($value) {
            if (is_null($value) || $value === '?' || $value === '') return false;
            if (is_bool($value)) return $value;
            if (is_numeric($value)) return $value == 1;
            if (is_string($value)) return in_array(strtolower($value), ['1', 'yes', 'true', 'on', 'y', 't']);
            return false;
        };

        $toInteger = function ($value) {
            if (is_null($value) || $value === '?' || $value === '') return null;
            return (int) $value;
        };

        $toString = function ($value) {
            if (is_null($value) || $value === '?') return null;
            return (string) $value;
        };

        $toDecimal = function ($value) {
            if (is_null($value) || $value === '?' || $value === '') return null;
            return (float) $value;
        };

        $getLocationId = function ($name, $type) {
            if (empty($name) || $name === '?') return null;

            $typeLookup = [
                'district' => ['district', 'districts', '1'],
                'tehsil' => ['tehsil', 'tehsils', '2'],
                'uc' => ['uc', 'ucs', '3'],
                'village' => ['village', 'villages', '4'],
            ];

            $typeVariants = $typeLookup[$type] ?? [$type, $type . 's'];
            $location = DB::connection('pgsql')->table('locations')
                ->where('name', $name)
                ->whereIn('type', $typeVariants)
                ->first();

            if (!$location && $type === 'village') {
                $newId = (int) (Location::max('id') ?? 0) + 1;
                $location = Location::create([
                    'id' => $newId,
                    'name' => $name,
                    'type' => 'village',
                    'parent_id' => null,
                ]);
            }

            return $location ? $location->id : null;
        };

        $newRecords = 0;
        $skippedRecords = 0;
        $newMembers = 0;
        $skippedMembers = 0;

        foreach ($odkData as $data) {
            $currentInstanceId = $normalizeId($data->instance_id);

            // Skip if PSC record already exists
            if (isset($existingInstanceIds[$currentInstanceId])) {
                $skippedRecords++;
                continue;
            }

            // Normalize location inputs
            $rawDistrict = $toString($data->district);
            $rawTehsil = $toString($data->tehsil);
            $rawUc = $toString($data->uc);
            $rawVillage = $toString($data->village);

            if (is_numeric($rawDistrict)) {
                $remoteName = DB::connection('pgsql_odk')->table('locations')->where('id', $rawDistrict)->value('name');
                $districtName = $remoteName ?: null;
            } else { $districtName = $rawDistrict; }

            if (is_numeric($rawTehsil)) {
                $remoteName = DB::connection('pgsql_odk')->table('locations')->where('id', $rawTehsil)->value('name');
                $tehsilName = $remoteName ?: null;
            } else { $tehsilName = $rawTehsil; }

            if (is_numeric($rawUc)) {
                $remoteName = DB::connection('pgsql_odk')->table('locations')->where('id', $rawUc)->value('name');
                $ucName = $remoteName ?: null;
            } else { $ucName = $rawUc; }

            if (is_numeric($rawVillage)) {
                $remoteName = DB::connection('pgsql_odk')->table('locations')->where('id', $rawVillage)->value('name');
                $villageName = $remoteName ?: null;
            } else { $villageName = $rawVillage; }

            $districtId = $getLocationId($districtName, 'district');
            $tehsilId = $getLocationId($tehsilName, 'tehsil');
            $ucId = $getLocationId($ucName, 'uc');
            $villageId = $getLocationId($villageName, 'village');

            // ========== GENERATE NEW HHID & CREATE (WITH RETRY) ==========
            $pscCreated = false;
            while (!$pscCreated) {
                $lastHhid++;
                $hhid = str_pad($lastHhid, 6, '0', STR_PAD_LEFT);

                try {
                    $psc = Psc::create([
                        'hhid' => $hhid,
                        'instance_id' => $currentInstanceId,
                        'project_id' => $toString($data->project_id),
                        'project_name' => $toString($data->project_name),
                        'form_id' => $toString($data->form_id),
                        'submission_id' => $toString($data->submission_id),
                        'submitted_at' => $data->submitted_at ?? now(),

                        'district_id' => $toString($data->district),
                        'tehsil_id' => $toString($data->tehsil),
                        'uc_id' => $toString($data->uc),
                        'village_id' => $toString($data->village),
                        'district_name' => $districtName,
                        'tehsil_name' => $tehsilName,
                        'uc_name' => $ucName,
                        'village_name' => $villageName,

                        'geo_location' => $toString($data->geo_location),
                        'cnic_no' => $toString($data->cnic_no),
                        'cnic_front' => $toString($data->cnic_front),
                        'cnic_back' => $toString($data->cnic_back),
                        'consent_form' => $toString($data->consent_form),
                        'beneficiary_name' => $toString($data->beneficiary_name),
                        'contact_no' => $toString($data->contact_no),
                        'justification' => $toString($data->justification),
                        'wealth_ranking' => $toString($data->wealth_ranking),

                        'total_members' => $toInteger($data->total_members) ?? 0,
                        'males' => $toInteger($data->males) ?? 0,
                        'females' => $toInteger($data->females) ?? 0,
                        'disables' => $toInteger($data->disables) ?? 0,
                        'ills' => $toInteger($data->ills) ?? 0,
                        'dependents' => $toInteger($data->dependents) ?? 0,
                        'school_going_children' => $toInteger($data->school_going_children) ?? 0,
                        'school_not_going_children' => $toInteger($data->school_not_going_children) ?? 0,

                        'head_education' => $toString($data->head_education),
                        'head_nic' => $toString($data->head_nic),

                        'occupancy_status' => $toString($data->occupancy_status),
                        'wall_material' => $toString($data->wall_material),
                        'other_wall_material' => $toString($data->other_wall_material),
                        'roof_material' => $toString($data->roof_material),
                        'other_roof_material' => $toString($data->other_roof_material),
                        'rooms' => $toInteger($data->rooms),
                        'cooking_fuel' => $toString($data->cooking_fuel),
                        'other_cooking_fuel' => $toString($data->other_cooking_fuel),
                        'toilet_type' => $toString($data->toilet_type),
                        'water_source' => $toString($data->water_source),
                        'other_water_source' => $toString($data->other_water_source),

                        'electricity_connection' => $toBoolean($data->electricity_connection),
                        'electricity_bill_paid' => $toBoolean($data->electricity_bill_paid),
                        'gas_connection' => $toBoolean($data->gas_connection),
                        'ptcl_connection' => $toBoolean($data->ptcl_connection),

                        'livestock_raw' => $toString($data->livestock_raw),
                        'buffalo_count' => $toInteger($data->buffalo_count) ?? 0,
                        'cow_count' => $toInteger($data->cow_count) ?? 0,
                        'goat_count' => $toInteger($data->goat_count) ?? 0,
                        'horse_count' => $toInteger($data->horse_count) ?? 0,
                        'camel_count' => $toInteger($data->camel_count) ?? 0,

                        'own_agriculture_land' => $toBoolean($data->own_agriculture_land),
                        'land_area' => $toDecimal($data->land_area),
                        'land_unit' => $toString($data->land_unit),
                        'operate_land' => $toBoolean($data->operate_land),
                        'operated_land_area' => $toDecimal($data->operated_land_area),
                        'operated_land_unit' => $toString($data->operated_land_unit),

                        'assets_raw' => $toString($data->assets_raw),
                        'has_refrigerator' => $toBoolean($data->has_refrigerator),
                        'has_ac' => $toBoolean($data->has_ac),
                        'has_washing_machine' => $toBoolean($data->has_washing_machine),
                        'has_car' => $toBoolean($data->has_car),
                        'has_microwave' => $toBoolean($data->has_microwave),
                        'has_cooking_stove' => $toBoolean($data->has_cooking_stove),
                        'has_fan' => $toBoolean($data->has_fan),
                        'has_freezer' => $toBoolean($data->has_freezer),
                        'has_generator' => $toBoolean($data->has_generator),
                        'has_geyser' => $toBoolean($data->has_geyser),
                        'has_heater' => $toBoolean($data->has_heater),
                        'has_internet' => $toBoolean($data->has_internet),
                        'has_mobile_phone' => $toBoolean($data->has_mobile_phone),
                        'has_motorcycle' => $toBoolean($data->has_motorcycle),
                        'has_computer' => $toBoolean($data->has_computer),
                        'has_sewing_machine' => $toBoolean($data->has_sewing_machine),
                        'has_tractor' => $toBoolean($data->has_tractor),
                        'has_tv' => $toBoolean($data->has_tv),
                        'has_vcr_dvd' => $toBoolean($data->has_vcr_dvd),
                        'has_cart' => $toBoolean($data->has_cart),
                        'has_air_cooler' => $toBoolean($data->has_air_cooler),

                        'loan_source' => $toString($data->loan_source),
                        'other_loan_source' => $toString($data->other_loan_source),
                        'govt_assistance' => $toString($data->govt_assistance),
                        'migration' => $toString($data->migration),
                        'infant_death' => $toString($data->infant_death),
                        'dispute_resolution' => $toString($data->dispute_resolution),
                        'other_dispute_resolution' => $toString($data->other_dispute_resolution),

                        'respondent' => $toString($data->respondent),
                        'final_result' => $toString($data->final_result),
                        'status' => 'forwarded',
                    ]);
                    
                    $pscCreated = true;

                } catch (\Illuminate\Database\QueryException $e) {
                    // If duplicate HHID, try the next number automatically
                    if ($e->getCode() === '23505' || (isset($e->errorInfo[0]) && $e->errorInfo[0] === '23505')) {
                        if (str_contains($e->getMessage(), 'hhid')) {
                            continue; 
                        }
                    }
                    throw $e; 
                }
            }

            $existingInstanceIds[$currentInstanceId] = true;

            // ========== FETCH & IMPORT MEMBERS ==========
            $membersData = DB::connection('pgsql_odk')->table('rise_psc_members')
                ->where('submission_id', $data->submission_id)
                ->orderBy('member_no', 'asc')
                ->get();

            foreach ($membersData as $member) {
                $memberKey = $normalizeId($member->member_key);

                if (isset($existingMemberKeys[$memberKey])) {
                    $skippedMembers++;
                    continue;
                }

                PscMember::create([
                    'psc_id' => $psc->id,
                    'submission_id' => $member->submission_id,
                    'instance_id' => $member->instance_id,
                    'beneficiary_name' => $member->beneficiary_name,
                    'member_no' => $member->member_no,
                    'member_key' => $memberKey,
                    'member_id' => $member->member_id,
                    'member_type' => $member->member_type,
                    'head_flag' => $member->head_flag,
                    'member_name' => $member->member_name,
                    'member_cnic' => $member->member_cnic,
                    'cnic_expiry' => $member->cnic_expiry,
                    'relationship' => $member->relationship,
                    'gender' => $member->gender,
                    'age' => $member->age,
                    'dob' => $member->dob,
                    'disability' => $member->disability,
                    'disease' => $member->disease,
                    'schooling' => $member->schooling,
                    'edu_level' => $member->edu_level ?? null,
                    'male_flag' => $member->male_flag ?? false,
                    'female_flag' => $member->female_flag ?? false,
                    'dependent_flag' => $member->dependent_flag ?? false,
                    'school_not_going_child' => $member->school_not_going_child ?? false,
                ]);

                $existingMemberKeys[$memberKey] = true;
                $newMembers++;
            }

            $newRecords++;
        }

        $message = "Sync completed: {$newRecords} new PSC records imported, {$skippedRecords} skipped. {$newMembers} new members imported, {$skippedMembers} skipped.";

        return response()->json([
            'success' => true,
            'message' => $message,
            'new_psc_records' => $newRecords,
            'skipped_psc_records' => $skippedRecords,
            'new_members' => $newMembers,
            'skipped_members' => $skippedMembers,
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Sync failed: '.$e->getMessage(),
        ], 500);
    }
}

    
public function show($id)
{
    $pscData = Psc::with(['district','tehsil','uc','village','members','statuses.user','cnicMember'])
        ->where('id', $id)
        ->firstOrFail();

    $normalizeEducationCode = function ($value) {
        if ($value === null || $value === '') {
            return null;
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (! ctype_digit($raw)) {
            return null;
        }

        if (strlen($raw) > 1 && $raw[0] === '2') {
            return (int) substr($raw, 1);
        }

        return (int) $raw;
    };

    $educationCodes = PscMember::whereNotNull('edu_level')
        ->where('edu_level', '!=', '')
        ->pluck('edu_level')
        ->merge(
            PscMember::whereNotNull('schooling')
                ->where('schooling', '!=', '')
                ->pluck('schooling')
        )
        ->map($normalizeEducationCode)
        ->filter(fn ($value) => $value !== null)
        ->unique()
        ->sort()
        ->values();

    $educationLevels = $educationCodes
        ->mapWithKeys(fn ($code) => [(string) $code => $pscData->getEducationLevelName($code)])
        ->toArray();

    $isDuplicate = Psc::where('cnic_no', $pscData->cnic_no)
        ->where('status', $pscData->status)
        ->where('id', '!=', $id)
        ->count() > 0;

 // Resolve map coordinates for this household's own geo_location
    $pscCoords = $pscData->getMapCoordinates();

    return view('content.apps.psc-profile', compact('pscData', 'isDuplicate', 'educationLevels', 'pscCoords'));
}





public function update(Request $request, $id)
{
    $pscData = Psc::findOrFail($id);

    if (! in_array($pscData->status, ['forwarded', 'under_review'])) {
        return response()->json([
            'success' => false,
            'message' => 'Only forwarded or under review records can be updated',
        ], 422);
    }

    $validated = $request->validate([
        'beneficiary_name' => 'required|string|max:255',
        'contact_no' => 'required|string|max:20',
        'cnic_no' => [
            'required',
            'string',
            Rule::unique('pscs', 'cnic_no')->ignore($id),
        ],
        'wealth_ranking' => 'nullable|string',
        'justification' => 'nullable|string',
        'dob' => 'nullable|date',
        'cnic_expiry' => 'nullable|date',
    ]);

    // Find the real head member by identity (psc_id + head_flag), not by CNIC �
    // CNIC can change in this very request, so matching on it is unreliable.
    $headMember = PscMember::where('psc_id', $pscData->id)
        ->whereIn('head_flag', ['yes', '1'])
        ->whereNull('deleted_at')
        ->first();

    $pscData->update([
        'beneficiary_name' => $validated['beneficiary_name'],
        'contact_no' => $validated['contact_no'],
        'cnic_no' => $validated['cnic_no'],
        'wealth_ranking' => $validated['wealth_ranking'] ?? null,
        'justification' => $validated['justification'] ?? null,
    ]);

    if ($headMember) {
        $headMember->update([
            'member_cnic' => $validated['cnic_no'],
            'dob' => $validated['dob'] ?? null,
            'cnic_expiry' => $validated['cnic_expiry'] ?? null,
        ]);
    } elseif ($validated['dob'] || $validated['cnic_expiry']) {
        // Only reached if a PSC record genuinely has no head member yet �
        // shouldn't happen given our check above, but kept as a safety net.
        PscMember::create([
            'psc_id' => $pscData->id,
            'member_cnic' => $validated['cnic_no'],
            'dob' => $validated['dob'] ?? null,
            'cnic_expiry' => $validated['cnic_expiry'] ?? null,
            'head_flag' => 'yes',
        ]);
    }

    return response()->json([
        'success' => true,
        'message' => 'Data updated successfully',
        'updated_data' => $validated,
    ]);
}




   
    public function addFamilyMember(Request $request, $id)
    {
        $pscData = Psc::findOrFail($id);
        $user = Auth::user();

        if (! $user->hasAnyRole(['psc_family_editor', 'admin', 'Admin', 'head_office', 'Head Office'])) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to add family members.',
            ], 403);
        }

        if ($pscData->status !== 'forwarded') {
            return response()->json([
                'success' => false,
                'message' => 'Family members can only be added to forwarded PSC records.',
            ], 422);
        }

        $validated = $request->validate([
            'member_name' => 'required|string|max:255',
            'cnic_no' => [
                'required',
                'string',
                'regex:/^[0-9]{5}-[0-9]{7}-[0-9]$/',
                Rule::unique('psc_members', 'member_cnic'),
            ],
            'comment' => 'required|string|max:1000',
            'relationship' => 'nullable|string|max:255',
            'education_level' => 'nullable|integer|min:0|max:19',
            'gender' => 'nullable|string|max:50',
            'age' => 'nullable|integer|min:0|max:120',
            'dob' => 'nullable|date',
            'cnic_expiry' => 'nullable|date',
            'head_flag' => 'nullable|in:yes,no,1,0',
        ]);

        if (Psc::where('cnic_no', $validated['cnic_no'])->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'This CNIC already exists in another PSC record or as a household head.',
            ], 422);
        }

        $nextMemberNo = ((int) PscMember::where('psc_id', $pscData->id)
            ->whereNotNull('member_no')
            ->max('member_no')) + 1;

        PscMember::create([
            'psc_id' => $pscData->id,
            'member_no' => $nextMemberNo,
            'member_name' => $validated['member_name'],
            'member_cnic' => $validated['cnic_no'],
            'relationship' => $validated['relationship'] ?? null,
            'schooling' => isset($validated['education_level']) ? (string) $validated['education_level'] : null,
            'edu_level' => isset($validated['education_level']) ? (string) $validated['education_level'] : null,
            'gender' => $validated['gender'] ?? null,
            'age' => $validated['age'] ?? null,
            'dob' => $validated['dob'] ?? null,
            'cnic_expiry' => $validated['cnic_expiry'] ?? null,
            'head_flag' => in_array($validated['head_flag'], ['yes', '1'], true) ? 'yes' : 'no',
            'comment' => $validated['comment'],
            'created_by' => $user->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Family member added successfully.',
        ]);
    }


public function deleteFamilyMember(Request $request, $id, $memberId)
    {
        $pscData = Psc::findOrFail($id);
        $user = Auth::user();

        if (! $user->hasAnyRole(['admin', 'Admin','head_office', 'Head Office'])) {
            return response()->json([
                'success' => false,
                'message' => 'Only head office staff can delete family members.',
            ], 403);
        }

        $member = PscMember::where('psc_id', $pscData->id)
            ->findOrFail($memberId);

        if (in_array($member->head_flag, ['yes', '1'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'The family head cannot be deleted.',
            ], 422);
        }

        $member->forceDelete();

        return response()->json([
            'success' => true,
            'message' => 'Family member deleted successfully.',
        ]);
    }
 


    public function forward(Request $request, $id)
    {
        $pscData = Psc::findOrFail($id);
        $user = Auth::user();

        $pscData->status = 'forwarded';
        $pscData->save();

        PscStatus::create([
            'psc_id' => $pscData->id,
            'status' => 'forwarded',
            'comments' => $request->comments,
            'user_id' => $user->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Record forwarded successfully',
        ]);
    }


    public function underReview(Request $request, $id)
    {
        $pscData = Psc::findOrFail($id);
        $user = Auth::user();

        $pscData->status = 'under_review';
        $pscData->save();

        PscStatus::create([
            'psc_id' => $pscData->id,
            'status' => 'under_review',
            'comments' => $request->comments,
            'user_id' => $user->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Record sent to under review',
        ]);
    }

    public function approve(Request $request, $id)
    {
        $pscData = Psc::findOrFail($id);
        $user = Auth::user();

        if (! $user->hasAnyRole(['admin', 'Admin', 'head_office', 'Head Office'])) {
            return response()->json([
                'success' => false,
                'message' => 'Only admin can approve records',
            ], 403);
        }

        $pscData->status = 'approved';
        $pscData->save();

        PscStatus::create([
            'psc_id' => $pscData->id,
            'status' => 'approved',
            'comments' => $request->comments,
            'user_id' => $user->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Record approved successfully',
        ]);
    }

    // ============ SCORING TEST FUNCTIONS ============

    /**
     * Test scoring for 1 or 2 PSC records
     * URL: /psc/test-score?limit=2
     */
    public function testScore(Request $request)
    {
        $limit = $request->get('limit', 2);

        $pscs = Psc::with('members')
            ->take($limit)
            ->get();

        $results = [];

        foreach ($pscs as $psc) {
            $results[] = $psc->getScoreDetails();
        }

        return response()->json([
            'success' => true,
            'message' => 'Tested '.count($results).' PSC records',
            'total_tested' => count($results),
            'data' => $results,
        ]);
    }

    /**
     * Test scoring for a single PSC record by ID
     * URL: /psc/test-score/{id}
     */
    public function testSingleScore($id)
    {
        $psc = Psc::with('members')->find($id);

        if (! $psc) {
            return response()->json([
                'success' => false,
                'message' => 'PSC record not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $psc->getScoreDetails(),
        ]);
    }

    /**
     * Calculate and return total score for a PSC
     * URL: /psc/{id}/calculate-score
     */
    public function calculateScore($id)
    {
        $psc = Psc::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $psc->calculateTotalScore(),
        ]);
    }

    /**
     * Recalculate scores for all PSC records
     * URL: /psc/recalculate-all-scores
     */
    public function recalculateAllScores()
    {
        $pscs = Psc::with('members')->get();
        $results = [];

        foreach ($pscs as $psc) {
            $results[] = [
                'psc_id' => $psc->id,
                'beneficiary_name' => $psc->beneficiary_name,
                'score' => $psc->calculateTotalScore(),
            ];
        }

        return response()->json([
            'success' => true,
            'total_calculated' => count($results),
            'data' => $results,
        ]);
    }
}