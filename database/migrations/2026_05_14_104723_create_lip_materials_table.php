<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('lip_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lip_data_id')->constrained('lip_data')->cascadeOnDelete();
            $table->integer('item_no');
            $table->string('name_detail');
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_cost', 12, 2);
            $table->timestamps();
            
            $table->index('lip_data_id');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('lip_materials');
    }
};