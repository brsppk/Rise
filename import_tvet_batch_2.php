<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\TvetData;
use App\Models\TvetStatus;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

$adminId = '019dbf91-540a-720f-9cab-62b60015e10e'; // Rise Admin user UUID
$filePath = '/var/www/html/rise/RISE-TEVT-070926.xls';

if (!file_exists($filePath)) {
    echo "File not found: {$filePath}" . PHP_EOL;
    exit(1);
}

$spreadsheet = IOFactory::load($filePath);
$sheet = $spreadsheet->getActiveSheet();
$data = $sheet->toArray(null, true, true, false);

// First row = headers
$headers = array_map('trim', $data[0]);
unset($data[0]);

function col($row, $headers, $name) {
    $idx = array_search($name, $headers);
    if ($idx === false) return null;
    $val = $row[$idx] ?? null;
    return is_string($val) ? trim($val) : $val;
}

function yesNoToBool($val) {
    if ($val === null || $val === '') return 0;
    return (strtolower(trim($val)) === 'yes') ? 1 : 0;
}

function hostelToBool($val) {
    if ($val === null || $val === '') return 0;
    return (stripos(trim($val), 'Hostel') !== false) ? 1 : 0;
}

function mapPostTrainingPlan($goal) {
    $map = [
        'Job' => 'employment',
        'Start_Business' => 'business',
    ];
    return $map[$goal] ?? null;
}

function ageBetween18And35($age) {
    if ($age === null || $age === '' || !is_numeric($age)) return false;
    $age = (int) $age;
    return ($age >= 18 && $age <= 35);
}

function numericLocationId($val) {
    if ($val === null || $val === '') return null;
    if (is_numeric($val)) return (int) $val;
    return null;
}

// Numeric-safe max: casts the zero-padded suffix to an integer instead of relying on
// string ORDER BY, which can be wrong if any existing row has non-standard padding/length.
$maxNum = TvetData::where('tvet_number', 'like', 'TVET-2026-B2-%')
    ->selectRaw("MAX(CAST(SUBSTRING(tvet_number FROM 14) AS INTEGER)) as max_num")
    ->value('max_num');
$nextSeq = $maxNum ? ((int) $maxNum) + 1 : 1;

$importedCount = 0;
$skippedCount = 0;
$failedRows = [];

foreach ($data as $rowIndex => $row) {
    $cnic = col($row, $headers, 'cnic_no');
    $fullName = col($row, $headers, 'beneficiary_name');

    if (empty($cnic) || empty($fullName)) {
        echo "Skipped (row " . ($rowIndex + 1) . "): missing CNIC or name" . PHP_EOL;
        $skippedCount++;
        continue;
    }

    $existingRecord = TvetData::where('cnic', $cnic)->first();

    if ($existingRecord) {
        echo "Skipped (already exists): {$cnic} - {$fullName}" . PHP_EOL;
        $skippedCount++;
        continue;
    }

    $genderRaw = col($row, $headers, 'gender');
    $genderLower = $genderRaw ? strtolower($genderRaw) : null;
    $sex = in_array($genderLower, ['male', 'female'], true) ? $genderLower : null;

    $age = col($row, $headers, 'age');

    $accommodationType = col($row, $headers, 'training_completion_plan');
    $postTrainingGoalRaw = col($row, $headers, 'post_training_goal');
    $postTrainingPlan = mapPostTrainingPlan($postTrainingGoalRaw);

    $districtRaw = col($row, $headers, 'district');
    $tehsilRaw = col($row, $headers, 'tehsil');
    $ucRaw = col($row, $headers, 'uc');
    $villageRaw = col($row, $headers, 'village');

    $remarksParts = [];
    $remarksParts[] = 'Accommodation during training: ' . ($accommodationType ?: 'Not specified');
    if ($postTrainingGoalRaw && $postTrainingPlan === null) {
        $remarksParts[] = 'Post-training goal (unmapped): ' . $postTrainingGoalRaw;
    }
    if ($genderRaw && $sex === null) {
        $remarksParts[] = 'Gender (unmapped): ' . $genderRaw;
    }
    foreach (['district' => $districtRaw, 'tehsil' => $tehsilRaw, 'uc' => $ucRaw, 'village' => $villageRaw] as $label => $rawVal) {
        if ($rawVal !== null && $rawVal !== '' && !is_numeric($rawVal)) {
            $remarksParts[] = ucfirst($label) . " (unresolved, raw value): {$rawVal}";
        }
    }
    $livelihoodRemarks = 'Remarks by the Livelihood Team: ' . implode(' | ', $remarksParts);

    $tvetNumber = 'TVET-2026-B2-' . str_pad($nextSeq, 5, '0', STR_PAD_LEFT);

    $fieldsToSave = [
        'tvet_number' => $tvetNumber,
        'entry_date' => now()->toDateString(),
        'full_name' => $fullName,
        'sex' => $sex,
        'age' => $age,
        'cnic' => $cnic,
        'education_level' => col($row, $headers, 'education_level'),
        'training_trade' => col($row, $headers, 'selected_trade'),
        'contact_no' => col($row, $headers, 'contact_number'),
        'completed_tvet_course' => yesNoToBool(col($row, $headers, 'previous_vocational_training')),
        'attend_full_duration' => yesNoToBool(col($row, $headers, 'willing_to_attend_regularly')),
        'travel_training' => hostelToBool($accommodationType),
        'age_between_18_35' => ageBetween18And35($age),
        'post_training_plan' => $postTrainingPlan,
        'livelihood_remarks' => $livelihoodRemarks,
        'district_id' => numericLocationId($districtRaw),
        'tehsil_id' => numericLocationId($tehsilRaw),
        'uc_id' => numericLocationId($ucRaw),
        'village_id' => numericLocationId($villageRaw),
        'status' => 'forwarded',
        'created_by' => $adminId,
    ];

    try {
        // Both inserts succeed together or roll back together — no more orphaned
        // tvet_data rows if the tvet_statuses insert fails partway through.
        DB::transaction(function () use ($fieldsToSave, $adminId, &$tvet) {
            $tvet = TvetData::create($fieldsToSave);

            TvetStatus::create([
                'tvet_data_id' => $tvet->id,
                'status' => 'forwarded',
                'comments' => 'TVET imported (Batch 2) and forwarded to Head Office',
                'user_id' => $adminId,
            ]);
        });

        // Only advance the sequence once the transaction has actually committed.
        // If it failed, $nextSeq stays put and the same number is correctly
        // retried on the next successful row - it is never left stranded.
        echo "Imported: {$tvetNumber} - {$fullName}" . PHP_EOL;
        $nextSeq++;
        $importedCount++;
    } catch (\Exception $e) {
        echo "FAILED (row " . ($rowIndex + 1) . ", CNIC {$cnic}, {$fullName}): " . $e->getMessage() . PHP_EOL . PHP_EOL;
        $failedRows[] = ['row' => $rowIndex + 1, 'cnic' => $cnic, 'name' => $fullName, 'error' => $e->getMessage()];
        $skippedCount++;
        continue;
    }
}

echo PHP_EOL . "Done. Imported: {$importedCount}, Skipped: {$skippedCount}" . PHP_EOL;

if (!empty($failedRows)) {
    echo PHP_EOL . "=== Failed rows (need manual review) ===" . PHP_EOL;
    foreach ($failedRows as $f) {
        echo "Row {$f['row']} | CNIC: {$f['cnic']} | Name: {$f['name']} | Error: {$f['error']}" . PHP_EOL;
    }
}