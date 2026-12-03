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
        if (Schema::hasTable('social_engagements') && !Schema::hasColumn('social_engagements', 'participants')) {
            Schema::table('social_engagements', function (Blueprint $table) {
                $table->json('participants')->nullable()->after('total_participants');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('social_engagements') && Schema::hasColumn('social_engagements', 'participants')) {
            Schema::table('social_engagements', function (Blueprint $table) {
                $table->dropColumn('participants');
            });
        }
    }
};
