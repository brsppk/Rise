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
        Schema::create('igg', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('lip_id')->nullable();
            
            // Location identifiers
            $table->string('district_id');
            $table->string('tehsil_id');
            $table->string('uc_id');
            $table->string('village_id');
            
            // Beneficiary details
            $table->string('beneficiary_name');
            $table->string('contact_no')->nullable();
            $table->string('cnic')->unique();
            
            // UUID fields that can be null
            $table->uuid('hh_id')->nullable();
            $table->uuid('roster_id')->nullable();
            
            // Other fields
            $table->string('poverty_category');
            $table->string('preferred_trade_enterprise');
            $table->string('account_opening_status');
            $table->string('account_opening_date')->nullable();
            $table->string('account_no');
            $table->decimal('amount', 15, 2);
            
            // Images (5 image paths)
            $table->string('image_1')->nullable();
            $table->string('image_2')->nullable();
            $table->string('image_3')->nullable();
            $table->string('image_4')->nullable();
            $table->string('image_5')->nullable();
            
            // Date field
            $table->date('entry_date')->nullable();
            
            $table->timestamps();
            
            // Optional: Add indexes for better performance
            $table->index('district_id');
            $table->index('tehsil_id');
            $table->index('uc_id');
            $table->index('village_id');
            $table->index('cnic');
            $table->index('hh_id');
            $table->index('roster_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('igg');
    }
};