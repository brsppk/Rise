<?php
// database/migrations/xxxx_xx_xx_000001_create_pscs_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pscs', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Unique key from ODK
            $table->string('instance_id')->unique()->nullable();

            $table->string('hhid')->unique()->nullable()->after('id');

            // Original ODK fields
            $table->string('project_id')->nullable();
            $table->string('project_name')->nullable();
            $table->string('form_id')->nullable();
            $table->string('submission_id')->nullable();
            $table->timestamp('submitted_at')->nullable();

            // Location IDs (store IDs, fetch names from location table)
            $table->unsignedBigInteger('district_id')->nullable();
            $table->unsignedBigInteger('tehsil_id')->nullable();
            $table->unsignedBigInteger('uc_id')->nullable();
            $table->unsignedBigInteger('village_id')->nullable();

            // Store location names as backup
            $table->string('district_name')->nullable();
            $table->string('tehsil_name')->nullable();
            $table->string('uc_name')->nullable();
            $table->string('village_name')->nullable();

            // Geo Location
            $table->string('geo_location')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();

            // Beneficiary data
            $table->string('cnic_no')->nullable();
            $table->string('cnic_front')->nullable();
            $table->string('cnic_back')->nullable();
            $table->string('consent_form')->nullable();
            $table->string('beneficiary_name')->nullable();
            $table->string('contact_no')->nullable();
            $table->text('justification')->nullable();
            $table->string('wealth_ranking')->nullable();

            // Family demographics
            $table->integer('total_members')->nullable();
            $table->integer('males')->nullable();
            $table->integer('females')->nullable();
            $table->integer('disables')->nullable();
            $table->integer('ills')->nullable();
            $table->integer('dependents')->nullable();
            $table->integer('school_going_children')->nullable();
            $table->integer('school_not_going_children')->nullable();

            // Head of family
            $table->string('head_education')->nullable();
            $table->string('head_nic')->nullable();

            // Housing
            $table->string('occupancy_status')->nullable();
            $table->string('wall_material')->nullable();
            $table->string('other_wall_material')->nullable();
            $table->string('roof_material')->nullable();
            $table->string('other_roof_material')->nullable();
            $table->integer('rooms')->nullable();
            $table->string('cooking_fuel')->nullable();
            $table->string('other_cooking_fuel')->nullable();
            $table->string('toilet_type')->nullable();
            $table->string('water_source')->nullable();
            $table->string('other_water_source')->nullable();

            // Utilities
            $table->boolean('electricity_connection')->default(false);
            $table->boolean('electricity_bill_paid')->default(false);
            $table->boolean('gas_connection')->default(false);
            $table->boolean('ptcl_connection')->default(false);

            // Livestock
            $table->text('livestock_raw')->nullable();
            $table->integer('buffalo_count')->default(0);
            $table->integer('cow_count')->default(0);
            $table->integer('goat_count')->default(0);
            $table->integer('horse_count')->default(0);
            $table->integer('camel_count')->default(0);

            // Agriculture
            $table->boolean('own_agriculture_land')->default(false);
            $table->decimal('land_area', 12, 2)->nullable();
            $table->string('land_unit')->nullable();
            $table->boolean('operate_land')->default(false);
            $table->decimal('operated_land_area', 12, 2)->nullable();
            $table->string('operated_land_unit')->nullable();

            // Assets
            $table->text('assets_raw')->nullable();
            $table->boolean('has_refrigerator')->default(false);
            $table->boolean('has_ac')->default(false);
            $table->boolean('has_washing_machine')->default(false);
            $table->boolean('has_car')->default(false);
            $table->boolean('has_microwave')->default(false);
            $table->boolean('has_cooking_stove')->default(false);
            $table->boolean('has_fan')->default(false);
            $table->boolean('has_freezer')->default(false);
            $table->boolean('has_generator')->default(false);
            $table->boolean('has_geyser')->default(false);
            $table->boolean('has_heater')->default(false);
            $table->boolean('has_internet')->default(false);
            $table->boolean('has_mobile_phone')->default(false);
            $table->boolean('has_motorcycle')->default(false);
            $table->boolean('has_computer')->default(false);
            $table->boolean('has_sewing_machine')->default(false);
            $table->boolean('has_tractor')->default(false);
            $table->boolean('has_tv')->default(false);
            $table->boolean('has_vcr_dvd')->default(false);
            $table->boolean('has_cart')->default(false);
            $table->boolean('has_air_cooler')->default(false);

            // Economic
            $table->string('loan_source')->nullable();
            $table->string('other_loan_source')->nullable();
            $table->string('govt_assistance')->nullable();
            $table->string('migration')->nullable();
            $table->string('infant_death')->nullable();
            $table->string('dispute_resolution')->nullable();
            $table->string('other_dispute_resolution')->nullable();

            // Survey
            $table->string('respondent')->nullable();
            $table->string('final_result')->nullable();

            // Status (CRITICAL - added this)
            $table->enum('status', ['forwarded', 'under_review', 'approved'])->default('forwarded');

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('status');
            $table->index('instance_id');
            $table->index('cnic_no');
            $table->index('district_id');
            $table->index('submission_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pscs');
    }
};
