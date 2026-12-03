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
        Schema::table('social_engagements', function (Blueprint $table) {
            if (!Schema::hasColumn('social_engagements', 'event_type')) {
                $table->string('event_type')->nullable();
            }
            if (!Schema::hasColumn('social_engagements', 'event_level')) {
                $table->string('event_level')->nullable();
            }
            if (!Schema::hasColumn('social_engagements', 'attendance_male')) {
                $table->integer('attendance_male')->nullable();
            }
            if (!Schema::hasColumn('social_engagements', 'attendance_female')) {
                $table->integer('attendance_female')->nullable();
            }
            if (!Schema::hasColumn('social_engagements', 'total_participants')) {
                $table->integer('total_participants')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('social_engagements', function (Blueprint $table) {
            $table->dropColumn([
                'event_type',
                'event_level',
                'attendance_male',
                'attendance_female',
                'total_participants',
            ]);
        });
    }
};
