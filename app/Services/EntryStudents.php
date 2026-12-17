<?php

// app/Services/EntryStudents.php

namespace App\Services;

use App\Models\ExamEntry;
use App\Models\Student;

/**
 * Which student an exam entry belongs to. The one place a student is found or
 * made for an entry, whichever import brought the entry in.
 *
 * Trinity issues a new candidate number whenever a teacher books a pupil
 * afresh, so the number is never the key. The name is, with the date of birth
 * as a helper, because teachers and parents sometimes type it wrong (Paul,
 * 17 Dec 2026):
 *
 *  - Same full name: the same student, even when the dates of birth differ.
 *    The student page then shows both dates so one can be corrected.
 *  - Same first name and surname but a middle name on only one ("Seamus
 *    Kelly" / "Seamus John Kelly"): the same student only when a date of
 *    birth matches. Otherwise they stay separate; two children can share a
 *    name, and the student page lists the other one as a possible match.
 *  - Otherwise a new student.
 *
 * An entry already linked to a student is never moved. A student's teacher is
 * only filled when empty.
 *
 * Until 17 Dec 2026 only the per-candidate results import made students, so
 * no face-to-face candidate (enrolment list, Results Scan) had one.
 */
final class EntryStudents
{
    public function link(ExamEntry $entry, ?int $teacherContactId = null): ?Student
    {
        $student = $entry->student_id
            ? Student::find($entry->student_id)
            : $this->find($entry->candidate_name, $entry->date_of_birth?->toDateString());

        if (! $student) {
            [$first, $rest] = $this->split($entry->candidate_name);
            if ($first === '') {
                return null;
            }
            $student = Student::create([
                'first_name' => $first,
                'last_name' => $rest,
                'teacher_contact_id' => $teacherContactId,
            ]);
        } elseif ($teacherContactId && ! $student->teacher_contact_id) {
            $student->update(['teacher_contact_id' => $teacherContactId]);
        }

        if ((int) $entry->student_id !== (int) $student->id) {
            $entry->update(['student_id' => $student->id]);
        }

        return $student;
    }

    /**
     * Every entry with no student yet. Used by the deploy-time migration and
     * the exam-entries:link-students command.
     *
     * @return array{entries_linked: int, students_created: int}
     */
    public function linkAll(): array
    {
        $before = Student::count();
        $linked = 0;

        ExamEntry::query()
            ->whereNull('student_id')
            ->whereNotNull('candidate_name')
            ->where('candidate_name', '!=', '')
            ->orderBy('id')
            ->each(function (ExamEntry $entry) use (&$linked) {
                if ($this->link($entry, $entry->teacher_contact_id)) {
                    $linked++;
                }
            });

        return ['entries_linked' => $linked, 'students_created' => Student::count() - $before];
    }

    /**
     * Other students who might be the same child: same first name and
     * surname, not linked because no date of birth matched.
     *
     * @return \Illuminate\Support\Collection<int, Student>
     */
    public function possibleMatches(Student $student)
    {
        [$first, $last] = $this->firstAndLast($student->full_name);
        if ($last === '') {
            return collect();
        }

        return $this->sameFirstAndLast($first, $last)
            ->where('students.id', '!=', $student->id)
            ->orderBy('students.id')
            ->get();
    }

    private function find(?string $name, ?string $dateOfBirth): ?Student
    {
        $full = $this->normalise($name);
        if ($full === '') {
            return null;
        }

        $exact = Student::query()
            ->whereRaw("LOWER(TRIM(CONCAT(first_name, ' ', last_name))) = ?", [$full])
            ->orderBy('id')
            ->first();
        if ($exact) {
            return $exact;
        }

        if (! $dateOfBirth) {
            return null;
        }

        [$first, $last] = $this->firstAndLast($full);
        if ($last === '') {
            return null;
        }
        $sameBirthday = $this->sameFirstAndLast($first, $last)
            ->whereHas('examEntries', fn ($q) => $q->whereDate('date_of_birth', $dateOfBirth))
            ->get();

        return $sameBirthday->count() === 1 ? $sameBirthday->first() : null;
    }

    private function sameFirstAndLast(string $first, string $last)
    {
        return Student::query()
            ->whereRaw('LOWER(TRIM(first_name)) = ?', [$first])
            ->where(fn ($q) => $q
                ->whereRaw('LOWER(TRIM(last_name)) = ?', [$last])
                ->orWhereRaw('LOWER(TRIM(last_name)) LIKE ?', ['% '.$last]));
    }

    private function normalise(?string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $name)));
    }

    /** @return array{0: string, 1: string} first name, then everything after it */
    private function split(?string $name): array
    {
        $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);

        return [$parts[0] ?? '', implode(' ', array_slice($parts, 1))];
    }

    /** @return array{0: string, 1: string} lowercased first name and surname */
    private function firstAndLast(string $name): array
    {
        $parts = explode(' ', $this->normalise($name));

        return [$parts[0], count($parts) > 1 ? end($parts) : ''];
    }
}
