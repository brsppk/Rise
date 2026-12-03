<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('psc_members', function (Blueprint $table) {
            $table->string('comment')->nullable()->after('school_not_going_child');
            $table->uuid('created_by')->nullable()->after('comment')->index();
        });
    }

    public function down(): void
    {
        Schema::table('psc_members', function (Blueprint $table) {
            $table->dropColumn(['comment', 'created_by']);
        });
    }
};
