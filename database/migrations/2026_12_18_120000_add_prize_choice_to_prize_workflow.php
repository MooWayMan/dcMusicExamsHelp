<?php

// database/migrations/2026_12_18_120000_add_prize_choice_to_prize_workflow.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the winner asked for when they claimed, e.g. "Amazon voucher". Typed on
 * the Prizes page, shown there and on Award Winners. Empty until they reply.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prize_workflow', function (Blueprint $table) {
            $table->string('prize_choice', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prize_workflow', function (Blueprint $table) {
            $table->dropColumn('prize_choice');
        });
    }
};
