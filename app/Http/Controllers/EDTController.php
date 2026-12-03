<?php

namespace App\Http\Controllers;

use App\Models\Edt;
use App\Models\EdtParticipant;
use App\Models\EdtStatus;
use App\Models\IGG;
use App\Models\Location;
use App\Models\Psc;
use App\Models\PscMember;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\Process\Process;
use SimpleXMLElement;

class EDTController extends Controller
{
    private const STATUSES = ['forwarded', 'under_review', 'approved'];

    private const HEAD_OFFICE_ROLES = ['admin', 'Admin', 'head_office', 'Head Office'];

    private const DISTRICT_ROLES = ['district_staff', 'dpc'];

    /** ODK Central: project 17, form 81 (same filter the RISE_EDT view uses). */
    private const ODK_PROJECT_ID = 17;

    private const ODK_FORM_ID = 81;

    private const LOCATION_TYPES = [
        'district' => ['district', 'districts', '1'],
        'tehsil' => ['tehsil', 'tehsils', '2'],
        'uc' => ['uc', 'ucs', '3'],
        'village' => ['village', 'villages', '4'],
    ];

    /** Training-level fields: local field => XPath candidates (first non-empty wins). */
    private const HEADER_PATHS = [
        'instance_id' => ['//meta/instanceID'],
        'district' => ['//Basic_Information/district', '//district', '//show_district'],
        'tehsil' => ['//Basic_Information/tehsil', '//tehsil', '//show_tehsil'],
        'uc' => ['//Basic_Information/uc', '//uc', '//show_uc'],
        'village' => ['//Basic_Information/village', '//village', '//show_village'],
        'geo_location' => ['//Basic_Information/location', '//location'],
        'training_start_date' => ['//Event_Details/Start_Date', '//Start_Date', '//start_date'],
        'training_end_date' => ['//Event_Details/End_Date', '//End_Date', '//end_date'],
        'training_venue' => ['//Event_Details/Venue', '//Venue', '//venue'],
        'participant_count' => ['//Participant_Information/Participant_Count', '//Participant_Count'],
        'ecrp_name' => ['//CRP_Name', '//crp_name'],
        'ecrp_contact_no' => ['//CRP_Contact_No', '//crp_contact_no', '//CRP_Contact'],
    ];

    /** File fields (names exactly as ODK stores them). */
    private const FILE_PATHS = [
        'attendance_sheet_1' => ['//Attachments/Attendence_1', '//Attendence_1', '//Attendance_1'],
        'attendance_sheet_2' => ['//Attachments/Attendence_2', '//Attendence_2', '//Attendance_2'],
        'session_photo_1' => ['//Attachments/Session_Picture1', '//Session_Picture1', '//Session_Picture_1'],
        'session_photo_2' => ['//Attachments/Session_Picture2', '//Session_Picture2', '//Session_Picture_2'],
        'session_photo_3' => ['//Attachments/Session_Picture3', '//Session_Picture3', '//Session_Picture_3'],
        'session_group_picture' => ['//Attachments/Session_Group_Picture', '//Session_Group_Picture'],
        'session_report_1' => ['//Attachments/Session_Report', '//Attachments/Session_Report1', '//Session_Report1', '//Session_Report_1'],
        'session_report_2' => ['//Attachments/Session_Report2', '//Session_Report2', '//Session_Report_2'],
    ];

    /** Roster-member fields: local field => tag candidates inside one <Participant_Roster>. */
    private const PARTICIPANT_TAGS = [
        'member_uid' => ['ID', 'show_ID', 'show_id', 'selected_psc_id'],
        'participant_name' => ['name', 'show_Name', 'show_name', 'Name', 'household_name'],
        'cnic_no' => ['cnic', 'CNIC_No', 'show_cnic', 'show_CNIC', 'household_cnic'],
        'category' => ['Category', 'show_Category'],
        'participant_status' => ['Partipicant_Status', 'Participant_Status', 'participant_status', 'participation_status'],
        'contact_no' => ['show_Contact_No', 'show_contact_no', 'Contact_No', 'contact_no', 'show_Contact', 'household_contact'],
        'trade' => ['show_trade', 'show_Trade', 'trade', 'Trade'],
        'nominee_name' => ['Nominee_Name', 'nominee_name', 'nominee_member'],
        'nominee_cnic' => ['Nominee_CNIC', 'nominee_cnic'],
        'nominee_contact_no' => ['Nominee_Contact_No', 'nominee_contact_no', 'Nominee_Contact'],
    ];

        /** PSC CNIC images swoing in EDT */
    private const PSC_IMAGE_DIR = 'psc_images';

    private const PSC_CNIC_FRONT = 'cnic_front';

    private const PSC_CNIC_BACK = 'cnic_back';

    private array $locationCache = [];

    private array $pscCache = [];

    // ======================================================================
    // Pages
    // ======================================================================

    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($this->hasModuleAccess($user), 403);

        $status = $request->get('status', 'forwarded');
        if (! in_array($status, self::STATUSES, true)) {
            $status = 'forwarded';
        }

        $canSync = $this->isHeadOffice($user);

        return view('content.apps.app-edt', compact('status', 'canSync'));
    }

    public function getData(Request $request)
    {
        $user = Auth::user();
        abort_unless($this->hasModuleAccess($user), 403);

        $status = $request->get('status', 'forwarded');
        if (! in_array($status, self::STATUSES, true)) {
            return response()->json(['error' => 'Invalid status'], 400);
        }

        $base = $this->scopedQuery($user)->where('status', $status);

        $records = (clone $base)
            ->with(['district:id,name', 'tehsil:id,name', 'uc:id,name', 'village:id,name'])
            ->withCount(['participants' => fn ($q) => $q->visible()])
            ->orderByDesc('submitted_at')
            ->get();

        $data = $records->map(fn (Edt $e) => [
            'id' => $e->id,
            'district' => $e->district_label,
            'tehsil' => $e->tehsil_label,
            'uc' => $e->uc_label,
            'village' => $e->village_label,
            'training_venue' => $e->training_venue ?? 'N/A',
            'training_start_date' => $e->training_start_date ? $e->training_start_date->format('d-m-Y') : 'N/A',
            'training_end_date' => $e->training_end_date ? $e->training_end_date->format('d-m-Y') : 'N/A',
            'participants_count' => $e->participants_count,
            'ecrp_name' => $e->ecrp_name ?? 'N/A',
            'ecrp_contact_no' => $e->ecrp_contact_no ?? 'N/A',
            'submitted_at' => $e->submitted_at ? $e->submitted_at->format('d-m-Y') : 'N/A',
            // ISO values so the table sorts dates correctly (d-m-Y text would sort alphabetically)
            'submitted_sort' => $e->submitted_at ? $e->submitted_at->format('Y-m-d H:i:s') : '',
            'training_start_sort' => $e->training_start_date ? $e->training_start_date->toDateString() : '',
            'training_end_sort' => $e->training_end_date ? $e->training_end_date->toDateString() : '',
            'status' => $e->status,
        ])->values();

        // Every stat uses its own clone, so filters never accumulate on a shared builder.
        $stats = [
            'total_submissions' => (clone $base)->count(),
            'total_districts' => (clone $base)->whereNotNull('district_id')->distinct()->count('district_id'),
            'total_tehsils' => (clone $base)->whereNotNull('tehsil_id')->distinct()->count('tehsil_id'),
            'total_ucs' => (clone $base)->whereNotNull('uc_id')->distinct()->count('uc_id'),
            'total_villages' => (clone $base)->whereNotNull('village_id')->distinct()->count('village_id'),
            'total_participants' => EdtParticipant::visible()->whereIn('edt_id', (clone $base)->select('id'))->count(),
        ];

        return response()->json(['data' => $data, 'stats' => $stats]);
    }

    // ======================================================================
    // Export roster with training details
    // ======================================================================

    public function export(Request $request)
    {
        $user = Auth::user();
        abort_unless($this->hasModuleAccess($user), 403);

        $validated = $request->validate([
            'status' => 'required|in:'.implode(',', self::STATUSES),
            'ids' => 'nullable|array',
            // ids may be integers or UUIDs depending on the Edt model, so only restrict the characters
            'ids.*' => ['regex:/^[A-Za-z0-9-]+$/'],
        ]);

        // Same scoping as the table: district users only ever get their own district.
        $query = $this->scopedQuery($user)->where('status', $validated['status']);

        // The page sends the ids of the rows currently shown (after district/tehsil/UC filters and search).
        if ($request->has('ids')) {
            $query->whereIn('id', $validated['ids'] ?? []);
        }

        $query->with([
            'district:id,name', 'tehsil:id,name', 'uc:id,name', 'village:id,name',
            'participants' => fn ($q) => $q->visible()->orderBy('member_no')->orderBy('id'),
        ]);

        $filename = 'edt-'.$validated['status'].'-with-participants-'.now()->format('Y-m-d').'.csv';

        // Cells that start with = + - @ would be run as formulas by Excel; neutralise them.
        $text = function ($value) {
            $value = $value === null ? '' : (string) $value;

            return ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) ? "'".$value : $value;
        };
        // Keeps the leading 0 of phone numbers when the CSV is opened in Excel.
        $asText = fn ($value) => ($value === null || $value === '') ? '' : '="'.$value.'"';
        $date = fn ($value) => $value ? $value->format('d-m-Y') : '';

        return response()->streamDownload(function () use ($query, $text, $asText, $date) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads Urdu / special characters correctly

            fputcsv($out, [
                'Training ID', 'District', 'Tehsil', 'UC', 'Village', 'Venue', 'Training Start', 'Training End',
                'ECRP Name', 'ECRP Contact', 'Submitted', 'Status',
                'Participant ID', 'S.No', 'Participant Name', 'CNIC', 'Category', 'Participant Status', 'Contact No', 'Trade',
                'Nominee Name', 'Nominee CNIC', 'Nominee Contact No',
            ]);

            $query->orderBy('id')->chunkById(100, function ($edts) use ($out, $text, $asText, $date) {
                foreach ($edts as $e) {
                    $training = [
                        $e->id,
                        $text($e->district_label),
                        $text($e->tehsil_label),
                        $text($e->uc_label),
                        $text($e->village_label),
                        $text($e->training_venue),
                        $date($e->training_start_date),
                        $date($e->training_end_date),
                        $text($e->ecrp_name),
                        $asText($e->ecrp_contact_no),
                        $date($e->submitted_at),
                        ucwords(str_replace('_', ' ', $e->status)),
                    ];

                    // A training without roster entries still appears once, with empty participant columns.
                    if ($e->participants->isEmpty()) {
                        fputcsv($out, array_merge($training, array_fill(0, 11, '')));

                        continue;
                    }

                    foreach ($e->participants->values() as $i => $p) {
                        fputcsv($out, array_merge($training, [
                            $text($p->member_uid),
                            $i + 1,
                            $text($p->participant_name),
                            $text($p->cnic_no),
                            $text($p->category),
                            $text($p->participant_status),
                            $asText($p->contact_no),
                            $text($p->trade),
                            $text($p->nominee_name),
                            $text($p->nominee_cnic),
                            $asText($p->nominee_contact_no),
                        ]));
                    }
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ======================================================================
    // Show one training
    // ======================================================================

        public function show($id)
    {
        $user = Auth::user();
        $edt = Edt::with(['district', 'tehsil', 'uc', 'village', 'statuses.user'])->findOrFail($id);
        $this->authorizeRecord($user, $edt);

        $can = $this->abilities($user, $edt);

        return view('content.apps.edt-profile', $this->reportData($edt, $user) + compact('edt', 'can'));
    }






    /** Everything the profile page and the PDF both show: roster, duplicate flags, PSC warnings, CNIC images, documents. */
    private function reportData(Edt $edt, $user): array
    {
        // Roster: show EVERY entry, in form order
        $participants = $edt->participants()->orderBy('member_no')->orderBy('id')->get();
        $totalEntries = $participants->count();

        $keyOf = fn ($p) => $p->cnic_key ?: EdtParticipant::makeCnicKey($p->cnic_no);

        $allKeys = $participants->map($keyOf)->filter()->unique()->values()->all();

        $earlierSource = [];
        $earlierEdts = collect();
        if ($allKeys) {
            $earlier = EdtParticipant::whereIn('cnic_key', $allKeys)
                ->whereIn('edt_id', Edt::where('id', '<', $edt->id)->select('id'))
                ->orderBy('edt_id')->orderBy('member_no')->orderBy('id')
                ->get(['id', 'edt_id', 'cnic_key', 'participant_name'])
                ->unique('cnic_key');

            foreach ($earlier as $e) {
                $earlierSource[$e->cnic_key] = ['edt_id' => $e->edt_id, 'participant_name' => $e->participant_name];
            }

            $earlierEdts = Edt::with(['district', 'village'])
                ->whereIn('id', $earlier->pluck('edt_id')->unique()->all())
                ->get()
                ->keyBy('id');
        }

        $firstRowOf = [];
        $duplicateInfo = [];
        foreach ($participants as $index => $p) {
            $key = $keyOf($p);
            if ($key === null) {
                continue;
            }
            $rowNo = $index + 1;

            if (isset($earlierSource[$key])) {
                $src = $earlierSource[$key];
                $srcEdt = $earlierEdts->get($src['edt_id']);

                $duplicateInfo[$p->id] = [
                    'type' => 'earlier',
                    'edt_id' => $src['edt_id'],
                    'name' => $src['participant_name'],
                    'district' => $srcEdt?->district_label,
                    'village' => $srcEdt?->village_label,
                    'date' => $srcEdt?->training_start_date?->format('d-m-Y'),
                    'url' => ($srcEdt && $this->inScope($user, $srcEdt)) ? url('/edt/'.$srcEdt->id) : null,
                ];
            } elseif (isset($firstRowOf[$key])) {
                $duplicateInfo[$p->id] = ['type' => 'same', 'row' => $firstRowOf[$key]];
            }

            $firstRowOf[$key] ??= $rowNo;
        }

        $duplicateIds = array_keys($duplicateInfo);
        $hiddenDuplicates = count($duplicateIds);

        $pscWarnings = [];
        foreach ($participants as $p) {
            if ($w = $this->pscWarnings($p)) {
                $pscWarnings[$p->id] = $w;
            }
        }

        $cnicImages = [];
        foreach ($participants as $p) {
            $cnicImages[$p->id] = $this->cnicImagesFor($p);
        }

        $documents = [];
        foreach (Edt::FILE_FIELDS as $field => $label) {
            $name = $this->fileName($edt->{$field});
            $exists = $name !== null && is_file(public_path('edt_files/'.$name));
            $ext = $name ? strtolower(pathinfo($name, PATHINFO_EXTENSION)) : '';
            $documents[] = [
                'field' => $field,
                'label' => $label,
                'name' => $name,
                'path' => $exists ? public_path('edt_files/'.$name) : null,   // for the PDF
                'url' => $exists ? asset('edt_files/'.rawurlencode($name)) : null,
                'is_image' => $exists && in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                'is_pdf' => $exists && $ext === 'pdf',
            ];
        }

        return compact(
            'documents', 'participants', 'totalEntries',
            'hiddenDuplicates', 'duplicateIds', 'duplicateInfo', 'pscWarnings', 'cnicImages'
        );
    }


    // ======================================================================
    // PDF report for one training
    // ======================================================================

    public function downloadPdf($id)
    {
        $user = Auth::user();
        $edt = Edt::with(['district', 'tehsil', 'uc', 'village', 'statuses.user'])->findOrFail($id);
        $this->authorizeRecord($user, $edt);

        set_time_limit(120);
        ini_set('memory_limit', '1024M');

        $data = $this->reportData($edt, $user);

        // dompdf cannot embed PDFs, so PDF attachments are shown as a PNG of their first page
        $thumbs = [];
        foreach ($data['documents'] as $i => $d) {
            $display = null;
            if ($d['is_image']) {
                $display = $d['path'];
            } elseif ($d['is_pdf']) {
                $display = $this->generatePdfThumbnail($d['path'], $edt->id.'-'.$i);
                if ($display) {
                    $thumbs[] = $display;
                }
            }
            $data['documents'][$i]['display'] = $display;
        }

        $pdfWrapper = Pdf::loadView('content.apps.edt-pdf', $data + compact('edt'))->setPaper('a4', 'portrait');

        $dompdf = $pdfWrapper->getDomPDF();
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $footerText = 'This is a system-generated report from the RISE Balochistan MIS. | Generated: '.now()->format('d-m-Y H:i').'     |     Page {PAGE_NUM} of {PAGE_COUNT}';

        $pageCount = $canvas->get_page_count();
        $sampleText = str_replace(['{PAGE_NUM}', '{PAGE_COUNT}'], [$pageCount, $pageCount], $footerText);
        $textWidth = $dompdf->getFontMetrics()->getTextWidth($sampleText, $font, 8);
        $canvas->page_text(($canvas->get_width() - $textWidth) / 2, 825, $footerText, $font, 8, [0.6, 0.6, 0.6]);

        $content = $dompdf->output();

        foreach ($thumbs as $thumb) {
            @unlink($thumb);
        }

        $filename = 'EDT-'.$edt->id.'-'.Str::slug((string) $edt->village_label ?: 'training').'.pdf';

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    private function generatePdfThumbnail(string $pdfPath, string $keySuffix): ?string
    {
        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $outputPrefix = $tempDir.'/edt-thumb-'.$keySuffix.'-'.uniqid();

        try {
            $process = new Process(['pdftoppm', '-png', '-f', '1', '-singlefile', '-r', '120', $pdfPath, $outputPrefix]);
            $process->setTimeout(30);
            $process->run();

            if (! $process->isSuccessful()) {
                Log::error('EDT PDF thumbnail failed', ['pdf' => $pdfPath, 'error' => $process->getErrorOutput()]);

                return null;
            }

            return file_exists($outputPrefix.'.png') ? $outputPrefix.'.png' : null;
        } catch (\Throwable $e) {
            Log::error('EDT PDF thumbnail exception', ['pdf' => $pdfPath, 'error' => $e->getMessage()]);

            return null;
        }
    }




    // ======================================================================
    // Sync from ODK Central (reads the submission XML).
    // Imports EVERYTHING: every submission and every roster entry. Nothing is skipped for being a duplicate
    // and one bad record never stops the rest. Duplicate CNICs are handled when the roster is shown.
    // ======================================================================

    public function sync()
    {
        $user = Auth::user();
        if (! $this->isHeadOffice($user)) {
            return response()->json(['success' => false, 'message' => 'Only admin or head office can sync data.'], 403);
        }

        set_time_limit(0);
        ini_set('memory_limit', '1024M');
        ignore_user_abort(true);
        libxml_use_internal_errors(true);

        try {
            $rows = DB::connection('pgsql_odk')->table('submission_defs as sd')
                ->join('submissions as s', 's.id', '=', 'sd.submissionId')
                ->where('s.formId', self::ODK_FORM_ID)
                ->where('sd.current', true)
                ->orderBy('s.createdAt')
                ->get(['s.id as submission_id', 's.createdAt as submitted_at', 'sd.xml']);

            $known = Edt::withTrashed()->get(['id', 'instance_id'])->keyBy('instance_id');

            $newTrainings = 0;
            $newEntries = 0;
            $alreadyImported = 0;
            $addedToExisting = 0;
            $filesFilled = 0;
            $failedTrainings = 0;
            $failedEntries = 0;

            foreach ($rows as $row) {
                try {
                    $xml = simplexml_load_string((string) $row->xml);
                    if (! $xml) {
                        Log::warning('EDT sync: unreadable XML', ['submission' => $row->submission_id]);
                        $failedTrainings++;

                        continue;
                    }

                    $h = fn (string $key) => $this->xp($xml, self::HEADER_PATHS[$key]);
                    $f = fn (string $key) => $this->fileName($this->xp($xml, self::FILE_PATHS[$key]));

                    // Never skip a submission: fall back to the ODK submission id when the instance id is missing
                    $instanceId = $h('instance_id') ?? 'submission:'.$row->submission_id;

                    $participants = $this->extractParticipants($xml);

                    // Already imported: only top up empty file names and roster entries we do not have yet
                    if ($known->has($instanceId)) {
                        $alreadyImported++;
                        $edt = Edt::withTrashed()->find($known[$instanceId]->id);

                        $fill = [];
                        foreach (array_keys(self::FILE_PATHS) as $field) {
                            if (empty($edt->{$field}) && ($value = $f($field)) !== null) {
                                $fill[$field] = $value;
                            }
                        }
                        if ($fill) {
                            $edt->update($fill);
                            $filesFilled++;
                        }

                        [$added, $failed] = $this->storeParticipants($edt, $participants);
                        $addedToExisting += $added;
                        $failedEntries += $failed;

                        continue;
                    }

                    // Location ids come from the form (same Location ids as PSC)
                    [$districtId, $districtName] = $this->resolveLocation($h('district'), 'district');
                    [$tehsilId, $tehsilName] = $this->resolveLocation($h('tehsil'), 'tehsil');
                    [$ucId, $ucName] = $this->resolveLocation($h('uc'), 'uc');
                    [$villageId, $villageName] = $this->resolveLocation($h('village'), 'village');

                    $count = $h('participant_count');

                    $attributes = [
                        'instance_id' => $instanceId,
                        'submission_id' => (string) $row->submission_id,
                        'project_id' => (string) self::ODK_PROJECT_ID,
                        'form_id' => (string) self::ODK_FORM_ID,
                        'submitted_at' => $row->submitted_at ?: now(),
                        'district_id' => $districtId,
                        'tehsil_id' => $tehsilId,
                        'uc_id' => $ucId,
                        'village_id' => $villageId,
                        'district_name' => $districtName,
                        'tehsil_name' => $tehsilName,
                        'uc_name' => $ucName,
                        'village_name' => $villageName,
                        'geo_location' => $h('geo_location'),
                        'training_start_date' => $this->date($h('training_start_date')),
                        'training_end_date' => $this->date($h('training_end_date')),
                        'training_venue' => $h('training_venue'),
                        'participant_count' => is_numeric($count) ? (int) $count : null,
                        'ecrp_name' => $h('ecrp_name'),
                        'ecrp_contact_no' => $this->phone($h('ecrp_contact_no')),
                        'status' => 'forwarded',
                    ];
                    foreach (array_keys(self::FILE_PATHS) as $field) {
                        $attributes[$field] = $f($field);
                    }

                    $edt = Edt::create($attributes);
                    $known->put($instanceId, $edt);
                    $newTrainings++;

                    // Roster entries are stored one by one; a bad entry is counted and the rest continue
                    [$added, $failed] = $this->storeParticipants($edt, $participants);
                    $newEntries += $added;
                    $failedEntries += $failed;
                } catch (\Throwable $e) {
                    Log::error('EDT sync submission failed', ['submission' => $row->submission_id ?? null, 'error' => $e->getMessage()]);
                    $failedTrainings++;
                }
            }

            $message = "Sync completed: {$newTrainings} new trainings with {$newEntries} roster entries imported, "
                ."{$alreadyImported} trainings already imported";
            if ($addedToExisting) {
                $message .= ", {$addedToExisting} new roster entries added to existing trainings";
            }
            if ($filesFilled) {
                $message .= ", {$filesFilled} trainings got new file names";
            }
            if ($failedTrainings || $failedEntries) {
                $message .= ", {$failedTrainings} trainings and {$failedEntries} roster entries failed (see log)";
            }
            $message .= '.';

            return response()->json([
                'success' => true,
                'message' => $message,
                'new_trainings' => $newTrainings,
                'new_entries' => $newEntries,
                'already_imported' => $alreadyImported,
                'added_to_existing' => $addedToExisting,
                'files_filled' => $filesFilled,
                'failed_trainings' => $failedTrainings,
                'failed_entries' => $failedEntries,
            ]);
        } catch (\Throwable $e) {
            Log::error('EDT sync failed', ['error' => $e->getMessage()]);

            return response()->json(['success' => false, 'message' => 'Sync failed: '.$e->getMessage()], 500);
        }
    }

    /** All roster entries of a submission, in form order. Older form versions without a roster group yield one entry. */
    private function extractParticipants(SimpleXMLElement $xml): array
    {
        $nodes = $xml->xpath('//Participant_Roster');

        // Group renamed? Find elements that directly contain a (non-nominee) cnic field
        if (! $nodes) {
            $lc = "translate(local-name(),'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')";
            $nodes = $xml->xpath("//*[*[contains($lc,'cnic') and not(contains($lc,'nominee'))]]");
        }
        if (! $nodes) {
            Log::warning('EDT sync: no roster nodes found');
            $nodes = [$xml];
        }

        $out = [];
        foreach ($nodes as $index => $node) {
            $row = [];
            foreach (self::PARTICIPANT_TAGS as $field => $tags) {
                $row[$field] = $this->tag($node, $tags);
            }

            // An entry with nothing at all in it is an empty repeat instance: nothing to store
            if ($row['member_uid'] === null && $row['participant_name'] === null && $row['cnic_no'] === null) {
                continue;
            }

            $row['contact_no'] = $this->phone($row['contact_no']);
            $row['nominee_contact_no'] = $this->phone($row['nominee_contact_no']);
            $row['member_no'] = $index + 1; // position in the form: identifies the entry inside its training
            $out[] = $row;
        }

        return $out;
    }

    /**
     * Insert the roster entries of this training that are not stored yet (matched by their position, member_no,
     * deleted entries included so a deleted entry never comes back). Duplicates are NOT skipped.
     * Blank contact/trade are filled from the PSC / IGG record with the same CNIC (same district only).
     * Returns [added, failed].
     */
    private function storeParticipants(Edt $edt, array $participants): array
    {
        if (! $participants) {
            return [0, 0];
        }

        $have = array_flip(
            EdtParticipant::withTrashed()->where('edt_id', $edt->id)->whereNotNull('member_no')->pluck('member_no')->all()
        );

        $todo = array_values(array_filter($participants, fn ($p) => ! isset($have[$p['member_no']])));
        if (! $todo) {
            return [0, 0];
        }

        $cnics = array_values(array_filter(array_column($todo, 'cnic_no')));
        $psc = $cnics ? Psc::whereIn('cnic_no', $cnics)->get(['cnic_no', 'district_id', 'contact_no'])->keyBy('cnic_no') : collect();
        $igg = $cnics ? IGG::whereIn('cnic', $cnics)->get(['cnic', 'district_id', 'contact_no', 'preferred_trade_enterprise'])->keyBy('cnic') : collect();

        $added = 0;
        $failed = 0;

        foreach ($todo as $p) {
            if ($p['cnic_no'] !== null && ($p['contact_no'] === null || $p['trade'] === null)) {
                foreach ([$psc->get($p['cnic_no']), $igg->get($p['cnic_no'])] as $src) {
                    if (! $src || (string) $src->district_id !== (string) $edt->district_id) {
                        continue;
                    }
                    if ($p['contact_no'] === null) {
                        $p['contact_no'] = $this->phone($this->clean($src->contact_no));
                    }
                    if ($p['trade'] === null && isset($src->preferred_trade_enterprise)) {
                        $trade = $this->clean($src->preferred_trade_enterprise);
                        if ($trade !== null && ! is_numeric($trade)) {
                            $p['trade'] = $trade;
                        }
                    }
                }
            }

            try {
                EdtParticipant::create($p + ['edt_id' => $edt->id, 'source' => 'odk']);
                $added++;
            } catch (\Throwable $e) {
                Log::error('EDT roster entry failed', ['edt' => $edt->id, 'member_no' => $p['member_no'], 'error' => $e->getMessage()]);
                $failed++;
            }
        }

        return [$added, $failed];
    }

    // ======================================================================
    // Edit
    // ======================================================================

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $edt = Edt::findOrFail($id);
        $this->authorizeRecord($user, $edt);

        if (! $this->abilities($user, $edt)['edit']) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot edit this record in its current status.',
            ], 403);
        }

        $validated = $request->validate([
            'training_start_date' => 'required|date',
            'training_end_date' => 'required|date|after_or_equal:training_start_date',
            'training_venue' => 'required|string|max:255',
            'ecrp_name' => 'required|string|max:255',
            'ecrp_contact_no' => 'required|string|max:30',
        ]);

        $edt->update($validated);

        return response()->json(['success' => true, 'message' => 'Data updated successfully']);
    }

    // ======================================================================
    // Roster members: add, edit, delete (same rights as editing the training)
    // ======================================================================

    private function participantRules(): array
    {
        $cnic = ['nullable', 'string', 'regex:/^[0-9]{5}-[0-9]{7}-[0-9]$/'];

        return [
            'participant_name' => 'required|string|max:255',
            'cnic_no' => ['required', 'string', 'regex:/^[0-9]{5}-[0-9]{7}-[0-9]$/'],
            'category' => 'nullable|string|max:255',
            'participant_status' => 'nullable|in:Self,Nominee',
            'contact_no' => 'nullable|string|max:30',
            'trade' => 'nullable|string|max:255',
            'nominee_name' => 'nullable|string|max:255',
            'nominee_cnic' => $cnic,
            'nominee_contact_no' => 'nullable|string|max:30',
        ];
    }

    /** Is this CNIC already stored in any roster? (hidden duplicates count too) */
    private function cnicTaken(string $cnic, ?int $exceptId = null): bool
    {
        $key = EdtParticipant::makeCnicKey($cnic);
        if ($key === null) {
            return false;
        }

        return EdtParticipant::where('cnic_key', $key)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->exists();
    }

    // ----------------------------------------------------------------------
    // PSC checks
    // ----------------------------------------------------------------------

    /** PSC household (head or member) that contains this CNIC. $approvedOnly limits it to approved PSCs. */
       private function pscContaining(?string $cnic, bool $approvedOnly = true): ?Psc
    {
        $key = EdtParticipant::makeCnicKey($cnic);
        if ($key === null) {
            return null;
        }

        $cacheKey = $key.'|'.(int) $approvedOnly;
        if (array_key_exists($cacheKey, $this->pscCache)) {
            return $this->pscCache[$cacheKey];
        }

        return $this->pscCache[$cacheKey] = Psc::query()
            ->when($approvedOnly, fn ($q) => $q->where('status', 'approved'))
            ->where(function ($q) use ($key) {
                $q->whereRaw("regexp_replace(cnic_no, '[^0-9]', '', 'g') = ?", [$key])
                    ->orWhereIn('id', PscMember::whereRaw("regexp_replace(member_cnic, '[^0-9]', '', 'g') = ?", [$key])->select('psc_id'));
            })
            ->first();
    }


        /** Validated relative path of a PSC image inside public/psc_images, or null if missing. */
    private function pscImageRel($file): ?string
    {
        $file = $this->clean($file);
        if ($file === null) {
            return null;
        }

        $rel = ltrim(str_replace('\\', '/', $file), '/');
        if (str_contains($rel, '..') || ! is_file(public_path(self::PSC_IMAGE_DIR.'/'.$rel))) {
            return null;
        }

        return $rel;
    }

    private function cnicImagesFor(EdtParticipant $p): array
    {
        $none = ['front' => null, 'back' => null, 'front_path' => null, 'back_path' => null];

        $psc = $this->pscContaining($p->cnic_no);
        if (! $psc || EdtParticipant::makeCnicKey($psc->cnic_no) !== EdtParticipant::makeCnicKey($p->cnic_no)) {
            return $none;
        }

        $out = $none;
        foreach (['front' => self::PSC_CNIC_FRONT, 'back' => self::PSC_CNIC_BACK] as $side => $column) {
            $rel = $this->pscImageRel($psc->{$column});
            if ($rel) {
                $out[$side] = asset(self::PSC_IMAGE_DIR.'/'.implode('/', array_map('rawurlencode', explode('/', $rel))));
                $out[$side.'_path'] = public_path(self::PSC_IMAGE_DIR.'/'.$rel);
            }
        }

        return $out;
    }




    /** Is this CNIC (or, failing that, this name) part of the given PSC household? */
    private function inHousehold(Psc $psc, ?string $cnic, ?string $name = null): bool
    {
        $key = EdtParticipant::makeCnicKey($cnic);

        if ($key !== null) {
            return EdtParticipant::makeCnicKey($psc->cnic_no) === $key
                || PscMember::where('psc_id', $psc->id)
                    ->whereRaw("regexp_replace(member_cnic, '[^0-9]', '', 'g') = ?", [$key])
                    ->exists();
        }

        // ODK rows only carry the nominee's name, so fall back to a name match
        $name = mb_strtolower(trim((string) $name));
        if ($name === '') {
            return false;
        }

        return PscMember::where('psc_id', $psc->id)
            ->whereRaw('lower(trim(member_name)) = ?', [$name])
            ->exists();
    }

    /** Manual add/edit rules. Returns an error message, or null when OK. */
    private function rosterRuleError(array $v, ?EdtParticipant $existing = null): ?string
    {
        $cnicChanged = ! $existing
            || EdtParticipant::makeCnicKey($v['cnic_no']) !== $existing->cnic_key;
        $nomineeChanged = ! $existing
            || EdtParticipant::makeCnicKey($v['nominee_cnic'] ?? null) !== EdtParticipant::makeCnicKey($existing->nominee_cnic)
            || ($v['participant_status'] ?? null) !== $existing->participant_status;

        // Unchanged CNICs are not re-checked, so old rows can still be edited (contact, trade...)
        if (! $cnicChanged && ! $nomineeChanged) {
            return null;
        }

        $psc = $this->pscContaining($v['cnic_no']);
        if (! $psc) {
            return 'This CNIC is not in any approved PSC record.';
        }

        if (($v['participant_status'] ?? null) === 'Nominee' && empty($v['nominee_cnic'])) {
            return 'Nominee CNIC is required when the participant attends as Nominee.';
        }

        if (! empty($v['nominee_cnic']) && ! $this->inHousehold($psc, $v['nominee_cnic'])) {
            return 'The nominee must be a member of the same family in the PSC roster.';
        }

        return null;
    }

    /** Warnings for one roster row: [['text' => ..., 'url' => ...|null], ...] */
    private function pscWarnings(EdtParticipant $p): array
    {
        $psc = $this->pscContaining($p->cnic_no);

        if (! $psc) {
            $any = $this->pscContaining($p->cnic_no, false);

            return [$any
                ? ['text' => 'CNIC is in a PSC that is '.str_replace('_', ' ', $any->status).' (not approved)', 'url' => url('/psc/'.$any->id)]
                : ['text' => 'CNIC not found in any PSC roster', 'url' => null]];
        }

        $out = [];
        $isNominee = strtolower((string) $p->participant_status) === 'nominee';

        if ($p->nominee_cnic || $p->nominee_name) {
            if (! $this->inHousehold($psc, $p->nominee_cnic, $p->nominee_name)) {
                $out[] = [
                    'text' => 'Nominee is not in this family\'s PSC roster'.($p->nominee_cnic ? '' : ' (matched by name only)'),
                    'url' => url('/psc/'.$psc->id),
                ];
            }
        } elseif ($isNominee) {
            $out[] = ['text' => 'Attends as Nominee but no nominee details recorded', 'url' => url('/psc/'.$psc->id)];
        }

        return $out;
    }

    /** Loads the training, checks access and the right to edit. Returns [Edt|null, error response|null]. */
    private function rosterEditable($id): array
    {
        $user = Auth::user();
        $edt = Edt::findOrFail($id);
        $this->authorizeRecord($user, $edt);

        if (! $this->abilities($user, $edt)['edit']) {
            return [null, response()->json([
                'success' => false,
                'message' => 'You cannot change the roster of this record in its current status.',
            ], 403)];
        }

        return [$edt, null];
    }

    public function storeParticipant(Request $request, $id)
    {
        [$edt, $error] = $this->rosterEditable($id);
        if ($error) {
            return $error;
        }

        $validated = $request->validate($this->participantRules());

        if ($this->cnicTaken($validated['cnic_no'])) {
            return response()->json(['success' => false, 'message' => 'This CNIC already exists in an EDT roster.'], 422);
        }

        if ($msg = $this->rosterRuleError($validated)) {
            return response()->json(['success' => false, 'message' => $msg], 422);
        }

        EdtParticipant::create($validated + [
            'edt_id' => $edt->id,
            'member_uid' => (string) Str::uuid(),
            'source' => 'manual',
        ]);

        return response()->json(['success' => true, 'message' => 'Participant added successfully']);
    }

    public function updateParticipant(Request $request, $id, $participantId)
    {
        [$edt, $error] = $this->rosterEditable($id);
        if ($error) {
            return $error;
        }

        $participant = EdtParticipant::where('edt_id', $edt->id)->findOrFail($participantId);
        $validated = $request->validate($this->participantRules());

        // Only check for a clash when the CNIC itself changes
        if (EdtParticipant::makeCnicKey($validated['cnic_no']) !== $participant->cnic_key
            && $this->cnicTaken($validated['cnic_no'], $participant->id)) {
            return response()->json(['success' => false, 'message' => 'This CNIC already exists in an EDT roster.'], 422);
        }

        if ($msg = $this->rosterRuleError($validated, $participant)) {
            return response()->json(['success' => false, 'message' => $msg], 422);
        }

        $participant->update($validated);

        return response()->json(['success' => true, 'message' => 'Participant updated successfully']);
    }

    public function destroyParticipant($id, $participantId)
    {
        [$edt, $error] = $this->rosterEditable($id);
        if ($error) {
            return $error;
        }

        // Soft delete: sync recognises the entry and does not import it again
        EdtParticipant::where('edt_id', $edt->id)->findOrFail($participantId)->delete();

        return response()->json(['success' => true, 'message' => 'Participant deleted successfully']);
    }

    // ======================================================================
    // Status flow: forwarded -> approved | under_review ; under_review -> forwarded
    // ======================================================================

    public function forward(Request $request, $id)
    {
        return $this->transition($request, $id, 'forwarded', 'forward', false, 'Record forwarded successfully');
    }

    public function underReview(Request $request, $id)
    {
        return $this->transition($request, $id, 'under_review', 'send_to_review', true, 'Record sent to under review');
    }

    public function approve(Request $request, $id)
    {
        return $this->transition($request, $id, 'approved', 'approve', false, 'Record approved successfully');
    }

    private function transition(Request $request, $id, string $to, string $ability, bool $commentRequired, string $okMessage)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'comments' => [$commentRequired ? 'required' : 'nullable', 'string', 'max:1000'],
        ]);

        return DB::transaction(function () use ($user, $id, $to, $ability, $okMessage, $validated) {
            // Lock the row so two users cannot act on the same record at once
            $edt = Edt::lockForUpdate()->findOrFail($id);
            $this->authorizeRecord($user, $edt);

            if (! $this->abilities($user, $edt)[$ability]) {
                return response()->json([
                    'success' => false,
                    'message' => 'This action is not allowed for this record\'s current status or your role.',
                ], 403);
            }

            $edt->status = $to;
            $edt->save();

            EdtStatus::create([
                'edt_id' => $edt->id,
                'status' => $to,
                'comments' => $validated['comments'] ?? null,
                'user_id' => $user->id,
            ]);

            return response()->json(['success' => true, 'message' => $okMessage]);
        });
    }

    // ======================================================================
    // Access control
    // ======================================================================

    private function isHeadOffice($user): bool
    {
        return $user->hasAnyRole(self::HEAD_OFFICE_ROLES);
    }

    private function isDistrictUser($user): bool
    {
        return $user->hasAnyRole(self::DISTRICT_ROLES);
    }

    private function hasModuleAccess($user): bool
    {
        return $this->isHeadOffice($user) || $this->isDistrictUser($user);
    }

    /** Head office/admin: all records. District staff/DPC: their district only. Anyone else: nothing. */
    private function scopedQuery($user)
    {
        $query = Edt::query();

        if ($this->isHeadOffice($user)) {
            return $query;
        }

        if ($this->isDistrictUser($user) && $user->district_id) {
            return $query->where('district_id', $user->district_id);
        }

        return $query->whereRaw('1 = 0');
    }

    private function inScope($user, Edt $edt): bool
    {
        if ($this->isHeadOffice($user)) {
            return true;
        }

        return $this->isDistrictUser($user)
            && $user->district_id
            && (string) $user->district_id === (string) $edt->district_id;
    }

    private function authorizeRecord($user, Edt $edt): void
    {
        abort_unless($this->inScope($user, $edt), 403, 'You do not have access to this record.');
    }

    /** Single source of truth for what the user may do with this record (used by the Blade view and every endpoint). */
    private function abilities($user, Edt $edt): array
    {
        $head = $this->isHeadOffice($user);
        $district = $this->isDistrictUser($user) && $this->inScope($user, $edt);
        $canEditPermission = $user->can('edt-edit');

        return [
            'approve' => $head && $edt->status === 'forwarded',
            'send_to_review' => $head && $edt->status === 'forwarded',
            'forward' => ($district || $head) && $edt->status === 'under_review',
            'edit' => $canEditPermission && (
                ($head && in_array($edt->status, ['forwarded', 'under_review'], true))
                || ($district && $edt->status === 'under_review')
            ),
            'is_head_office' => $head,
        ];
    }

    // ======================================================================
    // Helpers
    // ======================================================================

    /** First non-empty value among XPath candidates. */
    private function xp(SimpleXMLElement $xml, array $paths): ?string
    {
        foreach ($paths as $path) {
            $found = $xml->xpath($path);
            if (! $found) {
                continue;
            }
            foreach ($found as $node) {
                $value = $this->clean((string) $node);
                if ($value !== null) {
                    return $value;
                }
            }
        }

        return null;
    }

    /** First non-empty value among tag candidates (case-insensitive), searched inside one node. */
    private function tag(SimpleXMLElement $node, array $tags): ?string
    {
        $lc = "translate(local-name(),'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')";

        foreach ($tags as $tag) {
            $found = $node->xpath('.//*['.$lc."='".strtolower($tag)."']");
            if (! $found) {
                continue;
            }
            foreach ($found as $item) {
                $value = $this->clean((string) $item);
                if ($value !== null) {
                    return $value;
                }
            }
        }

        return null;
    }

    private function fileName($value): ?string
    {
        $value = $this->clean($value);

        return $value === null ? null : basename(str_replace('\\', '/', $value));
    }

    private function clean($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim(html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return ($value === '' || $value === '?') ? null : mb_substr($value, 0, 255);
    }

    private function phone(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/[\s\-]/', '', $value);

        // Some numbers arrive without the leading 0 (3327698195 -> 03327698195)
        if (preg_match('/^3\d{9}$/', $digits)) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    private function date(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Returns [local Location id|null, name|null]. The form sends a Location id (e.g. 5) or a name. */
    private function resolveLocation(?string $raw, string $level): array
    {
        if ($raw === null) {
            return [null, null];
        }

        $key = $level.'|'.$raw;
        if (isset($this->locationCache[$key])) {
            return $this->locationCache[$key];
        }

        $id = null;
        $name = null;

        if (is_numeric($raw)) {
            $local = Location::find((int) $raw);
            if ($local) {
                $id = (int) $local->id;
                $name = $local->name;
            }
        } else {
            $name = $raw;
            $found = Location::where('name', $raw)->whereIn('type', self::LOCATION_TYPES[$level])->value('id');
            $id = $found ? (int) $found : null;
        }

        return $this->locationCache[$key] = [$id, $name];
    }
}