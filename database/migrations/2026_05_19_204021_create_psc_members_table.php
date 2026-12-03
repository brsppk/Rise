<?php
// database/migrations/2026_01_01_000002_create_psc_members_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('psc_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('psc_id')->nullable()->index();
            $table->string('submission_id')->nullable()->index();
            $table->string('instance_id')->nullable()->index();
            $table->string('beneficiary_name')->nullable();
            $table->integer('member_no')->nullable();
            $table->string('member_key')->nullable()->unique();

            // Member Details
            $table->string('member_id')->nullable();
            $table->string('member_type')->nullable();
            $table->string('head_flag')->nullable();
            $table->string('member_name')->nullable()->index();
            $table->string('member_cnic')->nullable();
	    $table->date('cnic_expiry')->nullable();
            $table->string('relationship')->nullable();
            $table->string('gender')->nullable()->index();
            $table->integer('age')->nullable();
            $table->date('dob')->nullable();
            $table->string('disability')->nullable();
            $table->string('disease')->nullable();
            $table->string('schooling')->nullable();
            $table->string('edu_level')->nullable();

            // Flags
            $table->boolean('male_flag')->default(false);
            $table->boolean('female_flag')->default(false);
            $table->boolean('dependent_flag')->default(false);
            $table->boolean('school_not_going_child')->default(false);

            $table->timestamps();
            $table->softDeletes();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('psc_members');
    }
};
