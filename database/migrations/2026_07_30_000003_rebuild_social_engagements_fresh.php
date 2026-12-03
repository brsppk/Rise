<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop old tables if they exist (for fresh rebuild)
        if (Schema::hasTable('social_engagement_statuses')) {
            Schema::dropIfExists('social_engagement_statuses');
        }
        if (Schema::hasTable('social_engagement_documents')) {
            Schema::dropIfExists('social_engagement_documents');
        }
        if (Schema::hasTable('social_engagements')) {
            Schema::dropIfExists('social_engagements');
        }

        Schema::create('social_engagements', function (Blueprint $table) {
            $table->id();
            $table->string('activity_title');
            $table->date('activity_date')->nullable();
            $table->string('event_level')->nullable();
            $table->string('event_type')->nullable();
            $table->string('district_id');
            $table->string('tehsil_id');
            $table->string('venue')->nullable();
            $table->integer('attendance_male')->nullable();
            $table->integer('attendance_female')->nullable();
            $table->integer('total_participants')->nullable();
            $table->string('status')->default('forwarded');
            $table->text('rejection_reason')->nullable();
            $table->string('created_by')->nullable();
            $table->string('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('social_engagement_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_engagement_id')->constrained('social_engagements')->cascadeOnDelete();
            $table->string('type');
            $table->string('original_name')->nullable();
            $table->string('file_path');
            $table->timestamps();
        });

        Schema::create('social_engagement_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_engagement_id')->constrained('social_engagements')->cascadeOnDelete();
            $table->string('status');
            $table->text('comments')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_engagement_statuses');
        Schema::dropIfExists('social_engagement_documents');
        Schema::dropIfExists('social_engagements');
    }
};
