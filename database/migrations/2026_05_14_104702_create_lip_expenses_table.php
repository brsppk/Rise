<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('lip_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lip_data_id')->constrained('lip_data')->cascadeOnDelete();
            $table->string('description');
            $table->decimal('monthly_avg', 12, 2);
            $table->decimal('yearly_avg', 12, 2);
            $table->timestamps();
            
            $table->index('lip_data_id');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('lip_expenses');
    }
};