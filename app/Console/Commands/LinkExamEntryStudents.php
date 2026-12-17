<?php
// app/Console/Commands/LinkExamEntryStudents.php

namespace App\Console\Commands;

use App\Models\ExamEntry;
use App\Services\EntryStudents;
use Illuminate\Console\Command;

/**
 * Link every exam entry that has no student yet, by the rule in
 * App\Services\EntryStudents (same full name; or first name and surname
 * with a matching date of birth). The deploy migration of 17 Dec 2026 does the
 * same once; this is for running it again by hand.
 */
class LinkExamEntryStudents extends Command
{
    protected $signature = 'exam-entries:link-students
                            {--dry-run : Count the entries that would be linked, change nothing}';

    protected $description = 'Link exam entries with no student to one, by name and date of birth, creating students when needed';

    public function handle(EntryStudents $students): int
    {
        if ($this->option('dry-run')) {
            $count = ExamEntry::whereNull('student_id')->whereNotNull('candidate_name')->where('candidate_name', '!=', '')->count();
            $this->info("{$count} exam entries have no student yet.");

            return self::SUCCESS;
        }

        $done = $students->linkAll();
        $this->info("Linked {$done['entries_linked']} exam entries; {$done['students_created']} students created.");

        return self::SUCCESS;
    }
}
