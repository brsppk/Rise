<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('igg', function (Blueprint $t) {
            $t->uuid('payment_provider_id')->nullable()->index();
        });

        $jazzId = (string) Str::uuid();

        DB::table('payment_providers')->insert([
            [
                'id' => $jazzId, 'code' => 'jazzcash', 'name' => 'Jazz Cash', 'channel' => 'wallet',
                'default_service_charge' => 750, 'account_min_length' => 11, 'account_max_length' => 11,
                'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(), 'code' => 'hbl', 'name' => 'HBL', 'channel' => 'bank',
                'default_service_charge' => 0, 'account_min_length' => 10, 'account_max_length' => 20, // set to HBL's real format
                'is_active' => true, 'sort_order' => 2, 'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        DB::table('igg')->whereNull('payment_provider_id')->update(['payment_provider_id' => $jazzId]);
    }

    public function down(): void
    {
        Schema::table('igg', function (Blueprint $t) {
            $t->dropColumn('payment_provider_id');
        });
    }
};