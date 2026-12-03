<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            $table->string('preferred_trade_enterprise')->nullable()->change();
            $table->string('poverty_category')->nullable()->change();
            $table->string('account_no')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            $table->string('preferred_trade_enterprise')->nullable(false)->change();
            $table->string('poverty_category')->nullable(false)->change();
            $table->string('account_no')->nullable(false)->change();
        });
    }
};