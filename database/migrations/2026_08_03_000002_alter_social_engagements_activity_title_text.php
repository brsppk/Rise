<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Use raw statement to alter column type in a DB-agnostic way for Postgres
        DB::statement("ALTER TABLE social_engagements ALTER COLUMN activity_title TYPE text;");
    }

    public function down()
    {
        DB::statement("ALTER TABLE social_engagements ALTER COLUMN activity_title TYPE varchar(255);");
    }
};
