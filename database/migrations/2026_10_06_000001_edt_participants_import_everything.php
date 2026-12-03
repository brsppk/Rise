<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Roster rules changed: sync imports EVERY roster entry (duplicates included) and the roster only SHOWS one
 * entry per CNIC. So:
 *  - member_uid is no longer unique (and may be empty)
 *  - cnic_key (13 digits) is stored to find duplicates
 *  - an entry is identified inside its training by member_no, so re-syncing never inserts it twice
 *  - participants can be added/edited/deleted in the app (soft delete, so sync does not bring them back)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edt_participants', function (Blueprint $table) {
            $table->dropUnique(['member_uid']);
        });

        Schema::table('edt_participants', function (Blueprint $table) {
            $table->string('member_uid')->nullable()->change();
            $table->string('cnic_no', 255)->nullable()->change();
            $table->string('contact_no', 255)->nullable()->change();
            $table->string('nominee_cnic', 255)->nullable()->change();
            $table->string('nominee_contact_no', 255)->nullable()->change();

            $table->string('cnic_key', 13)->nullable()->index();
            $table->string('source', 10)->default('odk'); // odk | manual
            $table->softDeletes();

            $table->index('member_uid');
            $table->unique(['edt_id', 'member_no']);
        });

        Schema::table('edts', function (Blueprint $table) {
            $table->string('ecrp_contact_no', 255)->nullable()->change();
        });

        // cnic_key for rows imported earlier
        DB::statement("update edt_participants set cnic_key = regexp_replace(cnic_no, '[^0-9]', '', 'g') where length(regexp_replace(cnic_no, '[^0-9]', '', 'g')) = 13");
    }

    public function down(): void
    {
        Schema::table('edt_participants', function (Blueprint $table) {
            $table->dropUnique(['edt_id', 'member_no']);
            $table->dropIndex(['member_uid']);
            $table->dropColumn(['cnic_key', 'source', 'deleted_at']);
        });
    }
};
