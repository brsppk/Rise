<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pwr_data', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Unique key from ODK
            $table->string('unique_key')->unique();

              // Original ODK fields
            $table->integer('project_id')->nullable();
            $table->string('project_name')->nullable();
            $table->integer('form_id')->nullable();
            $table->integer('submission_id')->nullable();
            $table->timestamp('submitted_at')->nullable();

            // Location IDs (only store IDs, fetch names from location table)
            $table->integer('district_id')->nullable();
            $table->integer('tehsil_id')->nullable();
            $table->integer('uc_id')->nullable();
            $table->integer('village_id')->nullable();

            // Household data
            $table->string('household_name')->nullable();
            $table->string('contact_no')->nullable();
            $table->string('cnic')->nullable();
            $table->text('justification')->nullable();
            $table->string('wealth_ranking')->nullable();

            // Enumerator data
            $table->string('enumerator_name')->nullable();
            $table->string('designation')->nullable();
            $table->date('collection_date')->nullable();

            // Media
            $table->string('meeting_picture')->nullable();
            $table->string('form_picture')->nullable();

            // Keys
            $table->string('parent_key')->nullable();
            $table->integer('idx')->nullable();

            // Status
            $table->enum('status', ['pending', 'forwarded', 'under_review', 'approved'])->default('pending');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pwr_data');
    }
};
