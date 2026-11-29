<?php

// tests/Feature/Admin/FolderImportTest.php
//
// Bulk import of a whole quarter's download folder: one folder per order
// (its Enrolment), one sub-folder per candidate with a result (Summary +
// Marksheet, Enrolment optional). Files are sorted by header, not by name.

use App\Models\ExamEntry;
use App\Models\Order;
use App\Models\User;
use App\Services\TrinityFolderImport;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

const FOLDER_ORDER = '1-17521428644';
const FOLDER_ALICE = '1-17521423974';

beforeEach(function (): void {
    $this->seed(\Database\Seeders\LookupSeeder::class);
    $this->order = Order::factory()->create([
        'trinity_order_number' => FOLDER_ORDER,
        'delivery_method' => 'digital',
        'commission_rate' => 20,
        'commission_amount' => null,
        'created_by_contact_id' => null,
    ]);
});

function folderEnrolment(): string
{
    return file_get_contents(base_path('tests/fixtures/enrolment/enrolment-list-sample.tsv'));
}

function folderSummary(string $candidate = FOLDER_ALICE, string $name = 'Alice Tester'): string
{
    $h = "Subject Area\tSyllabus\tExamination Date\tExamination\tCandidate Number\tCandidate\tSchool\t"
        ."Teacher First Name\tTeacher Last Name\tStatus\tResult\tDigital Certificate ID\tOrder Number\tExaminer";
    $r = "Rock and Pop\tRock and Pop (Digital)\t01/10/2026\tRock and Pop Grade 1 (Digital)\t"
        ."{$candidate}\t{$name}\t\t\t\tCertificate Printed\tDistinction\t\t".FOLDER_ORDER."\t";

    return $h."\n".$r."\n";
}

function folderMarksheet(): string
{
    return "Section #\tMark\tSection\tMax\n1\t30\tSong 1\t33\n2\t28\tSong 2\t33\n3\t29\tSong 3\t34\n";
}

/** One candidate's own Enrolment whose Applicant differs from the Submitter. */
function folderParentEnrolment(): string
{
    $h = "Examination\tSubject\tCandidate Number\tCandidate Name\tEnrolment Date\tPrice\t"
        ."Submitter Last Name\tSubmitter First Name\tSubmitter Email Address\t"
        ."Applicant Id\tApplicant Last Name\tApplicant First Name";
    $r = "Rock and Pop Grade 1 (Digital)\tDrums\t".FOLDER_ALICE."\tAlice Tester\t04/06/2026 00:00:00\t£55.00\t"
        ."Teacher\tAlex\tteacher@example.com\t\tTester\tMum";

    return $h."\n".$r."\n";
}

/** @return list<array{path: string, contents: string}> */
function folderFiles(bool $ownEnrolment = false): array
{
    $alice = 'Trinity Q4 2026/'.FOLDER_ORDER.'/Alice Tester';
    $files = [
        ['path' => 'Trinity Q4 2026/'.FOLDER_ORDER.'/Enrolment.csv', 'contents' => folderEnrolment()],
        // Names deliberately swapped: sorting must go by header.
        ['path' => "$alice/Summary.csv", 'contents' => folderMarksheet()],
        ['path' => "$alice/Marksheet.csv", 'contents' => folderSummary()],
        ['path' => 'Trinity Q4 2026/.DS_Store', 'contents' => 'junk'],
    ];
    if ($ownEnrolment) {
        $files[] = ['path' => "$alice/Enrolment.csv", 'contents' => folderParentEnrolment()];
    }

    return $files;
}

function folderPayload(array $files): array
{
    return array_map(fn ($f) => ['path' => $f['path'], 'contents' => base64_encode($f['contents'])], $files);
}

test('files are grouped by header into one order and one candidate', function () {
    $groups = (new TrinityFolderImport())->group(folderFiles());

    expect($groups['orders'])->toHaveCount(1);
    expect($groups['orders'][0]['order_number'])->toBe(FOLDER_ORDER);
    expect($groups['candidates'])->toHaveCount(1);
    expect($groups['candidates'][0]['enrolment'])->toBe(folderEnrolment()); // the order folder's, one level up
    expect($groups['ignored'])->toBe(['Trinity Q4 2026/.DS_Store']);
});

test('preview lists the order and the candidate with a suggested role', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $res = $this->actingAs($admin)
        ->postJson('/admin/imports/preview-folder', ['files' => folderPayload(folderFiles())])
        ->assertOk()
        ->assertJsonPath('orders.0.order_number', FOLDER_ORDER)
        ->assertJsonPath('orders.0.found', true)
        ->assertJsonPath('orders.0.to_create', 14)
        ->assertJsonPath('candidates.0.candidate_name', 'Alice Tester')
        ->assertJsonPath('candidates.0.score', 87)
        ->assertJsonPath('candidates.0.needs_email', false);

    expect($res->json('candidates.0.error'))->toBeNull();
});

test('a candidate whose own Enrolment names a different applicant needs an email', function () {
    $preview = (new TrinityFolderImport())->preview(folderFiles(ownEnrolment: true));

    expect($preview['candidates'][0]['needs_email'])->toBeTrue();
    expect($preview['candidates'][0]['applicant_name'])->toBe('Mum Tester');
});

test('commit adds every order entry, then fills in the result', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $key = 'Trinity Q4 2026/'.FOLDER_ORDER.'/Alice Tester';

    $this->actingAs($admin)
        ->postJson('/admin/imports/commit-folder', [
            'files' => folderPayload(folderFiles()),
            'decisions' => [$key => ['role' => 'teacher', 'teacher_name' => 'Alex Teacher']],
        ])
        ->assertOk()
        ->assertJsonPath('orders', 1)
        ->assertJsonPath('candidates', 1)
        ->assertJsonPath('skipped', []);

    $entries = ExamEntry::where('order_id', $this->order->id)->get();
    expect($entries)->toHaveCount(14); // no duplicate for Alice
    expect($entries->whereNotNull('score'))->toHaveCount(1);
    expect((int) $entries->firstWhere('candidate_number', FOLDER_ALICE)->score)->toBe(87);
});

test('a candidate with no role chosen is skipped, the order still goes in', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->postJson('/admin/imports/commit-folder', [
            'files' => folderPayload(folderFiles()),
            'decisions' => [],
        ])
        ->assertOk()
        ->assertJsonPath('orders', 1)
        ->assertJsonPath('candidates', 0)
        ->assertJsonPath('skipped.0.reason', 'No booking role chosen.');

    expect(ExamEntry::where('order_id', $this->order->id)->whereNotNull('score')->count())->toBe(0);
    expect(ExamEntry::where('order_id', $this->order->id)->count())->toBe(14);
});

test('folder import requires an admin', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($teacher)
        ->postJson('/admin/imports/preview-folder', ['files' => folderPayload(folderFiles())])
        ->assertForbidden();
});
