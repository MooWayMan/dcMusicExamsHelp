<?php

// tests/Feature/Admin/ResultsScanPagesTest.php
//
// Results Scan reads a scanned report PDF ONE PAGE PER REQUEST, because a
// whole batch in one request ran past Laravel Cloud's time limit (504,
// 10 Dec 2026). The splitting lives once, in resources/js/lib/pdfPages.ts;
// tests/js/pdfPages.test.ts splits and reads real PDFs.

use Symfony\Component\Process\Process;

test('a scan is split into pages and read one page at a time', function () {
    $process = new Process(
        ['node', '--import', './tests/js/register-alias.mjs', '--test', 'tests/js/pdfPages.test.ts'],
        base_path(),
    );
    $process->setTimeout(120);
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getOutput().$process->getErrorOutput());
});

test('pdf-lib is only used by the one splitter', function () {
    expect(guardOffenders("/from\s+['\"]pdf-lib['\"]/", ['resources/js/lib/pdfPages.ts']))->toBe([]);
});

test('the Results Scan page never sends the whole PDF in one request', function () {
    $page = guardSources()['resources/js/pages/admin/ResultsScan/Index.vue'];

    expect($page)->toContain('splitPdfPages(')
        ->and($page)->toContain('readPageByPage(')
        ->and($page)->not->toMatch("/append\(\s*'file'\s*,\s*file\s*\)/");
});
