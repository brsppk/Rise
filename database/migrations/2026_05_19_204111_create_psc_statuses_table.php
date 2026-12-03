<?php
// database/migrations/xxxx_xx_xx_000003_create_psc_statuses_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('psc_statuses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('psc_id')->nullable()->index();
            $table->string('status')->nullable(); // forwarded, under_review, approved
            $table->text('comments')->nullable();
            $table->foreignUuid('user_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('psc_statuses');
    }
};
