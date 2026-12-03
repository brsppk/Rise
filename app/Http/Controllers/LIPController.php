<?php

namespace App\Http\Controllers;

use App\Models\LipData;
use App\Models\LipEarning;
use App\Models\LipExpense;
use App\Models\LipMaterial;
use App\Models\LipSkill;
use App\Models\PWRData;
use App\Models\Psc;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
class LIPController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware

{
 

public static function middleware(): array
    {
        return [
            'auth',
            new \Illuminate\Routing\Controllers\Middleware('permission:lip-list|lip-create|lip-edit|lip-delete|lip-approve|lip-reject|lip-submit', only: ['index', 'getLipData', 'show', 'getFilterOptions', 'getTehsilsByDistrict', 'getUcsByTehsil', 'getVillagesByUc', 'getFilterOptionsAjax', 'searchCnic']),
            new \Illuminate\Routing\Controllers\Middleware('permission:lip-create', only: ['create', 'store']),
            new \Illuminate\Routing\Controllers\Middleware('permission:lip-edit', only: ['update']),
            new \Illuminate\Routing\Controllers\Middleware('permission:lip-submit', only: ['submitForApproval']),
            new \Illuminate\Routing\Controllers\Middleware('permission:lip-approve', only: ['approve', 'sendToUnderReview', 'reject']),
        ];
    }
    
    public function index(Request $request)
    {
        if (!$request->has('status')) {
            return redirect()->route('lip-index', ['status' => 'forwarded']);
        }

        $status = $request->get('status', 'all');
        $filterOptions = $this->getFilterOptions();
        
        return view('content.apps.lip.lip-index', compact('status', 'filterOptions'));
    }
    
    public function getLipData(Request $request)
    {
        $query = LipData::with(['district', 'tehsil', 'uc', 'village', 'creator']);
        
        // Role-based filtering
        $user = Auth::user();
        if ($user->hasRole('district_staff') && $user->district_id) {
            $query->where('district_id', $user->district_id);
        }
        
        // Status filter
        if ($request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        
        // Search filters
        if ($request->search) {
            $search = trim($request->search);
            $normalizedSearch = preg_replace('/\D+/', '', $search);

            $query->where(function($q) use ($search, $normalizedSearch) {
                $q->where('lip_number', 'like', "%{$search}%")
                  ->orWhere('full_name', 'like', "%{$search}%");

                if ($normalizedSearch) {
                    $q->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic, '-', ''), ' ', ''), ' ', '') like ?", ["%{$normalizedSearch}%"]);
                } else {
                    $q->orWhere('cnic', 'like', "%{$search}%");
                }
            });
        }
        
        if ($request->district_id) {
            $query->where('district_id', $request->district_id);
        }
        
        if ($request->tehsil_id) {
            $query->where('tehsil_id', $request->tehsil_id);
        }
        
        if ($request->uc_id) {
            $query->where('uc_id', $request->uc_id);
        }
        
        $records = $query->orderBy('created_at', 'desc')->get();
        $data = $records->map(function ($item) {
            return [
                'id' => $item->id,
                'lip_number' => $item->lip_number,
                'full_name' => $item->full_name,
                'cnic' => $item->cnic,
                'district' => $item->district?->name ?? 'N/A',
                'tehsil' => $item->tehsil?->name ?? 'N/A',
                'uc' => $item->uc?->name ?? 'N/A',
                'status' => $item->status,
                'creator_name' => $item->creator?->name ?? 'N/A',
                'business_name' => $item->business_name ?? 'N/A',
            ];
        });
        
        return response()->json(['data' => $data]);
    }
    
    public function create()
    {
        return view('content.apps.lip.lip-create');
    }
    
    public function searchCnic(Request $request)
    {
        $request->validate(['cnic' => 'required|string']);
        
        // Normalize CNIC by removing any non-digit characters.
        $rawCnic = trim($request->cnic);
        $normalizedCnic = preg_replace('/\D+/', '', $rawCnic);
        
        $pwr = PWRData::whereRaw("REPLACE(REPLACE(REPLACE(cnic, '-', ''), ' ', ''), ' ', '') = ?", [$normalizedCnic])
            ->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic, '-', ''), ' ', ''), ' ', '') like ?", ["%{$normalizedCnic}%"])
            ->orWhere('cnic', 'like', "%{$rawCnic}%")
            ->with(['district', 'tehsil', 'uc', 'village'])
            ->first();
        
        $psc = Psc::whereRaw("REPLACE(REPLACE(REPLACE(cnic_no, '-', ''), ' ', ''), ' ', '') = ?", [$normalizedCnic])
            ->orWhereRaw("REPLACE(REPLACE(REPLACE(cnic_no, '-', ''), ' ', ''), ' ', '') like ?", ["%{$normalizedCnic}%"])
            ->orWhere('cnic_no', 'like', "%{$rawCnic}%")
            ->with(['district', 'tehsil', 'uc', 'village', 'members'])
            ->first();
        
        if (! $pwr && ! $psc) {
            return response()->json(['error' => 'CNIC not found in PWR or PSC data'], 404);
        }

        $existingLip = null;
        if ($pwr) {
            $existingLip = LipData::where('pwr_data_id', $pwr->id)
                ->whereIn('status', ['draft', 'forwarded', 'approved'])
                ->first();
        }

        if ($existingLip) {
            return response()->json([
                'error' => 'LIP already exists for this CNIC',
                'lip_id' => $existingLip->id,
                'lip_number' => $existingLip->lip_number,
                'status' => $existingLip->status
            ], 409);
        }

        // Helper to resolve location IDs by name from local database
        $resolveLocationId = function ($name, $type) {
            if (empty($name) || $name === '?') {
                return null;
            }

            $typeLookup = [
                'district' => ['district', 'districts', '1'],
                'tehsil' => ['tehsil', 'tehsils', '2'],
                'uc' => ['uc', 'ucs', '3'],
                'village' => ['village', 'villages', '4'],
            ];

            $typeVariants = $typeLookup[$type] ?? [$type, $type . 's'];

            $location = Location::where('name', $name)
                ->whereIn('type', $typeVariants)
                ->first();

            // If not found and it's a village, create it with the singular type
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

        $sanitizeLocationName = function ($name) {
            if (is_null($name) || $name === '?' || $name === '') {
                return null;
            }
            if (is_numeric($name)) {
                return null;
            }
            return $name;
        };

        // Resolve district_id from PWR or PSC district_name
        $districtId = null;
        $districtName = $sanitizeLocationName($pwr?->district?->name ?? $psc?->district?->name ?? $psc?->district_name ?? null);
        if ($districtName) {
            $districtId = $resolveLocationId($districtName, 'district');
        }
        // Fall back to PWR district_id if resolution by name fails
        if (! $districtId && $pwr?->district_id) {
            $districtId = $pwr->district_id;
        }

        // Resolve tehsil_id
        $tehsilId = null;
        $tehsilName = $sanitizeLocationName($pwr?->tehsil?->name ?? $psc?->tehsil?->name ?? $psc?->tehsil_name ?? null);
        if ($tehsilName) {
            $tehsilId = $resolveLocationId($tehsilName, 'tehsil');
        }
        if (! $tehsilId && $pwr?->tehsil_id) {
            $tehsilId = $pwr->tehsil_id;
        }

        // Resolve uc_id
        $ucId = null;
        $ucName = $sanitizeLocationName($pwr?->uc?->name ?? $psc?->uc?->name ?? $psc?->uc_name ?? null);
        if ($ucName) {
            $ucId = $resolveLocationId($ucName, 'uc');
        }
        if (! $ucId && $pwr?->uc_id) {
            $ucId = $pwr->uc_id;
        }

        // Resolve village_id
        $villageId = null;
        $villageName = $sanitizeLocationName($pwr?->village?->name ?? $psc?->village?->name ?? $psc?->village_name ?? null);
        if ($villageName) {
            $villageId = $resolveLocationId($villageName, 'village');
        }
        if (! $villageId && $pwr?->village_id) {
            $villageId = $pwr->village_id;
        }

        $response = [
            'source' => $pwr ? 'pwr' : 'psc',
            'cnic' => $pwr->cnic ?? $psc->cnic_no ?? $rawCnic,
            'full_name' => $pwr->household_name ?? $psc->beneficiary_name ?? null,
            'contact_no' => $pwr->contact_no ?? $psc->contact_no ?? null,
            'district_id' => $districtId,
            'district_name' => $districtName,
            'tehsil_id' => $tehsilId,
            'tehsil_name' => $tehsilName,
            'uc_id' => $ucId,
            'uc_name' => $ucName,
            'village_id' => $villageId,
            'village_name' => $villageName,
            'family_number' => null,
            'poverty_score' => null,
            'total_members' => null,
            'male_members' => null,
            'female_members' => null,
            'working_age_members' => null,
            'pwr' => null,
            'psc' => null,
        ];

        if ($pwr) {
            $response['pwr'] = [
                'id' => $pwr->id,
                'cnic' => $pwr->cnic,
                'full_name' => $pwr->household_name,
                'contact_no' => $pwr->contact_no,
                'district_id' => $pwr->district_id,
                'district_name' => $pwr->district->name ?? null,
                'tehsil_id' => $pwr->tehsil_id,
                'tehsil_name' => $pwr->tehsil->name ?? null,
                'uc_id' => $pwr->uc_id,
                'uc_name' => $pwr->uc->name ?? null,
                'village_id' => $pwr->village_id,
                'village_name' => $pwr->village->name ?? null,
                'wealth_ranking' => $pwr->wealth_ranking ?? null,
                'justification' => $pwr->justification ?? null,
                'submitted_at' => $pwr->submitted_at?->toDateTimeString() ?? null,
            ];
        }

        if ($psc) {
            $pscScore = $psc->calculateTotalScore();
            $poverty = $psc->getPovertyCategory();
            $maleMembers = $psc->males ?? null;
            $femaleMembers = $psc->females ?? null;
            $workingAgeMembers = null;

            if ($psc->members) {
                $workingAgeMembers = $psc->members
                    ->whereBetween('age', [18, 65])
                    ->count();
            }

            $response['psc'] = [
                'id' => $psc->id,
                'instance_id' => $psc->instance_id,
                'cnic_no' => $psc->cnic_no,
                'beneficiary_name' => $psc->beneficiary_name,
                'contact_no' => $psc->contact_no,
                'district_id' => $psc->district_id,
                'district_name' => $psc->district->name ?? $psc->district_name ?? null,
                'tehsil_id' => $psc->tehsil_id,
                'tehsil_name' => $psc->tehsil->name ?? $psc->tehsil_name ?? null,
                'uc_id' => $psc->uc_id,
                'uc_name' => $psc->uc->name ?? $psc->uc_name ?? null,
                'village_id' => $psc->village_id,
                'village_name' => $psc->village->name ?? $psc->village_name ?? null,
                'submitted_at' => $psc->submitted_at?->toDateTimeString() ?? null,
                'wealth_ranking' => $psc->wealth_ranking ?? null,
                'justification' => $psc->justification ?? null,
                'family_number' => $psc->hhid ?? null,
                'total_members' => $psc->total_members ?? null,
                'male_members' => $maleMembers,
                'female_members' => $femaleMembers,
                'working_age_members' => $workingAgeMembers,
                'head_education' => $psc->head_education ?? null,
                'score' => $pscScore['total_score'] ?? null,
                'score_max' => $pscScore['max_possible_score'] ?? null,
                'poverty_category' => $poverty['category'] ?? null,
            ];

            $response['family_number'] = $psc->hhid ?? null;
            $response['poverty_score'] = $pscScore['total_score'] ?? null;
            $response['total_members'] = $psc->total_members ?? null;
            $response['male_members'] = $maleMembers;
            $response['female_members'] = $femaleMembers;
            $response['working_age_members'] = $workingAgeMembers;
        }

        if ($pwr) {
            $response['pwr_data_id'] = $pwr->id;
        }
        if ($psc) {
            $response['psc_id'] = $psc->id;
            $response['psc_instance_id'] = $psc->instance_id ?? null;
        }

        return response()->json($response);
    }
    
    public function store(Request $request)
    {
        $request->validate([
            'cnic' => 'required|string',
            'full_name' => 'required|string',
            'contact_no' => 'nullable|string',
            'age' => 'nullable|integer|min:1|max:120',
            'gender' => 'nullable|in:male,female',
            'business_name' => 'nullable|string',
            'business_exists' => 'nullable|boolean',
            'business_start_date' => 'nullable|date',
            'current_investment' => 'nullable|numeric',
            'education' => 'nullable|string',
            'who_will_work' => 'nullable|string',
            'previous_experience' => 'nullable|string',
            'muhalla_tanzeem' => 'nullable|string',
            'dehi_tanzeem' => 'nullable|string',
            'family_number' => 'nullable|string',
            'poverty_score' => 'nullable|numeric',
            'total_members' => 'nullable|integer|min:0',
            'male_members' => 'nullable|integer|min:0',
            'female_members' => 'nullable|integer|min:0',
            'working_age_members' => 'nullable|integer|min:0',
            'beneficiary_name' => 'nullable|string',
            'own_capital' => 'nullable|numeric',
            'expected_income' => 'nullable|numeric',
            'earnings' => 'nullable|array',
            'earnings.*.person_name' => 'nullable|string',
            'earnings.*.source' => 'nullable|string',
            'earnings.*.monthly_amount' => 'nullable|numeric',
            'earnings.*.yearly_amount' => 'nullable|numeric',
            'expenses' => 'nullable|array',
            'expenses.*.description' => 'nullable|string',
            'expenses.*.monthly_avg' => 'nullable|numeric',
            'expenses.*.yearly_avg' => 'nullable|numeric',
            'materials' => 'nullable|array',
            'materials.*.item_no' => 'nullable|numeric',
            'materials.*.name_detail' => 'nullable|string',
            'materials.*.quantity' => 'nullable|numeric',
            'materials.*.unit_price' => 'nullable|numeric',
            'materials.*.total_cost' => 'nullable|numeric',
            'skills' => 'nullable|array',
            'skills.*.name' => 'nullable|string',
            'skills.*.relation' => 'nullable|string',
            'skills.*.skill_name' => 'nullable|string',
        ]);
        
        DB::beginTransaction();
        
        try {
            $lipData = LipData::create([
                'lip_number' => LipData::generateLipNumber(),
                'entry_date' => now(),
                'cnic' => $request->cnic,
                'full_name' => $request->full_name,
                'contact_no' => $request->contact_no,
                'age' => $request->age,
                'gender' => $request->gender,
                'business_name' => $request->business_name,
                'business_exists' => $request->business_exists,
                'business_start_date' => $request->business_start_date,
                'current_investment' => $request->current_investment,
                'education' => $request->education,
                'who_will_work' => $request->who_will_work,
                'previous_experience' => $request->previous_experience,
                'muhalla_tanzeem' => $request->muhalla_tanzeem,
                'dehi_tanzeem' => $request->dehi_tanzeem,
                'family_number' => $request->family_number,
                'poverty_score' => $request->poverty_score,
                'total_members' => $request->total_members,
                'male_members' => $request->male_members,
                'female_members' => $request->female_members,
                'working_age_members' => $request->working_age_members,
                'own_capital' => $request->own_capital,
                'expected_income' => $request->expected_income,
                'beneficiary_name' => $request->beneficiary_name,
                'pwr_data_id' => $request->pwr_data_id,
                'district_id' => $request->district_id,
                'tehsil_id' => $request->tehsil_id,
                'uc_id' => $request->uc_id,
                'village_id' => $request->village_id,
                'created_by' => Auth::id(),
                'status' => 'forwarded'
            ]);
            
            // Save earnings
            if ($request->earnings) {
                foreach ($request->earnings as $earning) {
                    $lipData->earnings()->create([
                        'person_name' => $earning['person_name'],
                        'source' => $earning['source'],
                        'monthly_amount' => $earning['monthly_amount'],
                        'yearly_amount' => $earning['monthly_amount'] * 12
                    ]);
                }
            }
            
            // Save expenses
            if ($request->expenses) {
                foreach ($request->expenses as $expense) {
                    $lipData->expenses()->create([
                        'description' => $expense['description'],
                        'monthly_avg' => $expense['monthly_avg'],
                        'yearly_avg' => $expense['yearly_avg']
                    ]);
                }
            }
            
            // Save materials
            if ($request->materials) {
                foreach ($request->materials as $material) {
                    $itemNo = 0;
                    if (isset($material['item_no']) && is_numeric($material['item_no'])) {
                        $itemNo = (int) $material['item_no'];
                    }
                    $nameDetail = isset($material['name_detail']) ? (string) $material['name_detail'] : null;
                    $quantity = isset($material['quantity']) && is_numeric($material['quantity']) ? (int) $material['quantity'] : null;
                    $unitPrice = isset($material['unit_price']) && is_numeric($material['unit_price']) ? (float) $material['unit_price'] : null;
                    $totalCost = null;
                    if ($quantity !== null && $unitPrice !== null) {
                        $totalCost = $quantity * $unitPrice;
                    } elseif (isset($material['total_cost']) && is_numeric($material['total_cost'])) {
                        $totalCost = (float) $material['total_cost'];
                    }

                    $lipData->materials()->create([
                        'item_no' => $itemNo,
                        'name_detail' => $nameDetail,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_cost' => $totalCost
                    ]);
                }
            }
            
            // Save skills
            if ($request->skills) {
                foreach ($request->skills as $skill) {
                    $lipData->skills()->create([
                        'name' => $skill['name'],
                        'relation' => $skill['relation'],
                        'skill_name' => $skill['skill_name']
                    ]);
                }
            }
            
            // Calculate totals
            $this->calculateTotals($lipData);

            // Log initial status
            $lipData->statuses()->create([
                'status' => 'forwarded',
                'comments' => 'LIP created and forwarded to Head Office',
                'user_id' => Auth::id()
            ]);
            
            DB::commit();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'LIP created successfully and forwarded for admin review',
                    'lip_id' => $lipData->id
                ]);
            }

            return redirect()->route('lip-index')
                ->with('success', 'LIP created successfully and forwarded for admin review');
        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['error' => $e->getMessage()], 500);
            }

            return back()->withInput()->with('error', 'LIP creation failed: ' . $e->getMessage());
        }
    }
    
    public function show($id)
    {
        $lip = LipData::with([
            'earnings', 'expenses', 'materials', 'skills',
            'district', 'tehsil', 'uc', 'village',
            'creator', 'approver'
        ])->findOrFail($id);
        
        return view('content.apps.lip.lip-show', compact('lip'));
    }
    
    public function update(Request $request, $id)
    {
        $lip = LipData::findOrFail($id);
        
        Log::info('LIP update handler called', ['id' => $id, 'user_id' => Auth::id(), 'payload_keys' => array_keys($request->all())]);

        if (!$lip->canBeEditedBy(Auth::user())) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $request->validate([
            'age' => 'nullable|integer|min:1|max:120',
            'gender' => 'nullable|in:male,female',
            'business_exists' => 'nullable|boolean',
            'business_name' => 'nullable|string|max:255',
            'business_start_date' => 'nullable|date',
            'current_investment' => 'nullable|numeric',
            'earnings' => 'nullable|array',
            'earnings.*.person_name' => 'nullable|string',
            'earnings.*.source' => 'nullable|string',
            'earnings.*.monthly_amount' => 'nullable|numeric',
            'expenses' => 'nullable|array',
            'expenses.*.description' => 'nullable|string',
            'expenses.*.monthly_avg' => 'nullable|numeric',
            'expenses.*.yearly_avg' => 'nullable|numeric',
            'materials' => 'nullable|array',
            'materials.*.item_no' => 'nullable|string',
            'materials.*.name_detail' => 'nullable|string',
            'materials.*.quantity' => 'nullable|numeric',
            'materials.*.unit_price' => 'nullable|numeric',
            'skills' => 'nullable|array',
            'skills.*.name' => 'nullable|string',
            'skills.*.relation' => 'nullable|string',
            'skills.*.skill_name' => 'nullable|string',
        ]);
        
        DB::beginTransaction();
        
        try {
            $lip->update([
                'age' => $request->input('age'),
                'gender' => $request->input('gender'),
                'business_exists' => $request->boolean('business_exists'),
                'business_name' => $request->input('business_name'),
                'business_start_date' => $request->input('business_start_date'),
                'current_investment' => $request->input('current_investment'),
            ]);

            // Only update child records for earnings, expenses, materials and skills.
            // PWR/PSC source data is read-only in the edit modal.
            
            $lip->earnings()->delete();
            $lip->expenses()->delete();
            $lip->materials()->delete();
            $lip->skills()->delete();
            
            $earnings = collect($request->input('earnings', []))
                ->map(fn($earning) => [
                    'person_name' => trim($earning['person_name'] ?? ''),
                    'source' => trim($earning['source'] ?? ''),
                    'monthly_amount' => $earning['monthly_amount'] ?? null,
                ])
                ->reject(fn($earning) => blank($earning['person_name']) && blank($earning['source']) && blank($earning['monthly_amount']))
                ->all();

            foreach ($earnings as $earning) {
                $lip->earnings()->create([
                    'person_name' => $earning['person_name'],
                    'source' => $earning['source'],
                    'monthly_amount' => $earning['monthly_amount'] ?? 0,
                    'yearly_amount' => ($earning['monthly_amount'] ?? 0) * 12,
                ]);
            }
            
            $expenses = collect($request->input('expenses', []))
                ->map(fn($expense) => [
                    'description' => trim($expense['description'] ?? ''),
                    'monthly_avg' => $expense['monthly_avg'] ?? null,
                    'yearly_avg' => $expense['yearly_avg'] ?? null,
                ])
                ->reject(fn($expense) => blank($expense['description']) && blank($expense['monthly_avg']) && blank($expense['yearly_avg']))
                ->all();

            foreach ($expenses as $expense) {
                $lip->expenses()->create([
                    'description' => $expense['description'],
                    'monthly_avg' => $expense['monthly_avg'] ?? 0,
                    'yearly_avg' => $expense['yearly_avg'] ?? 0,
                ]);
            }
            
            $materials = collect($request->input('materials', []))
                ->map(fn($material) => [
                    'item_no' => trim($material['item_no'] ?? ''),
                    'name_detail' => trim($material['name_detail'] ?? ''),
                    'quantity' => $material['quantity'] ?? null,
                    'unit_price' => $material['unit_price'] ?? null,
                ])
                ->reject(fn($material) => blank($material['item_no']) && blank($material['name_detail']) && blank($material['quantity']) && blank($material['unit_price']))
                ->all();

            foreach ($materials as $material) {
                $quantity = $material['quantity'] ?? 0;
                $unitPrice = $material['unit_price'] ?? 0;
                $lip->materials()->create([
                    'item_no' => $material['item_no'],
                    'name_detail' => $material['name_detail'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_cost' => $quantity * $unitPrice,
                ]);
            }
            
            $skills = collect($request->input('skills', []))
                ->map(fn($skill) => [
                    'name' => trim($skill['name'] ?? ''),
                    'relation' => trim($skill['relation'] ?? ''),
                    'skill_name' => trim($skill['skill_name'] ?? ''),
                ])
                ->reject(fn($skill) => blank($skill['name']) && blank($skill['relation']) && blank($skill['skill_name']))
                ->all();

            foreach ($skills as $skill) {
                $lip->skills()->create([
                    'name' => $skill['name'],
                    'relation' => $skill['relation'],
                    'skill_name' => $skill['skill_name'],
                ]);
            }
            
            $this->calculateTotals($lip);
            
            DB::commit();

            if ($request->wantsJson() || $request->ajax()) {
                Log::info('LIP update completed', ['id' => $lip->id, 'status' => 'json']);
                return response()->json(['success' => true, 'message' => 'LIP updated successfully']);
            }

            Log::info('LIP update completed', ['id' => $lip->id, 'status' => 'redirect']);
            return redirect()->route('lip.show', $lip->id)->with('success', 'LIP updated successfully');
            
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['error' => $e->getMessage()], 500);
            }
            return redirect()->back()->withInput()->with('error', 'LIP update failed: ' . $e->getMessage());
        }
    }
    public function submitForApproval(Request $request, $id)
    {
        $lip = LipData::findOrFail($id);
        
        if ($lip->created_by !== Auth::id() && !Auth::user()->hasRole('admin')) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            return redirect()->back()->with('error', 'Unauthorized');
        }
        
        // Allow submission from draft (not used) or under_review (after corrections)
        if (!in_array($lip->status, ['draft', 'under_review'])) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'LIP can only be submitted from Under Review status'], 400);
            }
            return redirect()->back()->with('error', 'LIP can only be submitted from Draft or Under Review status');
        }
        
        $previousStatus = $lip->status;
        $lip->update(['status' => 'forwarded']);

        // Log the status change
        $message = $previousStatus === 'under_review' 
            ? 'Corrections submitted and forwarded to Head Office'
            : 'LIP submitted and forwarded to Head Office';
            
        $lip->statuses()->create([
            'status' => 'forwarded',
            'comments' => $message,
            'user_id' => Auth::id()
        ]);
        
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'LIP submitted for approval']);
        }

        return redirect()->back()->with('success', 'LIP submitted for approval');
    }
    
    public function approve(Request $request, $id)
    {
        $lip = LipData::findOrFail($id);
        
        if (!$lip->canBeApprovedBy(Auth::user())) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            return redirect()->back()->with('error', 'Unauthorized');
        }
        
        $lip->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now()
        ]);

        // Log the status change
        $lip->statuses()->create([
            'status' => 'approved',
            'comments' => 'LIP approved by ' . Auth::user()->name,
            'user_id' => Auth::id()
        ]);
        
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'LIP approved successfully']);
        }

        return redirect()->back()->with('success', 'LIP approved successfully');
    }

    public function sendToUnderReview(Request $request, $id)
    {
        $request->validate(['comments' => 'required|string']);
        
        $lip = LipData::findOrFail($id);
        
        if (!$lip->canBeApprovedBy(Auth::user())) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            return redirect()->back()->with('error', 'Unauthorized');
        }
        
        if (!in_array($lip->status, ['forwarded', 'under_review'])) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'LIP cannot be sent for modifications'], 400);
            }
            return redirect()->back()->with('error', 'LIP cannot be sent for modifications');
        }
        
        $lip->update([
            'status' => 'under_review',
            'rejection_reason' => $request->comments
        ]);

        // Log the status change
        $lip->statuses()->create([
            'status' => 'under_review',
            'comments' => $request->comments,
            'user_id' => Auth::id()
        ]);
        
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'LIP sent for modifications']);
        }

        return redirect()->back()->with('success', 'LIP sent for modifications');
    }
    
    public function reject(Request $request, $id)
    {
        $request->validate(['reason' => 'required|string']);
        
        $lip = LipData::findOrFail($id);
        
        if (!$lip->canBeApprovedBy(Auth::user())) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
            return redirect()->back()->with('error', 'Unauthorized');
        }
        
        $lip->update([
            'status' => 'rejected',
            'rejection_reason' => $request->reason
        ]);

        // Log the status change
        $lip->statuses()->create([
            'status' => 'rejected',
            'comments' => $request->reason,
            'user_id' => Auth::id()
        ]);
        
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'LIP rejected']);
        }

        return redirect()->back()->with('success', 'LIP rejected');
    }
    
    private function calculateTotals(LipData $lip)
    {
        $totalIncome = $lip->earnings->sum('monthly_amount');
        $totalExpenses = $lip->expenses->sum('monthly_avg');
        
        $lip->update([
            'current_income_total' => $totalIncome,
            'total_expenses' => $totalExpenses,
            'total_income' => $totalIncome + ($lip->expected_income ?? 0)
        ]);
    }
    
    public function getFilterOptions()
    {
        $user = Auth::user();
        
        if ($user->hasRole('district_staff') && $user->district_id) {
            $districts = Location::where('type', 1)
                ->where('id', $user->district_id)
                ->get();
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
                ['value' => 'rejected', 'label' => 'Rejected']
            ]
        ]);
    }
    
    public function getTehsilsByDistrict($districtId)
    {
        $options = Location::where('type', 2)
            ->where('parent_id', $districtId)
            ->get();

        return response()->json($options);
    }

    public function getUcsByTehsil($tehsilId)
    {
        $options = Location::where('type', 3)
            ->where('parent_id', $tehsilId)
            ->get();

        return response()->json($options);
    }

    public function getVillagesByUc($ucId)
    {
        $options = Location::where('type', 4)
            ->where('parent_id', $ucId)
            ->get();

        return response()->json($options);
    }
    
    public function getFilterOptionsAjax(Request $request)
    {
        $options = [];
        
        if ($request->type === 'tehsil' && $request->district_id) {
            $options = Location::where('type', 2)
                ->where('parent_id', $request->district_id)
                ->get();
        } elseif ($request->type === 'uc' && $request->tehsil_id) {
            $options = Location::where('type', 3)
                ->where('parent_id', $request->tehsil_id)
                ->get();
        } elseif ($request->type === 'village' && $request->uc_id) {
            $options = Location::where('type', 4)
                ->where('parent_id', $request->uc_id)
                ->get();
        }
        
        return response()->json($options);
    }
}