<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        $driver = config('database.default');

        if (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE lip_data MODIFY status VARCHAR(255) DEFAULT 'draft'");
        } elseif ($driver === 'pgsql') {
            DB::statement("ALTER TABLE lip_data ALTER COLUMN status TYPE VARCHAR(255) USING status::text");
        }
    }

    public function down()
    {
        $driver = config('database.default');

        if (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE lip_data MODIFY status ENUM('draft','forwarded','pending','under_review','approved','rejected') DEFAULT 'draft'");
        } elseif ($driver === 'pgsql') {
            DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'lip_data_status') THEN CREATE TYPE lip_data_status AS ENUM ('draft','forwarded','pending','under_review','approved','rejected'); END IF; END $$;");
            DB::statement("ALTER TABLE lip_data ALTER COLUMN status TYPE lip_data_status USING status::lip_data_status");
        }
    }
};
