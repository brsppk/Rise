<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tvet_trades', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Starter list only - clearly duplicate/junk values from the existing
        // free-text data ("Enim consequatur Ve", "web", near-duplicate spellings)
        // are intentionally left out. Add/edit the final list directly in the
        // tvet_trades table whenever it's ready - no code change needed for that.
        DB::table('tvet_trades')->insert([
            ['name' => 'Mobile Repairing', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Modern Web & App Development', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Professional Baking', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Professional Cooking', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Solar PV Installation', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Graphic Designing', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Digital Marketing', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Auto Electrician', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'E-Commerce', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Website and Application Designing', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Beautician Course and Parlor Management', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tvet_trades');
    }
};