<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('lip_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lip_data_id')->constrained('lip_data')->cascadeOnDelete();
            $table->string('person_name');
            $table->string('source'); // Business/Job/Agriculture/etc
            $table->decimal('monthly_amount', 12, 2);
            $table->decimal('yearly_amount', 12, 2);
            $table->timestamps();
            
            $table->index('lip_data_id');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('lip_earnings');
    }
};