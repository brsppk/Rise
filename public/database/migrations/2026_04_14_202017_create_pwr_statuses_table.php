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
        Schema::create('pwr_statuses', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('pwr_id');
            $table->enum('status', ['pending', 'forwarded', 'under_review', 'approved']);
            $table->text('comments')->nullable();
            $table->uuid('user_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pwr_statuses');
    }
};
