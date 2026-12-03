<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Safe to drop: no NFR rows exist yet (every generate attempt failed)
        Schema::table('igg_nfrs', function (Blueprint $table) {
            $table->dropColumn(['generated_by', 'voided_by']);
        });

        Schema::table('igg_nfrs', function (Blueprint $table) {
            $table->uuid('generated_by')->nullable()->after('status');
            $table->uuid('voided_by')->nullable()->after('generated_at');
        });
    }

    public function down(): void
    {
        Schema::table('igg_nfrs', function (Blueprint $table) {
            $table->dropColumn(['generated_by', 'voided_by']);
        });

        Schema::table('igg_nfrs', function (Blueprint $table) {
            $table->unsignedBigInteger('generated_by')->nullable()->after('status');
            $table->unsignedBigInteger('voided_by')->nullable()->after('generated_at');
        });
    }
};