<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every NFR generated so far was built from approved beneficiaries,
        // so the default 'approved' correctly back-fills existing rows.
        Schema::table('igg_nfrs', function (Blueprint $table) {
            $table->string('type', 20)->default('approved')->index();
        });

        // Existing igg.nfr_id / nfr_included_at keep meaning "approved NFR".
        // These two columns track the Procurement & Distribution NFR.
        Schema::table('igg', function (Blueprint $table) {
            $table->foreignUuid('procurement_nfr_id')
                ->nullable()
                ->index()
                ->constrained('igg_nfrs')
                ->nullOnDelete();
            $table->timestamp('procurement_nfr_included_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            $table->dropConstrainedForeignId('procurement_nfr_id');
            $table->dropColumn('procurement_nfr_included_at');
        });

        Schema::table('igg_nfrs', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
