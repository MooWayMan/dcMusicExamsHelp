<?php

// tests/Feature/Admin/EntryStudentsTest.php
//
// Every exam entry belongs to a student (App\Services\EntryStudents), and the
// student page lists all of a child's exams across teachers, orders and
// candidate numbers. Until 17 Dec 2026 only the per-candidate results import
// made students, so Rock & Pop face-to-face candidates had none and their
// names on the order page went nowhere.

use App\Models\ExamContact;
use App\Models\ExamEntry;
use App\Models\Order;
use App\Models\Student;
use App\Models\User;
use App\Services\EntryStudents;
use App\Services\TrinityCsvImporter;
use Inertia\Testing\AssertableInertia as Assert;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

function studentEntry(Order $order, string $name, ?string $dob, string $candidateNumber, array $extra = []): ExamEntry
{
    return ExamEntry::create([
        'order_id' => $order->id,
        'candidate_number' => $candidateNumber,
        'candidate_name' => $name,
        'date_of_birth' => $dob,
        'grade' => '2',
        'exam_date' => '2026-12-05',
        ...$extra,
    ]);
}

test('the same full name is the same student, even when the dates of birth differ', function () {
    $links = app(EntryStudents::class);
    $a = studentEntry(Order::factory()->create(), 'Keane Branch-Curtis', '2015-03-01', '1-17572882641');
    $b = studentEntry(Order::factory()->create(), 'keane  branch-curtis', '2015-01-03', '1-19689376914');

    $first = $links->link($a);
    $second = $links->link($b);

    expect($second->id)->toBe($first->id)
        ->and(Student::count())->toBe(1)
        ->and($b->fresh()->student_id)->toBe($first->id);
});

test('a middle name on one booking joins only when a date of birth matches', function () {
    $links = app(EntryStudents::class);
    $seamus = $links->link(studentEntry(Order::factory()->create(), 'Seamus Kelly', '2016-05-05', 'A'));

    $sameChild = $links->link(studentEntry(Order::factory()->create(), 'Seamus John Kelly', '2016-05-05', 'B'));
    $otherChild = $links->link(studentEntry(Order::factory()->create(), 'Seamus Peter Kelly', '2012-09-09', 'C'));

    expect($sameChild->id)->toBe($seamus->id)
        ->and($otherChild->id)->not->toBe($seamus->id)
        ->and($links->possibleMatches($otherChild)->pluck('id')->all())->toBe([$seamus->id]);
});

test('an entry already linked to a student is never moved', function () {
    $links = app(EntryStudents::class);
    $chosen = Student::factory()->create(['first_name' => 'Someone', 'last_name' => 'Chosen']);
    studentEntry(Order::factory()->create(), 'Ella Simmons', null, 'X');
    $links->link(ExamEntry::first());

    $entry = studentEntry(Order::factory()->create(), 'Ella Simmons', null, 'Y', ['student_id' => $chosen->id]);

    expect($links->link($entry)->id)->toBe($chosen->id)
        ->and($entry->fresh()->student_id)->toBe($chosen->id);
});

test('a student\'s teacher is filled only when empty', function () {
    $links = app(EntryStudents::class);
    $rox = ExamContact::create(['name' => 'Roxanne Twomey', 'email' => 'schoolofrox@hotmail.com']);
    $other = ExamContact::create(['name' => 'Another Teacher', 'email' => 'another@example.com']);

    $student = $links->link(studentEntry(Order::factory()->create(), 'Ryan Lee', null, 'A'), $rox->id);
    $links->link(studentEntry(Order::factory()->create(), 'Ryan Lee', null, 'B'), $other->id);

    expect($student->fresh()->teacher_contact_id)->toBe($rox->id);
});

test('linkAll gives every unlinked entry a student and counts what it made', function () {
    $order = Order::factory()->create();
    studentEntry($order, 'Charlie McCreadie', null, 'A');
    studentEntry($order, 'Gabriel Doyle', null, 'B');
    studentEntry(Order::factory()->create(), 'Gabriel Doyle', null, 'C');

    expect(app(EntryStudents::class)->linkAll())->toBe(['entries_linked' => 3, 'students_created' => 2])
        ->and(ExamEntry::whereNull('student_id')->count())->toBe(0);
});

test('the enrolment-list import makes students and keeps the date of birth', function () {
    Order::factory()->create(['trinity_order_number' => '1-18850002138', 'commission_rate' => 10]);
    $tsv = implode("\n", [
        "Unique Electronic Reference\tCandidate Number\tCandidate Name\tCandidate Birth Date\tApplicant Last Name\tApplicant First Name\tEmail Address\tExamination\tPrice",
        "TCL/F2F/20261028/120/250163582\t1-19689395464\tArchie Bartels\t14/02/2016\tRox\tSchool Of\t\tRock and Pop Guitar Grade 2\t£68.00",
    ]);

    app(TrinityCsvImporter::class)->commitEnrolmentList($tsv, '1-18850002138', null);
    $entry = ExamEntry::firstWhere('candidate_name', 'Archie Bartels');

    expect($entry->date_of_birth?->toDateString())->toBe('2016-02-14')
        ->and($entry->student_id)->not->toBeNull()
        ->and(Student::find($entry->student_id)->full_name)->toBe('Archie Bartels');
});

test('the enrolment-list preview names every booker, not just the first row\'s', function () {
    Order::factory()->create(['trinity_order_number' => '1-18850002138', 'commission_rate' => 10]);
    $tsv = implode("\n", [
        "Unique Electronic Reference\tCandidate Number\tCandidate Name\tSubmitter First Name\tSubmitter Last Name\tApplicant Last Name\tApplicant First Name\tEmail Address\tExamination\tPrice",
        "R1\t1-1\tSeamus John Kelly\tMichael\tKelly\tKelly\tMichael\t\tRock and Pop Drums Grade 3\t£76.00",
        "R2\t1-2\tArchie Bartels\tRoxanne\tTwomey\tRox\tSchool Of\t\tRock and Pop Guitar Grade 2\t£68.00",
        "R3\t1-3\tElla Simmons\tRoxanne\tTwomey\tRox\tSchool Of\t\tRock and Pop Drums Grade 2\t£68.00",
    ]);

    $preview = app(TrinityCsvImporter::class)->previewEnrolmentList($tsv, '1-18850002138');

    expect($preview['submitters'])->toBe(['Michael Kelly', 'Roxanne Twomey']);
});

test('the student page lists every exam across orders, teachers and candidate numbers', function () {
    $links = app(EntryStudents::class);
    $rox = ExamContact::create(['name' => 'Roxanne Twomey', 'email' => 'schoolofrox@hotmail.com']);
    $first = studentEntry(Order::factory()->create(['trinity_order_number' => '1-17563364798']), 'Keane Branch-Curtis', '2015-03-01', '1-17572882641', ['teacher_name' => 'Old Teacher']);
    $second = studentEntry(Order::factory()->create(['trinity_order_number' => '1-18850002138']), 'Keane Branch-Curtis', '2015-01-03', '1-19689376914', ['teacher_contact_id' => $rox->id, 'score' => 80]);
    $student = $links->link($first);
    $links->link($second);

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get("/admin/students/{$student->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Students/Show')
            ->where('student.full_name', 'Keane Branch-Curtis')
            ->where('student.dates_of_birth', ['03 Jan 2015', '01 Mar 2015'])
            ->has('entries', 2)
            ->where('entries', fn ($entries) => collect($entries)->pluck('candidate_number')->sort()->values()->all() === ['1-17572882641', '1-19689376914']
                && collect($entries)->pluck('order_number')->contains('1-18850002138')
                && collect($entries)->pluck('teacher_name')->contains('Roxanne Twomey')));
});

test('the student page is for admins only', function () {
    $student = Student::factory()->create();

    $this->actingAs(User::factory()->create(['role' => 'teacher']))
        ->get("/admin/students/{$student->id}")
        ->assertForbidden();
});

test('only EntryStudents makes a student (and the fake-data seeder)', function () {
    expect(guardOffenders('/Student::create\(/', ['app/Services/EntryStudents.php', 'database/seeders/FakeDataSeeder.php']))->toBe([]);
});
