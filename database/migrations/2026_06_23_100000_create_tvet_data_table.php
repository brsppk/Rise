<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tvet_data', function (Blueprint $table) {
            $table->id();
            $table->string('tvet_number')->unique();
            $table->date('entry_date')->nullable();
            $table->string('full_name');
            $table->enum('sex', ['male', 'female'])->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('cnic')->nullable();
            $table->boolean('disability')->default(false);
            $table->string('education_level')->nullable();
            $table->string('training_trade')->nullable();
            $table->string('contact_no')->nullable();

            $table->enum('current_working_status', ['employed', 'self_employed', 'unemployed'])->nullable();
            $table->string('nature_of_work')->nullable();
            $table->decimal('current_monthly_income', 12, 2)->nullable();
            $table->enum('post_training_plan', ['employment', 'self_employment', 'business'])->nullable();
            $table->text('potential_employers')->nullable();
            $table->text('self_employment_supporter')->nullable();
            $table->string('self_employment_location')->nullable();
            $table->decimal('expected_monthly_income', 12, 2)->nullable();

            $table->boolean('completed_tvet_course')->default(false);
            $table->string('completed_tvet_organization')->nullable();
            $table->boolean('age_between_18_35')->default(false);
            $table->boolean('fitness')->default(false);
            $table->boolean('market_suitable')->default(false);
            $table->boolean('attend_full_duration')->default(false);
            $table->boolean('travel_training')->default(false);
            $table->text('livelihood_remarks')->nullable();

            $table->foreignId('district_id')->nullable()->constrained('locations');
            $table->foreignId('tehsil_id')->nullable()->constrained('locations');
            $table->foreignId('uc_id')->nullable()->constrained('locations');
            $table->foreignId('village_id')->nullable()->constrained('locations');

            $table->uuid('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->nullableOnDelete();
            $table->uuid('approved_by')->nullable();
            $table->foreign('approved_by')->references('id')->on('users')->nullableOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->enum('status', ['draft', 'forwarded', 'under_review', 'approved', 'rejected'])->default('forwarded');
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tvet_data');
    }
};
