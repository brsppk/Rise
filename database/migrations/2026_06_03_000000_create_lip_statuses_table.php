<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lip_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lip_data_id')->constrained('lip_data')->cascadeOnDelete();
            $table->string('status')->nullable(); // forwarded, pending, under_review, approved, rejected
            $table->text('comments')->nullable();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lip_statuses');
    }
};
