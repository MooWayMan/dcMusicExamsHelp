<?php

// tests/Feature/Admin/MyTrinityBookersTest.php
//
// Rock & Pop face-to-face bookers, read off a paste of the MyTrinity session
// page (App\Services\MyTrinityBookers). Order 1-18850002138, 17 Dec 2026:
// Trinity Online named "School Of Rox" with no email, so Roxanne Twomey's
// seven candidates were linked to nobody. The pastes below are shaped like the
// real page: the Bookings tab, then the Enrolments tab.

use App\Models\ExamContact;
use App\Models\ExamEntry;
use App\Models\Order;
use App\Models\User;
use App\Services\MyTrinityBookers;
use App\Services\TeacherEntries;
use App\Services\TrinityCsvImporter;
use Illuminate\Support\Carbon;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

const MYT_ROX = 'TCL/F2F/20261028/120/250163582';
const MYT_CLPA = 'TCL/F2F/20260909/120/250154801';
const MYT_PARENT = 'TCL/F2F/20261005/120/250158986';
const MYT_ELSEWHERE = 'TCL/F2F/20990101/120/999999999';

function mytrinityPaste(): string
{
    return implode("\n", [
        'BOOKING NUMBER	CREATED BY	CONFIRMED	STATUS	AMOUNT',
        'BN0112257-0002	Chloe Louise Performing Arts (Teacher)	01/01	Results ready	£76.00',
        'BN0112257-0009	Carly Rowlands	01/01	Results ready	£68.00',
        'BN0112257-0013	Roxanne Twomey (Teacher)	07/07	Results ready	£513.00',
        '',
        'FIRST NAME SURNAME(S) EMAIL INSTRUMENT LEVEL BOOKING NO. EXAM TIME DURATION ENROLMENT ID OTHER STATUS TOTAL PRICE',
        'Callum', '', 'Bisson', '', 'CLPA.enquiries@gmail.com', '', 'Drums', '', 'Grade 3',
        'BN0112257-0002', '12:23', '05 Dec 2026', '15', MYT_CLPA, '', 'CP', '', 'Results ready', '£76.00',
        'Theadora', '', 'Rowlands', '', 'crrowlands@outlook.com', '', 'Vocals', '', 'Grade 2',
        'BN0112257-0009', '13:38', '05 Dec 2026', '15', MYT_PARENT, '', 'Results ready', '£68.00',
        "Archie\tBartels\tschoolofrox@hotmail.com\tGuitar\tGrade 2\tBN0112257-0013\t10:00 05 Dec 2026\t15\t".MYT_ROX."\tResults ready\t£68.00",
        "Someone\tElse\tother@example.com\tBass\tInitial\tBN0112257-0099\t14:00 05 Dec 2026\t13\t".MYT_ELSEWHERE."\tResults ready\t£55.00",
    ]);
}

function mytrinityOrder(): Order
{
    $order = Order::factory()->create([
        'trinity_order_number' => '1-18850002138',
        'delivery_method' => 'Default',
        'subject_area' => 'Rock and Pop',
        'requested_start_date' => '2026-12-05',
        'created_by_contact_id' => null,
    ]);

    foreach ([
        [MYT_ROX, 'Archie Bartels', 71],
        [MYT_CLPA, 'Callum Bisson', 72],
        [MYT_PARENT, 'Theadora Rose Rowlands', 80],
    ] as [$reference, $name, $score]) {
        ExamEntry::create([
            'order_id' => $order->id,
            'candidate_number' => 'C-'.$score,
            'enrolment_reference' => $reference,
            'candidate_name' => $name,
            'grade' => '2',
            'score' => $score,
            'result' => 'Pass',
            'exam_date' => '2026-12-05',
        ]);
    }

    return $order;
}

function roxanne(): ExamContact
{
    $rox = ExamContact::create(['name' => 'Roxanne Twomey', 'email' => 'schoolofrox@hotmail.com', 'source' => 'trinity_csv']);
    $rox->addType('teacher');

    return $rox;
}

// ── Reading the paste ────────────────────────────────────────────────

test('the Enrolments tab gives each Enrolment ID its booking number and email', function () {
    $rows = app(MyTrinityBookers::class)->parseEnrolments(mytrinityPaste());

    expect($rows)->toHaveCount(4)
        ->and($rows[MYT_ROX])->toBe(['enrolment_reference' => MYT_ROX, 'booking_number' => 'BN0112257-0013', 'email' => 'schoolofrox@hotmail.com'])
        ->and($rows[MYT_CLPA]['email'])->toBe('clpa.enquiries@gmail.com')
        ->and($rows[MYT_PARENT]['booking_number'])->toBe('BN0112257-0009');
});

test('the Bookings tab says who booked and marks teachers; enrolment rows are not read as bookings', function () {
    $bookings = app(MyTrinityBookers::class)->parseBookings(mytrinityPaste());

    expect($bookings)->toHaveCount(3)
        ->and($bookings['BN0112257-0013'])->toBe(['name' => 'Roxanne Twomey', 'is_teacher' => true])
        ->and($bookings['BN0112257-0009'])->toBe(['name' => 'Carly Rowlands', 'is_teacher' => false])
        ->and($bookings)->not->toHaveKey('BN0112257-0099');
});

// ── Preview and apply ────────────────────────────────────────────────

test('preview shows what will be filled and saves nothing', function () {
    $order = mytrinityOrder();
    roxanne();

    $plan = app(MyTrinityBookers::class)->plan($order, mytrinityPaste());

    expect($plan['changes'])->toBe(3)
        ->and($plan['unmatched'])->toBe(1)
        ->and($plan['without_reference'])->toBe(0)
        ->and(collect($plan['rows'])->firstWhere('enrolment_reference', MYT_ROX)['teacher'])->toMatchArray(['name' => 'Roxanne Twomey', 'new' => false])
        ->and(collect($plan['rows'])->firstWhere('enrolment_reference', MYT_CLPA)['teacher'])->toMatchArray(['name' => 'Chloe Louise Performing Arts', 'new' => true])
        ->and(collect($plan['rows'])->firstWhere('enrolment_reference', MYT_PARENT)['teacher'])->toBeNull()
        ->and(ExamEntry::whereNotNull('applicant_email')->count())->toBe(0)
        ->and(ExamContact::count())->toBe(1);
});

test('round trip: after apply, Roxanne\'s candidate is on her dashboard list', function () {
    $order = mytrinityOrder();
    $rox = roxanne();

    $done = app(MyTrinityBookers::class)->apply($order, mytrinityPaste());

    expect($done)->toBe(['entries_updated' => 3, 'teachers_linked' => 2, 'contacts_created' => 1]);

    $archie = ExamEntry::where('enrolment_reference', MYT_ROX)->first();
    expect($archie->teacher_contact_id)->toBe($rox->id)
        ->and($archie->teacher_name)->toBe('Roxanne Twomey')
        ->and($archie->booking_role)->toBe('teacher')
        ->and($archie->applicant_email)->toBe('schoolofrox@hotmail.com')
        ->and($archie->score)->toBe(71);

    $mine = app(TeacherEntries::class)
        ->forContact($rox, Carbon::parse('2026-01-01'), Carbon::parse('2026-12-31'))
        ->pluck('candidate_name');
    expect($mine->all())->toBe(['Archie Bartels']);
});

test('a teacher with no contact gets one, typed teacher; a parent booking links no teacher', function () {
    $order = mytrinityOrder();
    roxanne();

    app(MyTrinityBookers::class)->apply($order, mytrinityPaste());

    $clpa = ExamContact::findByEmail('clpa.enquiries@gmail.com');
    expect($clpa->name)->toBe('Chloe Louise Performing Arts')
        ->and($clpa->hasType('teacher'))->toBeTrue()
        ->and(ExamEntry::where('enrolment_reference', MYT_CLPA)->value('teacher_contact_id'))->toBe($clpa->id);

    $theadora = ExamEntry::where('enrolment_reference', MYT_PARENT)->first();
    expect($theadora->applicant_email)->toBe('crrowlands@outlook.com')
        ->and($theadora->teacher_contact_id)->toBeNull()
        ->and($theadora->booking_role)->toBeNull();
});

test('nothing already set is overwritten, and a second apply changes nothing', function () {
    $order = mytrinityOrder();
    $rox = roxanne();
    $vicki = ExamContact::create(['name' => 'Vicki Hambleton', 'email' => 'vcrane14@yahoo.co.uk']);
    ExamEntry::where('enrolment_reference', MYT_ROX)->update([
        'applicant_email' => 'kept@example.com',
        'teacher_contact_id' => $vicki->id,
        'teacher_name' => 'Vicki Hambleton',
        'booking_role' => 'parent',
    ]);

    $service = app(MyTrinityBookers::class);
    $service->apply($order, mytrinityPaste());

    $archie = ExamEntry::where('enrolment_reference', MYT_ROX)->first();
    expect($archie->applicant_email)->toBe('kept@example.com')
        ->and($archie->teacher_contact_id)->toBe($vicki->id)
        ->and($archie->booking_role)->toBe('parent');

    expect($service->plan($order, mytrinityPaste())['changes'])->toBe(0)
        ->and($service->apply($order, mytrinityPaste()))->toBe(['entries_updated' => 0, 'teachers_linked' => 0, 'contacts_created' => 0])
        ->and(ExamContact::count())->toBe(3)
        ->and($rox->fresh()->name)->toBe('Roxanne Twomey');
});

test('candidates without an Enrolment ID are counted, not guessed by name', function () {
    $order = mytrinityOrder();
    ExamEntry::query()->update(['enrolment_reference' => null]);

    $plan = app(MyTrinityBookers::class)->plan($order, mytrinityPaste());

    expect($plan['changes'])->toBe(0)
        ->and($plan['unmatched'])->toBe(4)
        ->and($plan['without_reference'])->toBe(3);
});

// ── The admin routes ─────────────────────────────────────────────────

test('admin preview and apply over HTTP', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $order = mytrinityOrder();
    roxanne();

    $this->actingAs($admin)
        ->postJson("/admin/orders/{$order->id}/mytrinity-bookers/preview", ['text' => mytrinityPaste()])
        ->assertOk()
        ->assertJsonPath('changes', 3);

    $this->actingAs($admin)
        ->postJson("/admin/orders/{$order->id}/mytrinity-bookers/apply", ['text' => mytrinityPaste()])
        ->assertOk()
        ->assertJsonPath('teachers_linked', 2);
});

test('a paste with no Enrolment IDs is refused with a message', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $order = mytrinityOrder();

    $this->actingAs($admin)
        ->postJson("/admin/orders/{$order->id}/mytrinity-bookers/preview", ['text' => 'nothing useful here'])
        ->assertStatus(422)
        ->assertJsonPath('error', fn ($m) => str_contains($m, 'Enrolment IDs'));
});

test('a teacher account cannot use it', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $order = mytrinityOrder();

    $this->actingAs($teacher)
        ->postJson("/admin/orders/{$order->id}/mytrinity-bookers/apply", ['text' => mytrinityPaste()])
        ->assertForbidden();
});

// ── The enrolment-list import saves the Enrolment ID ─────────────────

test('the Trinity Online enrolment list saves each candidate\'s Enrolment ID, and fills it on a re-import', function () {
    $order = Order::factory()->create(['trinity_order_number' => '1-18850002138', 'commission_rate' => 10]);
    $tsv = implode("\n", [
        "Unique Electronic Reference\tCandidate Number\tCandidate Name\tApplicant Last Name\tApplicant First Name\tEmail Address\tExamination\tPrice",
        MYT_ROX."\t1-19689395464\tArchie Bartels\tRox\tSchool Of\t\tRock and Pop Guitar Grade 2\t£68.00",
        "\t\t \t\t\t\tCentre Commission - Rock and Pop Guitar\t(£19.04)",
    ]);
    $importer = app(TrinityCsvImporter::class);

    expect($importer->parseEnrolmentList($tsv)[0]['enrolment_reference'])->toBe(MYT_ROX);

    $importer->commitEnrolmentList($tsv, '1-18850002138', null);
    expect(ExamEntry::where('order_id', $order->id)->value('enrolment_reference'))->toBe(MYT_ROX);

    ExamEntry::query()->update(['enrolment_reference' => null]);
    $importer->commitEnrolmentList($tsv, '1-18850002138', null);
    expect(ExamEntry::where('order_id', $order->id)->value('enrolment_reference'))->toBe(MYT_ROX);
});
