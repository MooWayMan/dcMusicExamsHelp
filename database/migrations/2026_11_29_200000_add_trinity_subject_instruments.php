<?php

// database/migrations/2026_11_29_200000_add_trinity_subject_instruments.php

use App\Services\UnmappedInstrumentRepair;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Every subject on Trinity's enrolment list becomes an instrument, spelled as
 * Trinity spells it, so a Scottish Traditional Fiddle or Bass Trombone result
 * imports with its own instrument instead of landing in the entry's notes.
 * Only missing rows are added; existing ones (live may hold more than the seeder)
 * are left alone.
 *
 * Then entries saved with no instrument because their subject was unknown are
 * given one, from the subject written in their notes (UnmappedInstrumentRepair).
 *
 * Isaac Pennington is the one Jazz Clarinet entry that can be proved: the Q1
 * import data (ImportQ1Digital) records his subject as Jazz Clarinet, and it was
 * saved as Clarinet. Any later Jazz Clarinet or Acoustic Guitar entry was saved
 * under Clarinet / Guitar (Classical) with no record of the original subject, so
 * it is left alone; re-importing that candidate's files corrects it.
 */
return new class extends Migration
{
    private const INSTRUMENTS = [
        'Strings' => ['Scottish Traditional Fiddle', 'Harp', 'Pedal Harp', 'Non-pedal Harp', 'Guitar (Acoustic)'],
        'Keyboard' => ['Organ', 'Digital Keyboard', 'Electronic Keyboard'],
        'Woodwind' => ['Jazz Clarinet', 'Jazz Flute', 'Jazz Saxophone'],
        'Brass' => ['Soprano Cornet', 'Tenor Horn', 'Baritone', 'Bass Trombone', 'E flat Bass', 'B flat Bass'],
        'Percussion' => ['Drum Kit', 'Snare Drum', 'Timpani', 'Tuned Percussion', 'Orchestral Percussion'],
    ];

    public function up(): void
    {
        $added = 0;

        foreach (self::INSTRUMENTS as $family => $names) {
            foreach ($names as $name) {
                if (DB::table('instruments')->where('name', $name)->exists()) {
                    continue;
                }

                DB::table('instruments')->insert([
                    'name' => $name,
                    'family' => $family,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $added++;
            }
        }

        $counts = app(UnmappedInstrumentRepair::class)->run();

        $clarinet = DB::table('instruments')->where('name', 'Clarinet')->value('id');
        $jazzClarinet = DB::table('instruments')->where('name', 'Jazz Clarinet')->value('id');
        $isaac = ($clarinet && $jazzClarinet)
            ? DB::table('exam_entries')
                ->where('candidate_number', '1-14090565303')
                ->where('instrument_id', $clarinet)
                ->update(['instrument_id' => $jazzClarinet, 'updated_at' => now()])
            : 0;

        Log::info('Trinity subject instruments', [
            'instruments_added' => $added,
            'entries_given_an_instrument' => $counts['fixed'],
            'entries_still_unmapped' => $counts['still_unmapped'],
            'jazz_clarinet_repaired' => $isaac,
        ]);
    }

    public function down(): void
    {
        // Instruments may already be linked to entries and contacts; leave them.
    }
};
