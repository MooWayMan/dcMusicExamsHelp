<?php

// database/migrations/2026_12_31_160000_accept_existing_accounts_as_verified.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * From today an account must confirm its email before it sees any pupils.
 * Everyone who already had one carries on as normal: their date is set to the
 * day they signed up, so an account accepted here (the two dates match) can
 * still be told apart from one that really pressed the link.
 */
return new class extends Migration
{
    public function up(): void
    {
        $accepted = DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);

        Log::info('Existing accounts accepted as verified', ['count' => $accepted]);
    }

    // Undoing it would lock everyone out of their dashboard.
    public function down(): void {}
};
