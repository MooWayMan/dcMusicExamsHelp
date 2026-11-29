<?php

// app/Services/TrinityFolderImport.php

namespace App\Services;

use App\Models\ImportRun;

/**
 * One drop for a whole quarter's Trinity downloads (29 Nov 2026: Paul had
 * 24 order folders to drag in one at a time). Expects the folder shape the
 * weekly download task writes:
 *
 *   Trinity Q4 2026/
 *     1-19708800244/                 ← one folder per order
 *       Enrolment.csv                ← the order's Examinations export
 *       Harry Liggins - DOB …/       ← one folder per candidate with a result
 *         Enrolment.csv  Summary.csv  Marksheet.csv
 *
 * Files are sorted by their headers, never their names. Every order's
 * Enrolment is imported as an enrolment list first (so candidates with no
 * result yet still get their entry — and their draw ticket); then every
 * folder holding a Summary + Marksheet is imported as a result. Both steps
 * are the existing single imports, so nothing here decides anything new.
 */
class TrinityFolderImport
{
    public function __construct(private TrinityCsvImporter $importer = new TrinityCsvImporter()) {}

    /**
     * @param  list<array{path: string, contents: string}>  $files
     * @return array{orders: list<array>, candidates: list<array>, ignored: list<string>}
     */
    public function group(array $files): array
    {
        $byDir = [];
        $ignored = [];
        foreach ($files as $f) {
            $kind = $this->classify($f['contents']);
            if ($kind === null) {
                $ignored[] = $f['path'];
                continue;
            }
            $dir = $this->dirOf($f['path']);
            $byDir[$dir][$kind] = $f;
        }

        $orders = [];
        $candidates = [];
        foreach ($byDir as $dir => $kinds) {
            if (isset($kinds['summary'], $kinds['marksheet'])) {
                $enrolment = $kinds['enrolment'] ?? $this->nearestEnrolment($byDir, $dir);
                $candidates[] = [
                    'key' => $dir,
                    'folder' => $dir,
                    'summary' => $kinds['summary']['contents'],
                    'marksheet' => $kinds['marksheet']['contents'],
                    'enrolment' => $enrolment['contents'] ?? null,
                    'filename' => $enrolment['path'] ?? $kinds['summary']['path'],
                ];
            } elseif (isset($kinds['enrolment'])) {
                $orderNumber = $this->orderNumberFor($dir, $kinds['enrolment']['contents']);
                if ($orderNumber !== null) {
                    $orders[$orderNumber] ??= [
                        'key' => $orderNumber,
                        'folder' => $dir,
                        'order_number' => $orderNumber,
                        'enrolment' => $kinds['enrolment']['contents'],
                        'filename' => $kinds['enrolment']['path'],
                    ];
                }
            } else {
                foreach ($kinds as $f) {
                    $ignored[] = $f['path'];
                }
            }
        }

        return ['orders' => array_values($orders), 'candidates' => $candidates, 'ignored' => $ignored];
    }

    /**
     * @param  list<array{path: string, contents: string}>  $files
     * @param  array<string, string>  $applicantEmails  keyed by candidate key
     */
    public function preview(array $files, array $applicantEmails = []): array
    {
        $groups = $this->group($files);

        $orders = array_map(function (array $o) {
            try {
                $p = $this->importer->previewEnrolmentList($o['enrolment'], $o['order_number']);

                return [
                    'key' => $o['key'],
                    'folder' => $o['folder'],
                    'order_number' => $o['order_number'],
                    'found' => $p['order'] !== null,
                    'to_create' => $p['totals']['to_create'],
                    'to_update' => $p['totals']['to_update'],
                    'warnings' => $p['warnings'],
                    'error' => null,
                ];
            } catch (\Throwable $e) {
                return ['key' => $o['key'], 'folder' => $o['folder'], 'order_number' => $o['order_number'], 'error' => $e->getMessage()];
            }
        }, $groups['orders']);

        $candidates = array_map(function (array $c) use ($applicantEmails) {
            try {
                [$enrol, $summary, $score] = $this->parseCandidate($c);
                $p = $this->importer->previewCandidate($enrol, $summary, $score, null, $applicantEmails[$c['key']] ?? null);
                $suggestion = $p['roleSuggestion'];
                $matched = $suggestion['matched_contact'] ?? null;

                return [
                    'key' => $c['key'],
                    'folder' => $c['folder'],
                    'candidate_name' => $p['candidate']['candidate_name'],
                    'candidate_number' => $p['candidate']['candidate_number'],
                    'order_number' => $p['order']['trinity_order_number'] ?? null,
                    'instrument' => $p['instrument']['name'] ?? null,
                    'grade' => $p['grade'],
                    'score' => $p['score'],
                    'result' => $p['result'],
                    'applicant_name' => $p['candidate']['applicant_name'],
                    'submitter_name' => $p['candidate']['submitter_name'],
                    'needs_email' => self::needsEmail($p['warnings']),
                    'warnings' => array_values(array_filter($p['warnings'], fn ($w) => ! str_starts_with($w, 'Applicant Email is required'))),
                    'role' => $suggestion['role'],
                    'role_reason' => $suggestion['reason'],
                    'teacher_contact_id' => $matched['id'] ?? null,
                    'teacher_name' => $matched['name'] ?? $p['candidate']['applicant_name'],
                    'error' => null,
                ];
            } catch (\Throwable $e) {
                return ['key' => $c['key'], 'folder' => $c['folder'], 'error' => $e->getMessage()];
            }
        }, $groups['candidates']);

        return ['orders' => $orders, 'candidates' => $candidates, 'ignored' => $groups['ignored']];
    }

    /**
     * Commit everything that can be committed. Orders first, so a candidate
     * whose result comes in later already has the entry its result fills.
     *
     * @param  array<string, array{role?: ?string, applicant_email?: ?string, teacher_contact_id?: ?int, teacher_name?: ?string}>  $decisions
     * @return array{orders: int, candidates: int, skipped: list<array{key: string, reason: string}>}
     */
    public function commit(array $files, array $decisions, ?int $userId): array
    {
        $groups = $this->group($files);
        $done = ['orders' => 0, 'candidates' => 0, 'skipped' => []];

        foreach ($groups['orders'] as $o) {
            try {
                $this->importer->commitEnrolmentList($o['enrolment'], $o['order_number'], $userId, $o['filename']);
                $done['orders']++;
            } catch (\Throwable $e) {
                $done['skipped'][] = ['key' => $o['key'], 'reason' => $e->getMessage()];
            }
        }

        foreach ($groups['candidates'] as $c) {
            $d = $decisions[$c['key']] ?? [];
            $role = $d['role'] ?? null;
            if (! in_array($role, ['teacher', 'school_admin', 'parent', 'self'], true)) {
                $done['skipped'][] = ['key' => $c['key'], 'reason' => 'No booking role chosen.'];
                continue;
            }
            $teacherish = in_array($role, ['teacher', 'school_admin'], true);
            try {
                [$enrol, $summary, $score] = $this->parseCandidate($c);
                $this->importer->commitCandidate($enrol, $summary, $score, null, $d['applicant_email'] ?? null, $userId, $c['filename'], [
                    'role' => $role,
                    'teacher_contact_id' => $teacherish ? ($d['teacher_contact_id'] ?? null) : null,
                    'teacher_name' => $teacherish ? ($d['teacher_name'] ?? null) : null,
                    'teacher_email' => null,
                    'school_id' => null,
                    'school_name' => null,
                ]);
                $done['candidates']++;
            } catch (\Throwable $e) {
                $done['skipped'][] = ['key' => $c['key'], 'reason' => $e->getMessage()];
            }
        }

        ImportRun::create([
            'type' => 'folder',
            'filename' => null,
            'summary' => $done,
            'user_id' => $userId,
        ]);

        return $done;
    }

    /** The importer's own "names differ" warning — one place decides it. */
    public static function needsEmail(array $warnings): bool
    {
        foreach ($warnings as $w) {
            if (str_starts_with($w, 'Applicant Email is required')) {
                return true;
            }
        }

        return false;
    }

    /** @return array{0: array, 1: array, 2: int} */
    private function parseCandidate(array $c): array
    {
        if ($c['enrolment'] === null) {
            throw new \RuntimeException('No Enrolment file in this folder or the order folder above it.');
        }
        $summary = $this->importer->parseSummary($c['summary']);
        $enrol = $this->importer->parseEnrolment($c['enrolment'], $summary['candidate_number']);
        $score = $this->importer->parseMarksheet($c['marksheet']);

        return [$enrol, $summary, $score];
    }

    /** Enrolment / Summary / Marksheet by header, as the Imports page sorts single files. */
    public function classify(string $raw): ?string
    {
        $text = TrinityCsvImporter::decodeUtf16($raw);
        $first = strtok(str_replace("\r", '', $text), "\n");
        if ($first === false) {
            return null;
        }
        $delimiter = str_contains($first, "\t") ? "\t" : ',';
        $headers = array_map(fn ($h) => trim((string) $h), str_getcsv($first, $delimiter, '"', '\\'));

        foreach (['marksheet', 'summary', 'enrolment'] as $kind) {
            if (array_diff(TrinityCsvImporter::candidateCsvHeaders()[$kind], $headers) === []) {
                return $kind;
            }
        }

        return null;
    }

    private function dirOf(string $path): string
    {
        $dir = dirname(str_replace('\\', '/', $path));

        return $dir === '.' ? '' : $dir;
    }

    private function nearestEnrolment(array $byDir, string $dir): ?array
    {
        while ($dir !== '') {
            $dir = $this->dirOf($dir);
            if (isset($byDir[$dir]['enrolment'])) {
                return $byDir[$dir]['enrolment'];
            }
        }

        return null;
    }

    /** The folder name when it is an order number, else the file's own Order Number column. */
    private function orderNumberFor(string $dir, string $raw): ?string
    {
        $name = basename($dir);
        if (preg_match('/^1-\d+$/', $name)) {
            return $name;
        }
        $text = str_replace("\r", '', TrinityCsvImporter::decodeUtf16($raw));
        $lines = array_values(array_filter(explode("\n", $text), fn ($l) => trim($l) !== ''));
        if (count($lines) < 2) {
            return null;
        }
        $delimiter = str_contains($lines[0], "\t") ? "\t" : ',';
        $headers = array_map('trim', str_getcsv($lines[0], $delimiter, '"', '\\'));
        $col = array_search('Order Number', $headers, true);
        if ($col === false) {
            return null;
        }
        foreach (array_slice($lines, 1) as $line) {
            $value = trim((string) (str_getcsv($line, $delimiter, '"', '\\')[$col] ?? ''));
            if (preg_match('/^1-\d+$/', $value)) {
                return $value;
            }
        }

        return null;
    }
}
