<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('lip_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lip_data_id')->constrained('lip_data')->cascadeOnDelete();
            $table->string('name');
            $table->string('relation'); // self/husband/son/daughter/sister/brother/father
            $table->string('skill_name');
            $table->timestamps();
            
            $table->index('lip_data_id');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('lip_skills');
    }
};