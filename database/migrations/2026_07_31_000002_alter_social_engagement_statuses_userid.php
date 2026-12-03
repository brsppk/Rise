<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('social_engagement_statuses')) {
            return;
        }

        DB::beginTransaction();
        try {
            // Alter user_id to varchar to accept UUIDs
            try {
                DB::statement("ALTER TABLE social_engagement_statuses ALTER COLUMN user_id TYPE varchar USING user_id::text;");
            } catch (\Exception $e) {
                // ignore if already varchar
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('social_engagement_statuses')) {
            return;
        }

        DB::beginTransaction();
        try {
            try {
                DB::statement("ALTER TABLE social_engagement_statuses ALTER COLUMN user_id TYPE bigint USING (NULLIF(user_id, '')::bigint);");
            } catch (\Exception $e) {
                // ignore
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
};
