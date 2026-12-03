<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Convert created_by and approved_by to varchar to store UUIDs, and drop uc_id/village_id
        // Use raw SQL for Postgres to preserve values
        DB::beginTransaction();
        try {
            // Only run alter if table exists
            if (Schema::hasTable('social_engagements')) {
                // Convert created_by
                try {
                    DB::statement("ALTER TABLE social_engagements ALTER COLUMN created_by TYPE varchar USING created_by::text;");
                } catch (\Exception $e) {
                    // ignore if already varchar or conversion fails
                }

                try {
                    DB::statement("ALTER TABLE social_engagements ALTER COLUMN approved_by TYPE varchar USING approved_by::text;");
                } catch (\Exception $e) {
                    // ignore
                }

                // Drop uc_id and village_id if present
                if (Schema::hasColumn('social_engagements', 'uc_id')) {
                    Schema::table('social_engagements', function (Blueprint $table) {
                        $table->dropColumn('uc_id');
                    });
                }

                if (Schema::hasColumn('social_engagements', 'village_id')) {
                    Schema::table('social_engagements', function (Blueprint $table) {
                        $table->dropColumn('village_id');
                    });
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function down(): void
    {
        // Attempt to revert created_by/approved_by to bigint (best-effort) and re-create columns
        DB::beginTransaction();
        try {
            if (Schema::hasTable('social_engagements')) {
                // Try to convert back to bigint if numeric
                try {
                    DB::statement("ALTER TABLE social_engagements ALTER COLUMN created_by TYPE bigint USING (NULLIF(created_by, '')::bigint);");
                } catch (\Exception $e) {
                    // ignore
                }
                try {
                    DB::statement("ALTER TABLE social_engagements ALTER COLUMN approved_by TYPE bigint USING (NULLIF(approved_by, '')::bigint);");
                } catch (\Exception $e) {
                    // ignore
                }

                if (!Schema::hasColumn('social_engagements', 'uc_id')) {
                    Schema::table('social_engagements', function (Blueprint $table) {
                        $table->string('uc_id')->nullable();
                    });
                }

                if (!Schema::hasColumn('social_engagements', 'village_id')) {
                    Schema::table('social_engagements', function (Blueprint $table) {
                        $table->string('village_id')->nullable();
                    });
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
};
