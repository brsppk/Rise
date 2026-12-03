<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\TvetData;
use App\Models\TvetStatus;
use PhpOffice\PhpSpreadsheet\IOFactory;

$adminId = '019dbf91-540a-720f-9cab-62b60015e10e'; // Rise Admin user UUID (local DB)
$filePath = '/var/www/html/rise/RISE-TEVT.xlsx';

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

$lastNumber = TvetData::where('tvet_number', 'like', 'TVET-2026-%')
    ->orderByDesc('tvet_number')
    ->value('tvet_number');
$nextSeq = $lastNumber ? ((int) substr($lastNumber, -5)) + 1 : 1;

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

    $exists = TvetData::where('cnic', $cnic)->exists();
    if ($exists) {
        echo "Skipped (duplicate CNIC): {$cnic} - {$fullName}" . PHP_EOL;
        $skippedCount++;
        continue;
    }

    $genderRaw = col($row, $headers, 'gender');
    $sex = $genderRaw ? strtolower($genderRaw) : null;

    $tvetNumber = 'TVET-2026-' . str_pad($nextSeq, 5, '0', STR_PAD_LEFT);

    try {
        $tvet = TvetData::create([
            'tvet_number' => $tvetNumber,
            'entry_date' => now()->toDateString(),
            'full_name' => $fullName,
            'sex' => $sex,
            'age' => col($row, $headers, 'age'),
            'cnic' => $cnic,
            'education_level' => col($row, $headers, 'education_level'),
            'training_trade' => col($row, $headers, 'selected_trade'),
            'contact_no' => col($row, $headers, 'contact_number'),
            'completed_tvet_course' => yesNoToBool(col($row, $headers, 'previous_vocational_training')),
            'attend_full_duration' => yesNoToBool(col($row, $headers, 'willing_to_attend_regularly')),
            'travel_training' => hostelToBool(col($row, $headers, 'permission_for_hostel')),
            'post_training_plan' => null, // no reliable mapping from spreadsheet's post_training_goal values
            'livelihood_remarks' => 'Remarks by the Livelihood Team: Accommodation during training - ' . (col($row, $headers, 'permission_for_hostel') ?: 'Not specified'),
            'district_id' => col($row, $headers, 'district'),
            'tehsil_id' => col($row, $headers, 'tehsil'),
            'uc_id' => col($row, $headers, 'uc'),
            'village_id' => col($row, $headers, 'village'),
            'created_by' => $adminId,
            'status' => 'forwarded',
        ]);

        TvetStatus::create([
            'tvet_data_id' => $tvet->id,
            'status' => 'forwarded',
            'comments' => 'TVET imported and forwarded to Head Office',
            'user_id' => $adminId,
        ]);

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
        echo "Row {$f['row']} | CNIC: {$f['cnic']} | Name: {$f['name']}" . PHP_EOL;
    }
}