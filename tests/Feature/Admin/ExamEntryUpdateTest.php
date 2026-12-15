<?php

// tests/Feature/Admin/ExamEntryUpdateTest.php
//
// The inline edit-row modal on /admin/exam-entries: correcting a single
// imported entry (wrong candidate name, parent-in-teacher field, or a
// result/score Trinity reported wrong) without opening TablePlus. Every
// editable field is covered, plus validation, the audit log, and access.

use App\Models\ExamEntry;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Log;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = User::factory()->create(['role' => 'admin']);
});

function makeEditableEntry(array $attrs = []): ExamEntry
{
    $order = Order::create([
        'trinity_order_number' => '1-TEST-'.uniqid('', true),
        'delivery_method' => 'Digital',
        'subject_area' => 'Music',
        'candidates' => 1,
        'order_status' => 'Delivered',
        'requested_start_date' => now()->subMonth(),
    ]);

    return ExamEntry::create(array_merge([
        'order_id' => $order->id,
        'candidate_name' => 'Mei Khoo',
        'grade' => 'Grade 1',
        'subject_area' => 'Piano',
        'delivery_method' => 'Digital',
        'teacher_name' => 'A Parent',
        'show_full_name' => false,
    ], $attrs));
}

test('an admin can correct an exam date the scan read a year out', function () {
    $entry = makeEditableEntry(['candidate_name' => 'Ruby Taylor', 'result' => 'Merit', 'score' => 84, 'exam_date' => '2025-12-03']);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'candidate_name' => 'Ruby Taylor',
            'result' => 'Merit',
            'score' => 84,
            'exam_date' => '2026-12-03',
        ])
        ->assertSessionHas('success');

    expect($entry->fresh()->exam_date->toDateString())->toBe('2026-12-03');
});

test('a save that does not send the exam date leaves it alone', function () {
    $entry = makeEditableEntry(['exam_date' => '2026-12-03']);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", ['candidate_name' => 'Mei Khoo'])
        ->assertSessionHas('success');

    expect($entry->fresh()->exam_date->toDateString())->toBe('2026-12-03');
});

test('the edit window is handed the exam date in the shape its date box saves', function () {
    makeEditableEntry(['exam_date' => '2026-12-03']);

    $this->actingAs($this->admin)
        ->get('/admin/exam-entries')
        ->assertInertia(fn ($page) => $page->where('entries.data.0.exam_date_iso', '2026-12-03'));
});

test('an admin can correct the candidate name', function () {
    $entry = makeEditableEntry();

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'candidate_name' => 'Alice Jun Mei Khoo',
            'teacher_name' => $entry->teacher_name,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($entry->fresh()->candidate_name)->toBe('Alice Jun Mei Khoo');
});

test('an admin fixes a parent-in-the-teacher-field attribution by linking the teacher', function () {
    $daniel = \App\Models\ExamContact::create(['name' => 'Daniel Carty', 'email' => 'daniel@example.com']);
    $entry = makeEditableEntry(['teacher_name' => 'Mrs Khoo (mum)']);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'candidate_name' => $entry->candidate_name,
            'teacher_contact_id' => $daniel->id,
        ])
        ->assertSessionHas('success');

    expect($entry->fresh()->teacher_name)->toBe('Daniel Carty');
});

test('a typed teacher name is no longer accepted on its own — the name only moves with a link', function () {
    // 4 Dec 2026: the Teacher name box was removed. A stray teacher_name in
    // the request must not overwrite what the import or a link set.
    $entry = makeEditableEntry(['teacher_name' => 'Mrs Khoo (mum)']);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'candidate_name' => $entry->candidate_name,
            'teacher_name' => 'Someone Typed',
        ])
        ->assertSessionHas('success');

    expect($entry->fresh()->teacher_name)->toBe('Mrs Khoo (mum)');
});

test('an admin can correct a wrong result and score', function () {
    $entry = makeEditableEntry(['result' => 'Pass', 'score' => 62]);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'result' => 'Distinction',
            'score' => 91,
        ])
        ->assertSessionHas('success');

    $fresh = $entry->fresh();
    expect($fresh->result)->toBe('Distinction')
        ->and($fresh->score)->toBe(91);
});

test('an admin can edit notes and the show-full-name consent flag', function () {
    $entry = makeEditableEntry();

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'notes' => 'NO_SHOW',
            'show_full_name' => true,
        ])
        ->assertSessionHas('success');

    $fresh = $entry->fresh();
    expect($fresh->notes)->toBe('NO_SHOW')
        ->and($fresh->show_full_name)->toBeTrue();
});

test('an admin can correct a booking role the importer got wrong', function () {
    // The Mark Vincent-Smith shape: a parent entering his own child, stamped
    // 'teacher' by the importer's shape default, so Quarter End showed no
    // "Parent booking" tag and he sat in the prize draw.
    $entry = makeEditableEntry([
        'candidate_name' => 'Jacob Vincent-Smith',
        'teacher_name' => 'Mark Vincent-Smith',
        'booking_role' => 'teacher',
    ]);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'candidate_name' => $entry->candidate_name,
            'booking_role' => 'parent',
        ])
        ->assertSessionHas('success');

    expect($entry->fresh()->booking_role)->toBe('parent');
});

test('a blank booking role clears it back to contact-type inference', function () {
    $entry = makeEditableEntry(['booking_role' => 'teacher']);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", ['booking_role' => '']);

    expect($entry->fresh()->booking_role)->toBeNull();
});

test('an edit that does not mention booking_role leaves it untouched', function () {
    // Guard against a partial edit silently wiping an entry's attribution.
    $entry = makeEditableEntry(['booking_role' => 'school_admin']);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", ['candidate_name' => 'Someone Else']);

    expect($entry->fresh()->booking_role)->toBe('school_admin');
});

test('booking role must be one of the four known roles', function () {
    $entry = makeEditableEntry(['booking_role' => 'parent']);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", ['booking_role' => 'headmaster'])
        ->assertSessionHasErrors('booking_role');

    expect($entry->fresh()->booking_role)->toBe('parent');
});

test('blank text fields are stored as null, not empty strings', function () {
    $entry = makeEditableEntry(['result' => 'Pass']);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", ['result' => '   ']);

    expect($entry->fresh()->result)->toBeNull();
});

test('score must be an integer between 0 and 100', function () {
    $entry = makeEditableEntry(['score' => 70]);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", ['score' => 250])
        ->assertSessionHasErrors('score');

    // Unchanged after the invalid attempt.
    expect($entry->fresh()->score)->toBe(70);
});

test('the correction is written to the audit log with the admin and the diff', function () {
    $entry = makeEditableEntry(['candidate_name' => 'Mei Khoo']);
    Log::spy();

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'candidate_name' => 'Alice Jun Mei Khoo',
        ]);

    Log::shouldHaveReceived('info')->withArgs(function ($message, $context) use ($entry) {
        return $message === 'admin.exam_entry.updated'
            && $context['exam_entry_id'] === $entry->id
            && $context['admin_id'] === $this->admin->id
            && isset($context['changes']['candidate_name']);
    })->once();
});

test('guests cannot update an exam entry', function () {
    $entry = makeEditableEntry();

    $this->put("/admin/exam-entries/{$entry->id}", ['candidate_name' => 'Hacker'])
        ->assertRedirect('/login');

    expect($entry->fresh()->candidate_name)->toBe('Mei Khoo');
});

// ── Linked teacher: a pupil a parent booked, credited to their teacher ──

test('linking a teacher sets the contact and the name together', function () {
    $may = \App\Models\ExamContact::create(['name' => 'May Chu', 'email' => 'may@example.com']);
    $entry = makeEditableEntry(['candidate_name' => 'Hugo Roberts', 'teacher_name' => null, 'booking_role' => 'parent']);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'candidate_name' => 'Hugo Roberts',
            'teacher_name' => '',
            'booking_role' => 'parent',
            'teacher_contact_id' => $may->id,
        ])
        ->assertSessionHasNoErrors();

    $fresh = $entry->fresh();
    expect($fresh->teacher_contact_id)->toBe($may->id);
    expect($fresh->teacher_name)->toBe('May Chu');   // badge tally + draw tickets go by name
    expect($fresh->booking_role)->toBe('parent');    // the parent still made the booking
});

test('unlinking a teacher keeps the name it had', function () {
    $may = \App\Models\ExamContact::create(['name' => 'May Chu', 'email' => 'may@example.com']);
    $entry = makeEditableEntry(['teacher_name' => 'May Chu', 'teacher_contact_id' => $may->id]);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'candidate_name' => $entry->candidate_name,
            'teacher_contact_id' => null,
        ])
        ->assertSessionHasNoErrors();

    $fresh = $entry->fresh();
    expect($fresh->teacher_contact_id)->toBeNull();
    expect($fresh->teacher_name)->toBe('May Chu');
});

test('an unknown teacher contact is rejected', function () {
    $entry = makeEditableEntry();

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'candidate_name' => $entry->candidate_name,
            'teacher_contact_id' => 999999,
        ])
        ->assertSessionHasErrors('teacher_contact_id');
});

test('saving without the field leaves an existing link alone', function () {
    $may = \App\Models\ExamContact::create(['name' => 'May Chu', 'email' => 'may@example.com']);
    $entry = makeEditableEntry(['teacher_name' => 'May Chu', 'teacher_contact_id' => $may->id]);

    $this->actingAs($this->admin)
        ->put("/admin/exam-entries/{$entry->id}", [
            'candidate_name' => 'Renamed',
            'teacher_name' => 'May Chu',
        ])
        ->assertSessionHasNoErrors();

    expect($entry->fresh()->teacher_contact_id)->toBe($may->id);
});
