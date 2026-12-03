<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('lip_data', function (Blueprint $table) {
            $table->id();
            
            // System fields
            $table->string('lip_number')->unique();
            $table->date('entry_date');
            
            // PWR data (auto-filled from CNIC search)
            $table->string('cnic', 20)->index('lip_data_cnic_idx');
            $table->string('full_name'); // from pwr_data.household_name
            $table->string('contact_no')->nullable();
            
            // Manually entered fields
            $table->integer('age')->nullable();
            $table->enum('gender', ['male', 'female'])->nullable();
            
            // Business details
            $table->string('business_name')->nullable();
            $table->boolean('business_exists')->default(false);
            $table->date('business_start_date')->nullable();
            $table->decimal('current_investment', 12, 2)->nullable();
            
            // Education & Work
            $table->string('education')->nullable();
            $table->string('who_will_work')->nullable(); // self/husband/son/daughter/sister/brother/father
            $table->text('previous_experience')->nullable();
            
            // Area Organizations
            $table->string('muhalla_tanzeem')->nullable();
            $table->string('dehi_tanzeem')->nullable();
            
            // PEC data (placeholder fields)
            $table->string('family_number')->nullable();
            $table->decimal('poverty_score', 8, 2)->nullable();
            $table->integer('total_members')->nullable();
            $table->integer('male_members')->nullable();
            $table->integer('female_members')->nullable();
            $table->integer('working_age_members')->nullable();
            
            // Financial Summary
            $table->decimal('current_income_total', 12, 2)->nullable();
            $table->decimal('own_capital', 12, 2)->nullable();
            $table->decimal('expected_income', 12, 2)->nullable();
            $table->decimal('total_income', 12, 2)->nullable();
            $table->decimal('total_expenses', 12, 2)->nullable();
            
            // Beneficiary
            $table->string('beneficiary_name')->nullable();
            
            // Status workflow
            $table->enum('status', ['draft', 'forwarded', 'pending', 'under_review', 'approved', 'rejected'])->default('draft');
            $table->text('rejection_reason')->nullable();
            
            // Foreign keys
            $table->foreignUuid('pwr_data_id')->nullable()->constrained('pwr_data')->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('tehsil_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('uc_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('village_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignUuid('created_by')->constrained('users');
            $table->foreignUuid('approved_by')->nullable()->constrained('users');
            
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['status', 'created_at']);
            $table->index('cnic');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('lip_data');
    }
};