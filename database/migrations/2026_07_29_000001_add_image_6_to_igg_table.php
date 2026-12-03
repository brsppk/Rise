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
        Schema::table('igg', function (Blueprint $table) {
            if (!Schema::hasColumn('igg', 'image_6')) {
                $table->string('image_6')->nullable()->after('image_5');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            if (Schema::hasColumn('igg', 'image_6')) {
                $table->dropColumn('image_6');
            }
        });
    }
};
