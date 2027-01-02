<?php

// tests/Feature/CommissionLedgerTest.php
//
// What the commission scheme owes each member, and recording a payment. The
// rules are config/commission_rules.php; each test names the one it checks.

use App\Mail\CommissionPaid;
use App\Models\CommissionMember;
use App\Models\CommissionPayment;
use App\Models\ExamContact;
use App\Models\ExamEntry;
use App\Models\Instrument;
use App\Models\Order;
use App\Models\User;
use App\Services\CommissionLedger;
use App\Services\TrinityCsvImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    $this->travelTo('2027-02-26 12:00:00');
});

function ledgerMember(string $name, string $email, array $extra = []): CommissionMember
{
    $contact = ExamContact::findByEmail($email) ?? ExamContact::create(['name' => $name, 'email' => $email]);
    $contact->addType('teacher');

    return CommissionMember::create([
        'name' => $name, 'email' => $email, 'joining_as' => 'teacher', 'school_name' => '',
        'pupils_per_year' => '5-9', 'rules_version' => 1, 'rules_agreed' => ['version' => 1, 'sections' => []],
        'agreed_at' => '2027-01-04 09:00:00',
        ...$extra,
    ]);
}

/** A digital Grade 2 at £57, booked by $email, sat in January and confirmed by Trinity. */
function ledgerEntry(?string $email, array $entry = [], array $order = []): ExamEntry
{
    $order = Order::factory()->create([
        'delivery_method' => 'Digital', 'subject_area' => 'Music',
        'requested_start_date' => '2027-01-20', 'commission_paid_at' => '2027-02-20',
        ...$order,
    ]);

    return ExamEntry::create([
        'order_id' => $order->id,
        'candidate_name' => 'Amy Adams',
        'candidate_number' => '1-'.random_int(10000000, 99999999),
        'grade' => '2', 'subject_area' => 'Piano', 'delivery_method' => 'Digital',
        'fee' => 57, 'exam_date' => '2027-01-20', 'booked_on' => '2027-01-10',
        'applicant_email' => $email,
        ...$entry,
    ]);
}

/** @return array<int, ExamEntry> */
function ledgerSession(string $email, int $pupils, array $entry = [], array $order = []): array
{
    return array_map(fn (int $i) => ledgerEntry($email, [
        'candidate_name' => "Pupil Number{$i}", 'delivery_method' => 'Default', 'fee' => 60, 'exam_date' => '2027-03-04', ...$entry,
    ], ['delivery_method' => 'Default', 'commission_paid_at' => '2027-04-10', ...$order]), range(1, $pupils));
}

function ledgerFor(string $email): array
{
    return app(CommissionLedger::class)->forEmail($email);
}

test('a digital exam earns 12% from the first pupil', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerEntry('Tina@Example.test');

    $mine = ledgerFor('tina@example.test');

    expect($mine['rows'][0])->toMatchArray(['state' => 'confirmed', 'percent' => 12, 'pence' => 684])
        ->and($mine['due'])->toBe(684);
});

test('nothing is owed until Trinity confirms the exam and its month has ended', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerEntry('tina@example.test', [], ['commission_paid_at' => null]);
    ledgerEntry('tina@example.test', ['exam_date' => '2027-02-10', 'candidate_name' => 'Ben Brown']);

    $mine = ledgerFor('tina@example.test');

    expect($mine['due'])->toBe(0)
        ->and($mine['waiting'])->toBe(1368)
        ->and(array_column($mine['rows'], 'note'))->toBe(['Waiting for Trinity to confirm it', 'Waiting: paid after the end of the month']);

    $this->travelTo('2027-03-01 09:00:00');
    expect(ledgerFor('tina@example.test')['due'])->toBe(684);
});

test('an exam booked before joining does not count, one booked the same day does', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerEntry('tina@example.test', ['booked_on' => '2027-01-03']);
    ledgerEntry('tina@example.test', ['booked_on' => '2027-01-04']);

    expect(array_column(ledgerFor('tina@example.test')['rows'], 'state'))->toBe(['not_counted', 'confirmed']);
});

test('face-to-face pays nothing below 5, 10% from 5 and 12% from 10, on every pupil', function (int $pupils, int $total) {
    $this->travelTo('2027-04-28');
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerSession('tina@example.test', $pupils);

    expect(ledgerFor('tina@example.test')['due'])->toBe($total);
})->with([[4, 0], [5, 3000], [9, 5400], [10, 7200]]);

test('a teacher taking a diploma with their pupils counts as one of their own five', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    $this->travelTo('2027-05-10 12:00:00');
    ledgerSession('tina@example.test', 4, ['fee' => 102]);

    expect(ledgerFor('tina@example.test')['due'])->toBe(0);

    ledgerEntry('tina@example.test', [
        'candidate_name' => 'Tina Teacher', 'grade' => 'ATCL', 'delivery_method' => 'Default', 'fee' => 343, 'exam_date' => '2027-03-04',
    ], ['delivery_method' => 'Default', 'commission_paid_at' => '2027-04-10']);

    // 10% of four Grade 5s at £102 and an ATCL at £343.
    expect(ledgerFor('tina@example.test')['due'])->toBe(7510)
        ->and(json_encode(config('commission_rules.sections'), JSON_UNESCAPED_UNICODE))->toContain('Teachers count too.');
});

test('a small group is told how many more it needs', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerSession('tina@example.test', 3);

    expect(ledgerFor('tina@example.test')['rows'][0])
        ->toMatchArray(['state' => 'too_few', 'note' => '3 of the 5 Classical & Jazz pupils you need in this session', 'pence' => 0]);
});

test('3 Rock & Pop and 2 Classical & Jazz do not make 5, and each says which it is short of', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerSession('tina@example.test', 3, ['subject_area' => 'Rock and Pop Guitar', 'exam_date' => '2027-03-06']);
    ledgerSession('tina@example.test', 2);

    expect(collect(ledgerFor('tina@example.test')['rows'])->pluck('note')->unique()->sort()->values()->all())->toBe([
        '2 of the 5 Classical & Jazz pupils you need in this session',
        '3 of the 5 Rock & Pop pupils you need in this session',
    ]);
});

test('Liverpool and Wirral add up; Rock & Pop, another term and digital do not', function () {
    $this->travelTo('2027-04-28');
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerSession('tina@example.test', 3);
    ledgerSession('tina@example.test', 2, ['exam_date' => '2027-03-05']);
    ledgerSession('tina@example.test', 4, ['subject_area' => 'Rock and Pop Guitar', 'exam_date' => '2027-03-06']);
    ledgerSession('tina@example.test', 4, ['exam_date' => '2027-07-08']);
    ledgerEntry('tina@example.test');

    $mine = ledgerFor('tina@example.test');

    expect(array_count_values(array_column($mine['rows'], 'state')))->toBe(['confirmed' => 6, 'too_few' => 8])
        ->and(array_count_values(array_column($mine['rows'], 'type')))
        ->toEqual(['Digital' => 1, 'Face-to-face, Classical & Jazz' => 9, 'Face-to-face, Rock & Pop' => 4])
        ->and($mine['due'])->toBe(5 * 600 + 684);
});

test('theory, drama, English and other years are left out altogether', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerEntry('tina@example.test', ['delivery_method' => 'DigitalTheory']);
    ledgerEntry('tina@example.test', ['subject_area' => 'Acting'], ['subject_area' => 'Drama']);
    ledgerEntry('tina@example.test', ['subject_area' => 'Graded Examinations in Spoken English']);
    ledgerEntry('tina@example.test', ['exam_date' => '2026-12-20']);

    expect(ledgerFor('tina@example.test')['rows'])->toBe([]);
});

test('the applicant comes before the linked teacher, who earns it when a parent booked', function () {
    $tina = ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerMember('Sam School', 'sam@example.test', ['joining_as' => 'school', 'school_name' => 'Sam’s Music']);
    $tinaContact = ExamContact::findByEmail($tina->email);

    ledgerEntry('sam@example.test', ['teacher_contact_id' => $tinaContact->id]);
    ledgerEntry('parent@example.test', ['teacher_contact_id' => $tinaContact->id]);
    ledgerEntry('parent@example.test', ['candidate_name' => 'Nobody Known']);

    expect(ledgerFor('sam@example.test')['rows'])->toHaveCount(1)
        ->and(ledgerFor('tina@example.test')['rows'])->toHaveCount(1);
});

test('a face-to-face booking known only by who submitted it still counts for them', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerEntry(null, ['submitter_contact_id' => ExamContact::findByEmail('tina@example.test')->id]);

    expect(ledgerFor('tina@example.test')['due'])->toBe(684);
});

test('someone who joined twice is one person, dated from the first time', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerMember('Tina Teacher', 'tina@example.test', ['joining_as' => 'school', 'school_name' => 'Tina’s School', 'agreed_at' => '2027-01-15 09:00:00']);
    ledgerEntry('tina@example.test');

    expect(app(CommissionLedger::class)->all())->toHaveCount(1)
        ->and(ledgerFor('tina@example.test')['due'])->toBe(684);
});

test('a missed exam and a re-entry permit pay once; a refund pays nothing', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerEntry('tina@example.test', ['notes' => ExamEntry::NOTE_NO_SHOW, 'candidate_name' => 'No Show']);
    ledgerEntry('tina@example.test', ['notes' => ExamEntry::NOTE_CANCELLED, 'candidate_name' => 'Re Funded']);
    ledgerEntry('tina@example.test', ['notes' => ExamEntry::NOTE_RE_ENTRY, 'candidate_name' => 'Per Mit', 'exam_date' => '2027-01-08']);
    ledgerEntry('tina@example.test', ['candidate_name' => 'Per Mit', 'exam_date' => '2027-01-25']);

    $states = collect(ledgerFor('tina@example.test')['rows'])->sortBy('entry_id')->pluck('state')->all();

    expect($states)->toBe(['confirmed', 'not_counted', 'confirmed', 'check']);
});

test('an exam the sums cannot settle waits for Paul, and his answer decides it', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    $entry = ledgerEntry('tina@example.test', ['booked_on' => null]);
    $admin = User::factory()->create(['role' => 'admin']);

    expect(ledgerFor('tina@example.test'))->toMatchArray(['due' => 0, 'waiting' => 0]);

    $this->actingAs($admin)->get('/admin/commission-members')->assertInertia(fn ($page) => $page
        ->has('toCheck', 1)->where('toCheck.0.can_count', true)->has('toPay', 0));

    $this->put("/admin/commission-entries/{$entry->id}", ['decision' => 'count'])->assertRedirect();
    expect(ledgerFor('tina@example.test')['due'])->toBe(684);

    $this->put("/admin/commission-entries/{$entry->id}", ['decision' => 'skip']);
    expect(ledgerFor('tina@example.test')['due'])->toBe(0);
});

test('an exam with no fee cannot be counted until the fee is put right', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerEntry('tina@example.test', ['fee' => null, 'commission_decision' => 'count']);

    expect(ledgerFor('tina@example.test')['rows'][0])->toMatchArray(['state' => 'check', 'can_count' => false]);
});

test('paying records it, emails the list, and cannot be done twice', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerEntry('tina@example.test');
    ledgerEntry('tina@example.test', ['candidate_name' => 'Ben Brown', 'fee' => 80]);
    $key = ledgerFor('tina@example.test')['payee']->key;
    $pay = ['payee' => $key, 'total_pence' => 1644, 'paid_on' => '2027-02-26'];

    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->post('/admin/commission-payments', ['total_pence' => 1500] + $pay)->assertSessionHasErrors('payment');
    $this->post('/admin/commission-payments', $pay)->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->post('/admin/commission-payments', $pay)->assertSessionHasErrors('payment');

    $payment = CommissionPayment::with('exams')->sole();
    expect($payment->total_pence)->toBe(1644)->and($payment->exams)->toHaveCount(2);

    Mail::assertSent(CommissionPaid::class, 1);
    Mail::assertSent(CommissionPaid::class, function (CommissionPaid $mail) {
        $html = $mail->render();

        return $mail->hasTo('tina@example.test')
            && str_contains($html, '£16.44') && str_contains($html, 'Ben B') && str_contains($html, 'Grade 2, Digital') && ! str_contains($html, 'Ben Brown');
    });

    $mine = ledgerFor('tina@example.test');
    expect($mine['due'])->toBe(0)
        ->and($mine['paid'])->toBe(1644)
        ->and($mine['rows'][0])->toMatchArray(['state' => 'paid', 'note' => 'Paid 26 Feb 2027']);
});

test('a refund after payment comes off the next one', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    $refunded = ledgerEntry('tina@example.test');
    ledgerEntry('tina@example.test', ['candidate_name' => 'Ben Brown', 'fee' => 80, 'exam_date' => '2027-02-10']);

    $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/commission-payments', [
        'payee' => ledgerFor('tina@example.test')['payee']->key, 'total_pence' => 684, 'paid_on' => '2027-02-26',
    ])->assertSessionHasNoErrors();

    $refunded->update(['notes' => ExamEntry::NOTE_CANCELLED]);
    $this->travelTo('2027-03-26');

    expect(ledgerFor('tina@example.test')['due'])->toBe(960 - 684);
});

test('a payment pressed by mistake can be undone', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerEntry('tina@example.test');
    $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/commission-payments', [
        'payee' => ledgerFor('tina@example.test')['payee']->key, 'total_pence' => 684, 'paid_on' => '2027-02-26',
    ]);

    $this->delete('/admin/commission-payments/'.CommissionPayment::sole()->id)->assertRedirect();

    expect(CommissionPayment::count())->toBe(0)
        ->and(ledgerFor('tina@example.test')['due'])->toBe(684);
});

test('only an admin can pay, undo or decide', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    $entry = ledgerEntry('tina@example.test');
    $this->actingAs(User::factory()->create(['role' => 'teacher', 'email' => 'tina@example.test']));

    $this->post('/admin/commission-payments', [])->assertForbidden();
    $this->put("/admin/commission-entries/{$entry->id}", ['decision' => 'count'])->assertForbidden();
});

test('the dashboard shows a member their own commission, and nobody else any', function () {
    ledgerMember('Tina Teacher', 'tina@example.test');
    ledgerMember('Olly Other', 'olly@example.test');
    ledgerEntry('tina@example.test');
    ledgerEntry('olly@example.test', ['candidate_name' => 'Secret Pupil']);

    $this->actingAs(User::factory()->create(['role' => 'teacher', 'email' => 'tina@example.test']))
        ->get('/dashboard')->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('commission.due', 684)
            ->has('commission.rows', 1)
            ->where('commission.rows.0.candidate', 'Amy Adams'))
        ->assertDontSee('Secret Pupil');

    $this->actingAs(User::factory()->create(['role' => 'teacher', 'email' => 'new@example.test']))
        ->get('/dashboard')->assertInertia(fn ($page) => $page->where('commission', null));
});

test('the minimum payment is the one in the rules', function () {
    expect(json_encode(config('commission_rules.sections'), JSON_UNESCAPED_UNICODE))
        ->toContain('I pay once you have £'.(config('commission.minimum_payment_pence') / 100).' or more to come.');
});

test('the import saves the booking date, and a file without one never wipes it', function () {
    Instrument::firstOrCreate(['name' => 'Piano']);
    Order::factory()->create(['trinity_order_number' => '1-555', 'delivery_method' => 'Default']);
    $file = fn (string $date) => "Candidate Number\tEnrolment Date\tCandidate Name\tApplicant Last Name\tApplicant First Name\tEmail Address\tExamination\tSubject\tPrice\n"
        ."1796614\t{$date}\tJacob Goodwin\tGoodwin\tPhilip\t\tPiano Grade 5\t\t£99.00\n";

    app(TrinityCsvImporter::class)->commitEnrolmentList($file('16/01/2027 08:14:38'), '1-555', null);
    app(TrinityCsvImporter::class)->commitEnrolmentList($file(''), '1-555', null);

    expect(ExamEntry::sole()->booked_on->toDateString())->toBe('2027-01-16');
});

test('the demo adds exams to try the pages with, and takes away only its own', function () {
    ledgerMember('Real Teacher', 'real@example.test');
    ledgerEntry('real@example.test');
    $before = [ExamEntry::count(), Order::count(), User::withTrashed()->count(), ExamContact::withTrashed()->count(), CommissionMember::count()];

    $this->artisan('commission:demo')->assertSuccessful();
    $this->artisan('commission:demo')->assertSuccessful(); // twice is the same as once

    $due = app(CommissionLedger::class)->all()->map(fn (array $row) => $row['due'])->values()->sort()->values()->all();
    expect($due)->toBe([684, 684, 2844, 1644 + 6 * 700]);

    $tina = app(CommissionLedger::class)->forEmail('tina@commission-demo.test');
    $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/admin/commission-payments', [
        'payee' => $tina['payee']->key, 'total_pence' => $tina['due'], 'paid_on' => '2027-04-12',
    ])->assertSessionHasNoErrors();
    User::where('role', 'admin')->forceDelete();

    $this->artisan('commission:demo --remove')->assertSuccessful();

    expect([ExamEntry::count(), Order::count(), User::withTrashed()->count(), ExamContact::withTrashed()->count(), CommissionMember::count()])->toBe($before)
        ->and(CommissionPayment::count())->toBe(0)
        ->and(app(CommissionLedger::class)->today()->toDateString())->toBe('2027-02-26');
});

test('the demo never runs on the live site, and nor does its pretend date', function () {
    Cache::forever(CommissionLedger::PRETEND_TODAY, '2027-04-12');
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('commission:demo')->assertFailed();

    expect(CommissionMember::count())->toBe(0)
        ->and(app(CommissionLedger::class)->today()->toDateString())->toBe('2027-02-26');
});
