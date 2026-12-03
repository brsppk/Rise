<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            $table->uuid('nfr_id')->nullable()->after('approved_at');
            $table->timestamp('nfr_included_at')->nullable()->after('nfr_id');
            $table->index('nfr_id');
            $table->foreign('nfr_id')->references('id')->on('igg_nfrs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            $table->dropForeign(['nfr_id']);
            $table->dropColumn(['nfr_id', 'nfr_included_at']);
        });
    }
};