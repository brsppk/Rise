<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            $table->string('invoice_bill')->nullable()->after('image_6');
            $table->string('gender')->nullable()->after('invoice_bill');
            $table->string('pwd_status')->nullable()->after('gender');
        });
    }

    public function down(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            $table->dropColumn(['invoice_bill', 'gender', 'pwd_status']);
        });
    }
};