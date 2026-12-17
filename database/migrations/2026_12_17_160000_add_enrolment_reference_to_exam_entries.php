<?php

// database/migrations/2026_12_17_160000_add_enrolment_reference_to_exam_entries.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trinity's per-candidate enrolment ID (TCL/F2F/20261028/120/250163582): the
 * Trinity Online export calls it "Unique Electronic Reference" and MyTrinity
 * shows it as "Enrolment ID". It is the one key both systems share, so the
 * MyTrinity bookers paste (App\Services\MyTrinityBookers) matches on it.
 * Written by the enrolment-list import, read by MyTrinityBookers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_entries', function (Blueprint $table) {
            $table->string('enrolment_reference')->nullable()->index()->after('candidate_number');
        });
    }

    public function down(): void
    {
        Schema::table('exam_entries', function (Blueprint $table) {
            $table->dropIndex(['enrolment_reference']);
            $table->dropColumn('enrolment_reference');
        });
    }
};
