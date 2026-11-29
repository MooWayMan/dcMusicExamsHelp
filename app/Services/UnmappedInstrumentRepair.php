<?php

// app/Services/UnmappedInstrumentRepair.php

namespace App\Services;

use App\Models\ExamEntry;
use App\Models\Instrument;
use Illuminate\Support\Facades\DB;

/**
 * Gives an instrument to exam entries that were imported before their Trinity
 * subject was in TrinityCsvImporter::instrumentMap().
 *
 * Such an entry was saved with no instrument and the subject written into its
 * notes ("Instrument (raw Trinity name): Scottish Traditional Fiddle"). That
 * note is the only evidence used: an entry is changed only when it has no
 * instrument, carries the note, and the named subject now maps. The note is
 * then removed and any other note text kept. Everything else is left alone and
 * counted.
 *
 * Run once by the 2026_11_29 migration; safe to run again.
 */
class UnmappedInstrumentRepair
{
    /**
     * @return array{fixed: int, still_unmapped: int}
     */
    public function run(): array
    {
        $map = array_change_key_case(TrinityCsvImporter::instrumentMap(), CASE_LOWER);
        $instrumentIds = Instrument::query()->pluck('id', 'name');
        $marker = TrinityCsvImporter::RAW_INSTRUMENT_NOTE;
        $pattern = '/(?:\s*\|\s*)?'.preg_quote($marker, '/').'([^|]+)/';

        $fixed = 0;
        $stillUnmapped = 0;

        ExamEntry::query()
            ->whereNull('instrument_id')
            ->where('notes', 'like', '%'.$marker.'%')
            ->get()
            ->each(function (ExamEntry $entry) use ($map, $instrumentIds, $pattern, &$fixed, &$stillUnmapped) {
                if (! preg_match($pattern, (string) $entry->notes, $m)) {
                    $stillUnmapped++;

                    return;
                }

                $name = $map[strtolower(trim($m[1]))] ?? null;
                $instrumentId = $name !== null ? ($instrumentIds[$name] ?? null) : null;

                if ($instrumentId === null) {
                    $stillUnmapped++;

                    return;
                }

                $notes = trim((string) preg_replace($pattern, '', (string) $entry->notes), " |");

                DB::transaction(function () use ($entry, $instrumentId, $notes) {
                    $entry->update([
                        'instrument_id' => $instrumentId,
                        'notes' => $notes !== '' ? $notes : null,
                    ]);
                    $entry->teacherContact?->instruments()->syncWithoutDetaching([$instrumentId]);
                });

                $fixed++;
            });

        return ['fixed' => $fixed, 'still_unmapped' => $stillUnmapped];
    }
}
