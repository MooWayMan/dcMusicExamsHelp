<?php

// tests/Feature/BlankApplicantImportTest.php
//
// Some Trinity enrolment rows leave one side of the booker blank:
//   - Clayton Lo (order 1-19036185431): Applicant columns blank, Submitter
//     (his teacher Daniel Rogers) filled in.
//   - Face-to-face exports: no Submitter columns, Applicant filled in.
// A blank name is the same booker, not a different person, so the import
// must not demand an Applicant Email. Two real names that differ still must.

use App\Models\Order;
use App\Services\TrinityCsvImporter;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(\Database\Seeders\LookupSeeder::class);
    Order::create([
        'trinity_order_number' => '1-19036185431',
        'order_status' => 'Delivered',
        'subject_area' => 'Music',
        'delivery_method' => 'Digital',
        'requested_start_date' => '2026-09-21',
    ]);
});

function blankApplicantSummary(TrinityCsvImporter $importer): array
{
    $h = "Subject Area\tSyllabus\tExamination Date\tExamination\tCandidate Number\tCandidate\tSchool\t"
        ."Teacher First Name\tTeacher Last Name\tStatus\tResult\tDigital Certificate ID\tOrder Number\tExaminer";
    $r = "Rock and Pop\tRock and Pop (Digital)\t01/10/2026\tRock and Pop Grade 4 (Digital)\t"
        ."1-15280254974\tClayton Lo\t\t\t\tCertificate Printed\tPass\t\t1-19036185431\t";

    return $importer->parseSummary($h."\n".$r."\n");
}

function blankApplicantEnrolment(TrinityCsvImporter $importer, array $submitter, array $applicant): array
{
    $h = "Examination\tSubject\tCandidate Number\tCandidate Name\tEnrolment Date\tPrice\t"
        ."Submitter Last Name\tSubmitter First Name\tSubmitter Email Address\t"
        ."Applicant Id\tApplicant Last Name\tApplicant First Name";
    $r = "Rock and Pop Grade 4 (Digital)\tDrums\t1-15280254974\tClayton Lo\t21/09/2026 14:22:53\t£0.00\t"
        ."{$submitter[1]}\t{$submitter[0]}\t{$submitter[2]}\t\t{$applicant[1]}\t{$applicant[0]}";

    return $importer->parseEnrolment($h."\n".$r."\n", '1-15280254974');
}

$warning = 'Applicant Email is required because Submitter and Applicant names differ.';

test('a blank applicant takes the submitter, so no email is demanded', function () use ($warning) {
    $importer = new TrinityCsvImporter();
    $enrol = blankApplicantEnrolment($importer, ['Daniel', 'Rogers', 'exams@pulsemusicliverpool.com'], ['', '']);

    expect($enrol['applicant_name'])->toBe('Daniel Rogers');

    $preview = $importer->previewCandidate($enrol, blankApplicantSummary($importer), 71, null, null);
    expect($preview['warnings'])->not->toContain($warning);
});

test('a blank submitter takes the applicant, so no email is demanded', function () use ($warning) {
    $importer = new TrinityCsvImporter();
    $enrol = blankApplicantEnrolment($importer, ['', '', ''], ['Peter', 'Litman']);

    expect($enrol['submitter_name'])->toBe('Peter Litman');

    $preview = $importer->previewCandidate($enrol, blankApplicantSummary($importer), 71, null, null);
    expect($preview['warnings'])->not->toContain($warning);
});

test('two real names that differ still need the applicant email', function () use ($warning) {
    $importer = new TrinityCsvImporter();
    $enrol = blankApplicantEnrolment($importer, ['Maria', 'Nielsen', 'mkn21@me.com'], ['Natasha', 'Gill']);

    $preview = $importer->previewCandidate($enrol, blankApplicantSummary($importer), 71, null, null);
    expect($preview['warnings'])->toContain($warning);
});

// Face-to-face rows also leave Subject blank: the instrument is only inside
// Examination. Daisy Miller's "Classical Guitar Grade 4" previewed as
// Instrument '' (29 Nov 2026); Peter Litman's diploma is "FTCL Recital (Organ)".

test('a face-to-face row with no Subject takes its instrument from Examination', function (string $examination, string $instrument) {
    $importer = new TrinityCsvImporter();
    $h = "Examination\tSubject\tCandidate Number\tCandidate Name\tPrice\tApplicant Id\tApplicant Last Name\tApplicant First Name\tEmail Address";
    $r = "{$examination}\t\t1-15280254974\tClayton Lo\t£86.00\t1-2376852-112\tRogers\tDaniel\trogers@pulsemusicliverpool.com";
    $enrol = $importer->parseEnrolment($h."\n".$r."\n", '1-15280254974');

    $preview = $importer->previewCandidate($enrol, blankApplicantSummary($importer), 73, null, null);

    expect($preview['warnings'])->not->toContain("Instrument '' not in our map — will be stored in notes.")
        ->and(TrinityCsvImporter::instrumentMap()[$enrol['subject']] ?? null)->toBe($instrument);
})->with([
    'graded' => ['Classical Guitar Grade 4', 'Guitar (Classical)'],
    'diploma' => ['FTCL Recital (Organ)', 'Organ'],
]);


// Peter Litman's FTCL recital: Result "Fail", one section marked 0. A zero
// with a result is a real mark, so he must leave Pending Results.
test('a result with a total of 0 is stored as 0, not left pending', function () {
    Order::create([
        'trinity_order_number' => '1-16044465878',
        'order_status' => 'Delivered',
        'subject_area' => 'Music',
        'delivery_method' => 'Default',
        'requested_start_date' => '2026-07-10',
    ]);
    $importer = new TrinityCsvImporter();
    $sh = "Subject Area\tSyllabus\tExamination Date\tExamination\tCandidate Number\tCandidate\tSchool\t"
        ."Teacher First Name\tTeacher Last Name\tStatus\tResult\tDigital Certificate ID\tOrder Number\tExaminer";
    $sr = "Music\tFTCL\t10/07/2026\tFTCL Recital (Organ)\t1-17563486833\tPeter Litman\t\t\t\tCertificate Printed\tFail\t\t1-16044465878\t";
    $summary = $importer->parseSummary($sh."\n".$sr."\n");
    $eh = "Examination\tSubject\tCandidate Number\tCandidate Name\tPrice\tApplicant Id\tApplicant Last Name\tApplicant First Name";
    $er = "FTCL Recital (Organ)\t\t1-17563486833\tPeter Edward Litman\t£0.00\t1-17563486833\tLitman\tPeter";
    $enrol = $importer->parseEnrolment($eh."\n".$er."\n", '1-17563486833');

    $importer->commitCandidate($enrol, $summary, 0, null, null, null);

    $entry = \App\Models\ExamEntry::where('candidate_number', '1-17563486833')->sole();
    expect($entry->score)->toBe(0)
        ->and($entry->result)->toBe('Fail')
        ->and($entry->instrument?->name)->toBe('Organ');
});

test('an Applicant Email column added to the Enrolment file counts as the typed email', function () use ($warning) {
    $importer = new TrinityCsvImporter();
    $h = "Examination\tSubject\tCandidate Number\tCandidate Name\tEnrolment Date\tPrice\t"
        ."Submitter Last Name\tSubmitter First Name\tSubmitter Email Address\t"
        ."Applicant Id\tApplicant Last Name\tApplicant First Name\tApplicant Email";
    $r = "Rock and Pop Grade 4 (Digital)\tDrums\t1-15280254974\tClayton Lo\t21/09/2026 14:22:53\t£0.00\t"
        ."Rogers\tDaniel\texams@pulsemusicliverpool.com\t\tLo\tMay\tmay@example.com";
    $enrol = $importer->parseEnrolment($h."\n".$r."\n", '1-15280254974');

    expect($enrol['applicant_email'])->toBe('may@example.com');

    $preview = $importer->previewCandidate($enrol, blankApplicantSummary($importer), 71, null, null);
    expect($preview['warnings'])->not->toContain($warning);
    expect($preview['candidate']['applicant_email'])->toBe('may@example.com');
});
