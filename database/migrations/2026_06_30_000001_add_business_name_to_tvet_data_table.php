<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tvet_data', 'business_name')) {
            Schema::table('tvet_data', function (Blueprint $table) {
                $table->string('business_name')->nullable()->after('expected_monthly_income');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tvet_data', 'business_name')) {
            Schema::table('tvet_data', function (Blueprint $table) {
                $table->dropColumn('business_name');
            });
        }
    }
};
