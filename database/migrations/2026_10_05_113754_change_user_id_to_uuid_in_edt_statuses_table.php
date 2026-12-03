<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edt_statuses', function (Blueprint $table) {
            // drop old bigint column (existing values can't map to UUIDs anyway)
            $table->dropColumn('user_id'); // if it has an FK: $table->dropForeign(['user_id']); first
        });

        Schema::table('edt_statuses', function (Blueprint $table) {
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('edt_statuses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('edt_statuses', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable();
        });
    }
};