<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tvet_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tvet_data_id')->constrained('tvet_data')->cascadeOnDelete();
            $table->string('type');
            $table->string('original_name');
            $table->string('file_path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tvet_documents');
    }
};
