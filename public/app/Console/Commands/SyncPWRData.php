<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\PWRData;

class SyncPWRData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pwr:sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync only new PWR data from ODK database to local database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        set_time_limit(900); // 15 minutes (15 * 60 = 900 seconds)
        
          $this->info('Starting PWR data sync...');

        // Get existing unique keys from local database
        $existingKeys = PWRData::pluck('unique_key')->toArray();
        $this->info('Existing records: ' . count($existingKeys));

        // Fetch only new data from ODK database
        $odkData = DB::connection('pgsql_odk')
            ->table('RISE_PWR')
            ->orderBy('submitted_at', 'desc')
            ->get();

        $this->info('Total records in ODK: ' . $odkData->count());

        $newRecords = 0;
        $skippedRecords = 0;

        foreach ($odkData as $item) {
            // Check if record already exists by unique key
            if (in_array($item->key, $existingKeys)) {
                $skippedRecords++;
                continue;
            }

            // Create new record
            PWRData::create([
                'unique_key' => $item->key,
                'project_id' => $item->project_id ?? null,
                'project_name' => $item->project_name ?? null,
                'form_id' => $item->form_id ?? null,
                'submission_id' => $item->submission_id ?? null,
                'submitted_at' => $item->submitted_at ?? null,
                'district_id' => $item->district ?? null,
                'tehsil_id' => $item->tehsil ?? null,
                'uc_id' => $item->uc ?? null,
                'village_id' => $item->village ?? null,
                'household_name' => $item->household_name ?? null,
                'contact_no' => $item->contact_no ?? null,
                'cnic' => $item->cnic ?? null,
                'justification' => $item->justification ?? null,
                'wealth_ranking' => $item->wealth_ranking ?? null,
                'enumerator_name' => $item->enumerator_name ?? null,
                'designation' => $item->designation ?? null,
                'collection_date' => $item->collection_date ?? null,
                'meeting_picture' => $item->meeting_picture ?? null,
                'form_picture' => $item->form_picture ?? null,
                'parent_key' => $item->parent_key ?? null,
                'idx' => $item->idx ?? null,
                'status' => 'pending',
            ]);

            $newRecords++;
        }

        $this->info("Sync completed: {$newRecords} new records added, {$skippedRecords} skipped (already exist)");

        return Command::SUCCESS;
    }
}
