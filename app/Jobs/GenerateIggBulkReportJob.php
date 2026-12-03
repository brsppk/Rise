<?php

namespace App\Jobs;

use App\Models\IGG;
use App\Models\IggBulkReport;
use App\Services\IggReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class GenerateIggBulkReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600;
    public $tries = 1;

    public function __construct(public int $bulkReportId)
    {
    }

    public function handle(IggReportService $service)
    {

    ini_set('memory_limit', '1024M');
    set_time_limit(0);

        $report = IggBulkReport::findOrFail($this->bulkReportId);
        $report->update(['status' => 'processing']);

        try {
            $filters = $report->filters ?? [];

            $needsHhidJoin = !empty($filters['hhid_from']) || !empty($filters['hhid_to']);

            $query = IGG::with([
                'district', 'tehsil', 'uc', 'village',
                'household', 'rosterMember', 'statuses.user'
            ]);

            if ($needsHhidJoin) {
                $query->select('igg.*')
                    ->leftJoin('pscs', 'pscs.id', '=', 'igg.hh_id');
            }

            if (!empty($filters['district_id'])) {
                $query->where('igg.district_id', $filters['district_id']);
            }
            if (!empty($filters['tehsil_id'])) {
                $query->where('igg.tehsil_id', $filters['tehsil_id']);
            }
            if (!empty($filters['uc_id'])) {
                $query->where('igg.uc_id', $filters['uc_id']);
            }
            if (!empty($filters['poverty_category'])) {
                $query->where('igg.poverty_category', $filters['poverty_category']);
            }
            if (!empty($filters['scoped_district_id'])) {
                $query->where('igg.district_id', $filters['scoped_district_id']);
            }


if (!empty($filters['scoped_district_id'])) {
    $query->where('igg.district_id', $filters['scoped_district_id']);
}

// Account Opened date range
if (!empty($filters['date_from'])) {
    $query->whereDate('igg.account_opening_date', '>=', $filters['date_from']);
}
if (!empty($filters['date_to'])) {
    $query->whereDate('igg.account_opening_date', '<=', $filters['date_to']);
}





            if (!empty($filters['hhid_from'])) {
                $query->whereRaw("pscs.hhid IS NOT NULL AND pscs.hhid != '' AND CAST(pscs.hhid AS INTEGER) >= ?", [(int) $filters['hhid_from']]);
            }
            if (!empty($filters['hhid_to'])) {
                $query->whereRaw("pscs.hhid IS NOT NULL AND pscs.hhid != '' AND CAST(pscs.hhid AS INTEGER) <= ?", [(int) $filters['hhid_to']]);
            }

            if ($needsHhidJoin) {
                $records = $query
                    ->orderByRaw("CASE WHEN pscs.hhid IS NULL OR pscs.hhid = '' THEN 1 ELSE 0 END")
                    ->orderByRaw('CAST(pscs.hhid AS INTEGER) ASC')
                    ->get();
            } else {
                $records = $query->orderBy('igg.created_at', 'desc')->get();
            }

            $report->update(['total_records' => $records->count()]);

            $merger = $service->makeMerger();
            $processed = 0;

            foreach ($records as $igg) {
                $service->appendIggToMerger($merger, $igg);
                $processed++;

                if ($processed % 10 === 0) {
                    $report->update(['processed_records' => $processed]);
                }
            }

            $report->update(['processed_records' => $processed]);

            $outputDir = 'igg-bulk-reports';
            Storage::disk('public')->makeDirectory($outputDir);
            $relativePath = $outputDir . '/bulk-report-' . $report->id . '-' . uniqid() . '.pdf';
            Storage::disk('public')->put($relativePath, $merger->Output('S'));

            $report->update([
                'status' => 'completed',
                'file_path' => $relativePath,
            ]);
        } catch (\Exception $e) {
            Log::error('IGG bulk report generation failed', [
                'bulk_report_id' => $this->bulkReportId,
                'error' => $e->getMessage(),
            ]);
            $report->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}