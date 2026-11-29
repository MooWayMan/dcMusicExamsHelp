<?php

// tests/Feature/TrinitySubjectInstrumentsTest.php
//
// Every subject on Trinity's enrolment list (Mass Enrolment Spreadsheet,
// Lookup sheet) must import as an instrument of its own, spelled as Trinity
// spells it, because Trinity's certificate and the app's own certificate
// both print it. Arran Cameron's "Scottish Traditional Fiddle" (29 Nov 2026)
// is the case that found the gap: it landed in notes with no instrument.

use App\Models\ExamEntry;
use App\Models\Instrument;
use App\Models\Order;
use App\Services\TrinityCsvImporter;
use App\Services\UnmappedInstrumentRepair;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

// Live started from LookupSeeder; the 2026_11_29 migration adds the rest.
beforeEach(function (): void {
    $this->seed(\Database\Seeders\LookupSeeder::class);
});

function trinitySubjectList(): array
{
    return json_decode(file_get_contents(base_path('tests/fixtures/trinity-subjects.json')), true)['subjects'];
}

function subjectEntry(?string $instrument, ?string $notes, string $candidate = '1-99'): ExamEntry
{
    $order = Order::firstOrCreate(['trinity_order_number' => '1-SUBJECTS'], [
        'order_status' => 'Delivered',
        'subject_area' => 'Music',
        'delivery_method' => 'Digital',
        'requested_start_date' => '2026-07-01',
    ]);

    return ExamEntry::create([
        'order_id' => $order->id,
        'candidate_number' => $candidate,
        'candidate_name' => 'Test Candidate',
        'instrument_id' => $instrument ? Instrument::where('name', $instrument)->value('id') : null,
        'notes' => $notes,
    ]);
}

test('every subject on Trinity\'s enrolment list maps to an instrument that exists', function () {
    $map = TrinityCsvImporter::instrumentMap();

    foreach (trinitySubjectList() as $subject) {
        expect($map)->toHaveKey($subject);
        expect(Instrument::where('name', $map[$subject])->exists())->toBeTrue("{$subject} → {$map[$subject]} has no instrument row");
    }
});

test('subjects Trinity examines separately keep their own instrument', function () {
    $map = TrinityCsvImporter::instrumentMap();

    expect($map['Scottish Traditional Fiddle'])->toBe('Scottish Traditional Fiddle')
        ->and($map['Jazz Clarinet'])->toBe('Jazz Clarinet')
        ->and($map['Acoustic Guitar'])->toBe('Guitar (Acoustic)')
        ->and($map['Classical Guitar'])->toBe('Guitar (Classical)')
        ->and($map['Bass Trombone'])->toBe('Bass Trombone');
});

test('a fiddle result now imports with its instrument and no note', function () {
    Order::create([
        'trinity_order_number' => '1-18209834764',
        'order_status' => 'Delivered',
        'subject_area' => 'Music',
        'delivery_method' => 'Digital',
        'requested_start_date' => '2026-07-15',
    ]);

    $h = "Subject Area\tSyllabus\tExamination Date\tExamination\tCandidate Number\tCandidate\tSchool\t"
        ."Teacher First Name\tTeacher Last Name\tStatus\tResult\tDigital Certificate ID\tOrder Number\tExaminer";
    $r = "Music\tClassical and Jazz (Digital)\t15/07/2026\tClassical and Jazz Technical Grade 6 (Digital)\t"
        ."1-18210097584\tArran Cameron\t\t\t\tCertificate Printed\tPass\t21607281\t1-18209834764\t";

    $importer = new TrinityCsvImporter();
    $summary = $importer->parseSummary($h."\n".$r."\n");
    $eh = "Examination\tSubject\tCandidate Number\tCandidate Name\tEnrolment Date\tPrice\t"
        ."Submitter Last Name\tSubmitter First Name\tSubmitter Email Address\t"
        ."Applicant Id\tApplicant Last Name\tApplicant First Name";
    $er = "Classical and Jazz Technical Grade 6 (Digital)\tScottish Traditional Fiddle\t1-18210097584\t"
        ."Arran Cameron\t15/07/2026 00:00:00\t£98.00\tHibbs\tJoseph\tjoseph.hibbs@aberdeenshire.gov.uk\t"
        ."1-5774534943\tHibbs\tJoseph";
    $enrol = $importer->parseEnrolment($eh."\n".$er."\n", $summary['candidate_number']);
    $importer->commitCandidate($enrol, $summary, 73, null, null, null);

    $entry = ExamEntry::where('candidate_number', '1-18210097584')->sole();

    expect($entry->instrument?->name)->toBe('Scottish Traditional Fiddle')
        ->and($entry->notes)->toBe('Digital Certificate ID: 21607281');
});

test('the repair gives an instrument to an entry whose subject is now known, keeping its other notes', function () {
    $entry = subjectEntry(null, 'Digital Certificate ID: 21607281 | '.TrinityCsvImporter::RAW_INSTRUMENT_NOTE.'Scottish Traditional Fiddle');

    expect(app(UnmappedInstrumentRepair::class)->run())->toBe(['fixed' => 1, 'still_unmapped' => 0]);

    $entry->refresh();
    expect($entry->instrument->name)->toBe('Scottish Traditional Fiddle')
        ->and($entry->notes)->toBe('Digital Certificate ID: 21607281');
});

test('the repair leaves alone what it cannot prove', function () {
    $unknown = subjectEntry(null, TrinityCsvImporter::RAW_INSTRUMENT_NOTE.'Kazoo', '1-1');
    $noNote = subjectEntry(null, 'Parent booking', '1-2');
    $alreadySet = subjectEntry('Clarinet', TrinityCsvImporter::RAW_INSTRUMENT_NOTE.'Jazz Clarinet', '1-3');

    expect(app(UnmappedInstrumentRepair::class)->run())->toBe(['fixed' => 0, 'still_unmapped' => 1]);

    expect($unknown->fresh()->instrument_id)->toBeNull()
        ->and($noNote->fresh()->notes)->toBe('Parent booking')
        ->and($alreadySet->fresh()->instrument->name)->toBe('Clarinet');
});

test('the raw-subject note is written in one place only', function () {
    expect(guardOffenders('/raw Trinity name/', ['app/Services/TrinityCsvImporter.php']))->toBe([]);
});
