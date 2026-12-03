<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            $table->string('parentage')->nullable()->after('beneficiary_name');
            $table->string('vendor_name')->nullable()->after('account_no');
            $table->string('vendor_company')->nullable()->after('vendor_name');
            $table->string('vendor_contact_no')->nullable()->after('vendor_company');
        });
    }

    public function down(): void
    {
        Schema::table('igg', function (Blueprint $table) {
            $table->dropColumn(['parentage', 'vendor_name', 'vendor_company', 'vendor_contact_no']);
        });
    }
};