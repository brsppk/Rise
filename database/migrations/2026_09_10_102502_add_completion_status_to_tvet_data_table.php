<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tvet_data', function (Blueprint $table) {
            // Tracks post-approval training progress, independent of the
            // forwarded/under_review/approved/rejected workflow status.
            // Only meaningful once status = 'approved'.
            $table->string('completion_status')->default('not_started')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('tvet_data', function (Blueprint $table) {
            $table->dropColumn('completion_status');
        });
    }
};