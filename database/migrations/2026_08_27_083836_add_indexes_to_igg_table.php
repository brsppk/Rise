<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            $table->index('district_id', 'idx_igg_district');
            $table->index('tehsil_id', 'idx_igg_tehsil');
            $table->index('uc_id', 'idx_igg_uc');
            $table->index('cnic', 'idx_igg_cnic');
            $table->index('beneficiary_name', 'idx_igg_beneficiary_name');
            $table->index('poverty_category', 'idx_igg_poverty_category');
            $table->index('created_at', 'idx_igg_created_at');
        });
    }

    public function down(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            $table->dropIndex('idx_igg_district');
            $table->dropIndex('idx_igg_tehsil');
            $table->dropIndex('idx_igg_uc');
            $table->dropIndex('idx_igg_cnic');
            $table->dropIndex('idx_igg_beneficiary_name');
            $table->dropIndex('idx_igg_poverty_category');
            $table->dropIndex('idx_igg_created_at');
        });
    }
};