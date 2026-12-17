<?php

// database/migrations/2026_12_17_170000_link_every_exam_entry_to_a_student.php

use App\Services\EntryStudents;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * Until 17 Dec 2026 only the per-candidate results import made students, so
 * no face-to-face candidate brought in by the enrolment list or Results Scan
 * had one (none of the 3–5 Dec 2026 candidates did). Run the rule every import
 * now uses over every entry with no student. Entries already linked are not
 * moved. Down does nothing: the students made here may have been edited.
 */
return new class extends Migration
{
    public function up(): void
    {
        $done = app(EntryStudents::class)->linkAll();

        Log::info('migration.link_every_exam_entry_to_a_student', $done);
    }

    public function down(): void
    {
        //
    }
};
