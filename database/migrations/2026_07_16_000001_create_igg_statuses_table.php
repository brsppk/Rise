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
        Schema::create('igg_statuses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('igg_id');
            $table->string('status');
            $table->text('comments')->nullable();
            $table->uuid('user_id');
            $table->timestamps();
            
            $table->foreign('igg_id')->references('id')->on('igg')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index('igg_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('igg_statuses');
    }
};
