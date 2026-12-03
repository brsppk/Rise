<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One ODK submission = one training (edts) with a roster of participants (edt_participants).
 * Replaces the first version of the tables, which stored only the first roster member per submission.
 * WARNING: drops existing EDT data (test data only) - everything is re-imported by Sync.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('edt_statuses');
        Schema::dropIfExists('edt_participants');
        Schema::dropIfExists('edts');

        Schema::create('edts', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('instance_id')->unique();
            $table->string('submission_id')->nullable()->index();
            $table->string('project_id')->nullable();
            $table->string('form_id')->nullable();
            $table->timestamp('submitted_at')->nullable();

            foreach (['district', 'tehsil', 'uc', 'village'] as $level) {
                $table->unsignedBigInteger("{$level}_id")->nullable()->index();
                $table->string("{$level}_name")->nullable();
            }
            $table->string('geo_location')->nullable();

            $table->date('training_start_date')->nullable();
            $table->date('training_end_date')->nullable();
            $table->string('training_venue')->nullable();
            $table->unsignedInteger('participant_count')->nullable(); // count entered on the form

            $table->string('ecrp_name')->nullable();
            $table->string('ecrp_contact_no', 30)->nullable();

            // File names exactly as ODK stores them; the files live in public/edt_files
            $table->string('attendance_sheet_1')->nullable();
            $table->string('attendance_sheet_2')->nullable();
            $table->string('session_photo_1')->nullable();
            $table->string('session_photo_2')->nullable();
            $table->string('session_photo_3')->nullable();
            $table->string('session_report_1')->nullable();
            $table->string('session_report_2')->nullable();

            $table->string('status', 20)->default('forwarded')->index();

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('edt_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('edt_id')->constrained('edts')->cascadeOnDelete();
            $table->unsignedInteger('member_no')->nullable();
            $table->string('member_uid')->unique();         // roster member UID (the ODK "ID" field): ONE training per UID
            $table->string('participant_name')->nullable();
            $table->string('cnic_no', 20)->nullable()->index();
            $table->string('category')->nullable();          // e.g. "PSC Roster"
            $table->string('participant_status')->nullable(); // Self / Nominee
            $table->string('contact_no', 30)->nullable();
            $table->string('trade')->nullable();
            $table->string('nominee_name')->nullable();
            $table->string('nominee_cnic', 20)->nullable();
            $table->string('nominee_contact_no', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('edt_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('edt_id')->constrained('edts')->cascadeOnDelete();
            $table->string('status', 20);
            $table->text('comments')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edt_statuses');
        Schema::dropIfExists('edt_participants');
        Schema::dropIfExists('edts');
    }
};
