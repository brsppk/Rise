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
    if (! Schema::hasColumn('edts', 'session_group_picture')) {
        Schema::table('edts', function (Blueprint $table) {
            $table->string('session_group_picture')->nullable()->after('session_photo_3');
        });
    }
}

public function down(): void
{
    if (Schema::hasColumn('edts', 'session_group_picture')) {
        Schema::table('edts', function (Blueprint $table) {
            $table->dropColumn('session_group_picture');
        });
    }

    }
        };
