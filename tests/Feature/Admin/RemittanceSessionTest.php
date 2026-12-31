<?php

// tests/Feature/Admin/RemittanceSessionTest.php
//
// A MyTrinity Rock & Pop session is one order here, but Trinity pays it
// booking by booking. The lines, numbers, grades and fees are the real
// December 2026 session's (1-18850002138); the names are made up.

use App\Models\CommissionMember;
use App\Models\ExamContact;
use App\Models\ExamEntry;
use App\Models\Order;
use App\Models\User;
use App\Services\BookingMatcher;
use App\Services\CommissionLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

uses(RefreshDatabase::class);

const SESSION = '1-18850002138';

const DECEMBER = "Remittance Date17 December\n2026\nPage1/1\n71-120Your Account code with us:\n"
    ."21.289 September 20261-18851229516 1-18850002138 BN0112257\tGBP\t21.28\n"
    ."15.4024 October 2026 1-19677946323 1-18850002138 BN0112257\tGBP\t15.40\n"
    ."21.2829 September\n2026\n1-19114776553 1-18850002138 BN0112257\tGBP\t21.28\n"
    ."21.288 September 2026 1-18850148542 1-18850002138 BN0112257\tGBP\t21.28\n"
    ."19.045 October 2026 1-19280929508 1-18850002138 BN0112257\tGBP\t19.04\n"
    ."38.6426 October 2026 1-19679146119 1-18850002138 BN0112257\tGBP\t38.64\n"
    ."15.4021 September\n2026\n1-19036435947 1-18850002138 BN0112257\tGBP\t15.40\n"
    ."38.6412 October 2026 1-19475218390 1-18850002138 BN0112257\tGBP\t38.64\n"
    ."190.96Total Amount (GBP):\n";

const JANUARY = "Remittance Date26 January\n2027\nPage1/1\n71-120Your Account code with us:\n"
    ."143.6428 October 2026 1-19689402214 1-18850002138 BN0112257\tGBP\t143.64\n"
    ."143.64Total Amount (GBP):\n";

/** name => [candidate number, fee]. The last seven are one teacher's booking. */
const PUPILS = [
    'Drums Three A' => ['1-18851192134', 76], 'Guitar Initial' => ['1-19677925044', 55],
    'Guitar Three' => ['1-19114771404', 76], 'Drums Three B' => ['1-18850146074', 76],
    'Singing Two' => ['1-19280826654', 68], 'Sat Before Eight' => ['1-11149654453', 138],
    'Bass Initial' => ['1-19036425284', 55], 'Singing Eight' => ['1-19475171794', 138],
    'Rox One' => ['1-19689395464', 68], 'Rox Two' => ['1-19689397514', 68], 'Rox Three' => ['1-19689372084', 68],
    'Rox Four' => ['1-19689397494', 76], 'Rox Five' => ['1-19689375214', 86], 'Rox Six' => ['1-19689395444', 86],
    'Rox Seven' => ['1-19689376914', 61],
];

beforeEach(function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

function rockSession(array $order = [], array $entry = []): Order
{
    $order = Order::factory()->create([
        'trinity_order_number' => SESSION, 'delivery_method' => 'Default', 'subject_area' => 'Rock and Pop', 'candidates' => 15,
        'requested_start_date' => '2026-12-05', 'commission_rate' => 10, 'commission_amount' => 119.50, 'commission_paid_at' => null, ...$order,
    ]);

    foreach (PUPILS as $name => [$number, $fee]) {
        ExamEntry::create(['order_id' => $order->id, 'candidate_name' => $name, 'candidate_number' => $number, 'fee' => $fee, 'delivery_method' => 'Default', ...$entry]);
    }

    return $order;
}

function remittancePdf(): UploadedFile
{
    return new UploadedFile(base_path('tests/fixtures/remittances/remittance-2026-06-23-digital.pdf'), 'remittance.pdf', 'application/pdf', null, true);
}

function previewRemittance(string $text): array
{
    remittanceReading($text);

    return test()->post('/admin/reconciliation/preview', ['file' => remittancePdf()])->assertOk()->json();
}

/** Preview it, then commit what the preview suggested, as the page does. */
function commitRemittance(string $text, array $changes = [])
{
    $lines = previewRemittance($text)['sessions'][0]['lines'];
    $matches = collect($lines)->where('already_paid', false)->pluck('entry_ids', 'key')->all();

    return test()->post('/admin/reconciliation/commit', ['file' => remittancePdf(), 'matches' => array_replace($matches, $changes)]);
}

function paidPupils(): array
{
    return ExamEntry::whereNotNull('commission_paid_at')->orderBy('id')->pluck('candidate_name')->all();
}

test('each booking is matched to its pupil, and only the far-off one asks to be checked', function () {
    rockSession();
    $session = previewRemittance(DECEMBER)['sessions'][0];
    $names = collect($session['pupils'])->pluck('name', 'id');

    expect(collect($session['lines'])->mapWithKeys(fn ($l) => [$l['booking_number'] => $names->only($l['entry_ids'])->values()->all()])->all())->toBe([
        '1-18851229516' => ['Drums Three A'], '1-19677946323' => ['Guitar Initial'], '1-19114776553' => ['Guitar Three'],
        '1-18850148542' => ['Drums Three B'], '1-19280929508' => ['Singing Two'], '1-19679146119' => ['Sat Before Eight'],
        '1-19036435947' => ['Bass Initial'], '1-19475218390' => ['Singing Eight'],
    ])->and(collect($session['lines'])->where('certainty', '!=', 'sure')->pluck('booking_number')->values()->all())->toBe(['1-19679146119']);
});

test('only the pupils Trinity paid for are marked, and the session is not paid yet', function () {
    $order = rockSession();

    commitRemittance(DECEMBER)->assertSessionHas('success', 'Reconciled remittance dated 2026-12-17: 8 Rock & Pop pupil(s) marked paid.');

    expect(paidPupils())->toBe(array_slice(array_keys(PUPILS), 0, 8))
        ->and($order->refresh()->isPaid())->toBeFalse()
        ->and((float) $order->commission_paid_amount)->toBe(190.96)
        ->and((float) ExamEntry::firstWhere('candidate_name', 'Singing Two')->commission_paid_amount)->toBe(19.04);
});

test('a later remittance pays the rest in one booking, and the session is then paid', function () {
    $order = rockSession();
    commitRemittance(DECEMBER);

    $line = previewRemittance(JANUARY)['sessions'][0]['lines'][0];
    expect($line['entry_ids'])->toHaveCount(7)->and($line['certainty'])->toBe('sure');

    commitRemittance(JANUARY)->assertSessionHas('success');

    expect(paidPupils())->toHaveCount(15)
        ->and($order->refresh()->commission_paid_at->toDateString())->toBe('2027-01-26')
        ->and((float) $order->commission_paid_amount)->toBe(334.60)
        ->and((float) $order->commission_amount)->toBe(119.50)
        ->and((float) ExamEntry::firstWhere('candidate_name', 'Rox Seven')->commission_paid_amount)->toBe(17.08);
});

test('a pupil who used a permit is left out when the amount says so', function () {
    rockSession();
    commitRemittance(DECEMBER);
    commitRemittance(str_replace('143.64', '126.56', JANUARY))->assertSessionHas('success');

    expect(ExamEntry::whereNull('commission_paid_at')->pluck('candidate_name')->all())->toBe(['Rox Seven']);
});

test('the same PDF twice changes nothing', function () {
    $order = rockSession();
    commitRemittance(DECEMBER);

    $again = previewRemittance(DECEMBER);
    expect($again['can_commit'])->toBeFalse()
        ->and(collect($again['sessions'][0]['lines'])->every('already_paid', true))->toBeTrue();

    commitRemittance(DECEMBER)->assertSessionHas('success');
    expect(paidPupils())->toHaveCount(8)->and((float) $order->refresh()->commission_paid_amount)->toBe(190.96);
});

test('Paul can change who a booking is for', function () {
    rockSession();
    $lines = collect(previewRemittance(DECEMBER)['sessions'][0]['lines']);
    $rox = ExamEntry::firstWhere('candidate_name', 'Rox One');

    commitRemittance(DECEMBER, [$lines->firstWhere('booking_number', '1-19280929508')['key'] => [$rox->id]]);

    expect(paidPupils())->toContain('Rox One')->not->toContain('Singing Two');
});

test('nothing is saved when a booking has no pupil, or one chosen twice or from elsewhere', function (Closure $wrong) {
    $order = rockSession();
    $lines = previewRemittance(DECEMBER)['sessions'][0]['lines'];

    commitRemittance(DECEMBER, [$lines[7]['key'] => $wrong($lines)])->assertSessionHasErrors('file');

    expect(paidPupils())->toBe([])->and($order->refresh()->commission_paid_amount)->toBeNull();
})->with([
    'nobody' => [fn () => []],
    'twice' => [fn ($lines) => $lines[0]['entry_ids']],
    'another order' => [fn () => [ExamEntry::create(['order_id' => Order::factory()->create()->id, 'candidate_name' => 'Stranger', 'fee' => 138])->id]],
]);

test('a session with no pupils on the site has to have them imported first', function () {
    $order = Order::factory()->create(['trinity_order_number' => SESSION, 'commission_paid_at' => null]);
    $preview = previewRemittance(DECEMBER);

    expect($preview['can_commit'])->toBeFalse()->and($preview['warnings'][0])->toContain('Import its enrolment list first');
    $this->post('/admin/reconciliation/commit', ['file' => remittancePdf()])->assertSessionHasErrors('file');
    expect($order->refresh()->commission_paid_at)->toBeNull();
});

test('a session already marked paid as a whole is left alone', function () {
    $order = rockSession(['commission_paid_at' => '2026-12-10', 'commission_paid_amount' => 334.60]);
    commitRemittance(DECEMBER)->assertSessionHas('success');

    expect(paidPupils())->toBe([])->and($order->refresh()->commission_paid_at->toDateString())->toBe('2026-12-10');
});

test('one payment for the rest of a part-paid session is added to what came before', function () {
    $order = rockSession();
    commitRemittance(DECEMBER);
    remittanceReading("Remittance Date26 January 2027\n71-120Your Account code with us:\n143.6410 December 2026 1-18850002138 CET000700\tGBP\t143.64\n143.64Total Amount (GBP):\n");
    $this->post('/admin/reconciliation/commit', ['file' => remittancePdf()])->assertSessionHas('success');

    expect((float) $order->refresh()->commission_paid_amount)->toBe(334.60)->and($order->isPaid())->toBeTrue();
});

test('the Orders pages say how many pupils are paid and what is still to come', function () {
    $order = rockSession();
    commitRemittance(DECEMBER);

    $this->get('/admin/orders')->assertInertia(fn ($page) => $page
        ->where('orders.data.0.pupils_paid', 8)
        ->where('orders.data.0.pupils_due', 15)
        ->where('orders.data.0.is_paid', false)
        ->where('summary.total_paid', '190.96')
        ->where('summary.total_unpaid', '51.30'));

    $this->get("/admin/orders/{$order->id}")->assertInertia(fn ($page) => $page
        ->where('order.pupils_paid', 8)
        ->where('order.exam_entries', fn ($entries) => collect($entries)->firstWhere('student_name', 'Singing Two')['trinity_paid'] === '£19.04 on 17 Dec 2026'
            && collect($entries)->firstWhere('student_name', 'Rox One')['trinity_paid'] === 'Not yet'));
});

test('a teacher’s commission is confirmed only for the pupils Trinity has paid for', function () {
    $this->travelTo('2027-04-28');
    ExamContact::create(['name' => 'Tina Teacher', 'email' => 'tina@example.test'])->addType('teacher');
    CommissionMember::create([
        'name' => 'Tina Teacher', 'email' => 'tina@example.test', 'joining_as' => 'teacher', 'school_name' => '', 'pupils_per_year' => '10+',
        'rules_version' => 1, 'rules_agreed' => ['version' => 1, 'sections' => []], 'agreed_at' => '2027-01-04 09:00:00',
    ]);
    rockSession(['requested_start_date' => '2027-03-06'], ['applicant_email' => 'tina@example.test', 'exam_date' => '2027-03-06', 'booked_on' => '2027-01-20']);
    commitRemittance(DECEMBER);

    $states = array_count_values(array_column(app(CommissionLedger::class)->forEmail('tina@example.test')['rows'], 'state'));
    expect($states)->toEqual(['confirmed' => 8, 'waiting' => 7]);
});

test('two pupils who fit equally well are never called sure', function () {
    $match = fn (array $lines, array $pupils) => (new BookingMatcher())->match($lines, $pupils);
    $twins = [['id' => 1, 'number' => '1-500000100', 'pence' => 1900], ['id' => 2, 'number' => '1-500000200', 'pence' => 1900]];

    expect($match([['booking_number' => '1-500000900', 'pence' => 1900]], $twins))->toBe([['entry_ids' => [2], 'certainty' => 'check']])
        ->and($match([['booking_number' => '1-500000900', 'pence' => 1234]], $twins))->toBe([['entry_ids' => [], 'certainty' => 'choose']])
        ->and($match([['booking_number' => '1-900000000', 'pence' => 1900]], $twins))->toBe([['entry_ids' => [], 'certainty' => 'choose']]);
});

test('the preview’s own sums hold', function () {
    $process = new Process(['node', '--import', './tests/js/register-alias.mjs', '--test', 'tests/js/remittanceMatches.test.ts'], base_path());
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getOutput().$process->getErrorOutput());
});

test('the 28% is written down once', function () {
    // The seeder makes up a pretend quarter for a local copy.
    $allowed = ['app/Models/Order.php', 'database/seeders/FakeQuarterEndSeeder.php'];

    expect(guardOffenders('/FACE_TO_FACE_GROSS_PERCENT\s*=|\b0\.28\b/', $allowed))->toBe([]);
});
