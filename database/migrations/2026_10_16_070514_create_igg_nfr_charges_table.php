<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('igg_nfr_charges', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('igg_nfr_id')->index();
            $t->uuid('payment_provider_id')->index();
            $t->decimal('service_charge_per_beneficiary', 10, 2)->default(0);
            $t->timestamps();
            $t->unique(['igg_nfr_id', 'payment_provider_id']);
        });

        $jazzId = DB::table('payment_providers')->where('code', 'jazzcash')->value('id');

        DB::table('igg_nfrs')->get(['id', 'service_charge_per_beneficiary'])->each(function ($n) use ($jazzId) {
            DB::table('igg_nfr_charges')->insert([
                'id' => (string) Str::uuid(),
                'igg_nfr_id' => $n->id,
                'payment_provider_id' => $jazzId,
                'service_charge_per_beneficiary' => $n->service_charge_per_beneficiary,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('igg_nfr_charges');
    }
};