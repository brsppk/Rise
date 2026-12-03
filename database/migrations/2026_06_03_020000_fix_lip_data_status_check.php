<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $driver = config('database.default');

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE lip_data DROP CONSTRAINT IF EXISTS lip_data_status_check');
            DB::statement("ALTER TABLE lip_data ADD CONSTRAINT lip_data_status_check CHECK (status IN ('draft', 'forwarded', 'pending', 'under_review', 'approved', 'rejected'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement('ALTER TABLE lip_data DROP CHECK IF EXISTS lip_data_status_check');
            DB::statement("ALTER TABLE lip_data ADD CONSTRAINT lip_data_status_check CHECK (status IN ('draft', 'forwarded', 'pending', 'under_review', 'approved', 'rejected'))");
        }
    }

    public function down()
    {
        $driver = config('database.default');

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE lip_data DROP CONSTRAINT IF EXISTS lip_data_status_check');
            DB::statement("ALTER TABLE lip_data ADD CONSTRAINT lip_data_status_check CHECK (status IN ('draft', 'pending', 'approved', 'rejected'))");
        } elseif (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement('ALTER TABLE lip_data DROP CHECK IF EXISTS lip_data_status_check');
            DB::statement("ALTER TABLE lip_data ADD CONSTRAINT lip_data_status_check CHECK (status IN ('draft', 'pending', 'approved', 'rejected'))");
        }
    }
};
