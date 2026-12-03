<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edts', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // ODK identity. member_uid is the roster member's UID: ONE record per UID, enforced here.
            $table->string('member_uid')->unique();
            $table->string('instance_id')->nullable()->index();
            $table->string('submission_id')->nullable()->index();
            $table->string('project_id')->nullable();
            $table->string('project_name')->nullable();
            $table->string('form_id')->nullable();
            $table->timestamp('submitted_at')->nullable();

            // Location: resolved local Location ids + the names as received from ODK
            foreach (['district', 'tehsil', 'uc', 'village'] as $level) {
                $table->unsignedBigInteger("{$level}_id")->nullable()->index();
                $table->string("{$level}_name")->nullable();
            }
            $table->text('geo_location')->nullable();

            // Participant
            $table->string('participant_name')->nullable();
            $table->string('contact_no', 30)->nullable();
            $table->string('cnic_no', 20)->nullable()->index();
            $table->string('trade')->nullable();
            $table->string('attendee_type')->nullable();

            // Nominee
            $table->string('nominee_name')->nullable();
            $table->string('nominee_cnic', 20)->nullable();
            $table->string('nominee_contact_no', 30)->nullable();

            // Training
            $table->date('training_start_date')->nullable();
            $table->date('training_end_date')->nullable();
            $table->string('training_venue')->nullable();
            $table->unsignedInteger('total_participants')->nullable();

            // ECRP
            $table->string('ecrp_name')->nullable();
            $table->string('ecrp_contact_no', 30)->nullable();

            // Files (stored under public/edt_files). Filled only if the ODK view exposes them.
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
        Schema::dropIfExists('edts');
    }
};