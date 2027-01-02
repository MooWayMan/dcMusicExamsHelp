<?php

// database/migrations/2027_01_02_190000_add_twelve_more_musicians_and_mix_the_instruments.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * More wind, brass, string and guitar players for the Success Stories page,
 * found on 2 Jan 2027. "On the concert platform" was nearly all organ and
 * piano, so its cards are also put in a mixed order. Anyone already listed is
 * left as they are.
 */
return new class extends Migration
{
    private const RGS = 'https://www.rgs.newcastle.sch.uk/current-families/performing-arts/visiting-music-teachers';

    /** The first cards on the concert platform. Everyone else follows in the order they were. */
    private const CONCERT_PLATFORM_FIRST = [
        'Ian Tracey', 'Hebe Kan Yuet', 'Emmanuel Lawler', 'Boyan Ivanov', 'Vincent Ong', 'Marc Ongley',
        'Katherine Dienes-Williams', 'Rellon Brown', 'Richard Deering', 'Simon Rennard', 'Carol Williams', 'Barrie Johnson',
        'Milen Earath', 'Adrian Goss', 'Susan Landale', 'Peter Wells', 'Geoffrey Govier',
    ];

    public function up(): void
    {
        foreach ($this->musicians() as $section => $musicians) {
            foreach ($musicians as [$name, $letters, $subtitle, $detail, $link, $linkText, $proof]) {
                if (DB::table('success_stories')->where('section', '!=', 'trinity-stories')->where('name', $name)->exists()) {
                    continue;
                }

                [$recording, $youtube] = $this->recordings()[$name] ?? [null, null];

                DB::table('success_stories')->insert([
                    'section' => $section,
                    'name' => $name,
                    'letters' => $letters,
                    'subtitle' => $subtitle,
                    'detail' => $detail,
                    'link' => $link,
                    'link_text' => $linkText,
                    'proof_url' => $proof,
                    'recording' => $recording,
                    'youtube_id' => $youtube,
                    'position' => (int) DB::table('success_stories')->where('section', $section)->max('position') + 1,
                    'checked_on' => '2027-01-02',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // A concerto soloist, so he belongs with the soloists.
        DB::table('success_stories')->where('section', 'orchestras')->where('name', 'Boyan Ivanov')->update(['section' => 'soloists']);

        $this->mixTheConcertPlatform();
    }

    public function down(): void
    {
        DB::table('success_stories')
            ->where('section', '!=', 'trinity-stories')
            ->whereIn('name', array_column(array_merge(...array_values($this->musicians())), 0))
            ->delete();

        DB::table('success_stories')->where('section', 'soloists')->where('name', 'Boyan Ivanov')->update(['section' => 'orchestras']);
    }

    private function mixTheConcertPlatform(): void
    {
        DB::table('success_stories')->where('section', 'soloists')->orderBy('position')->orderBy('id')->get(['id', 'name'])
            ->sortBy(function ($card) {
                $place = array_search($card->name, self::CONCERT_PLATFORM_FIRST, true);

                return $place === false ? count(self::CONCERT_PLATFORM_FIRST) : $place;
            })
            ->values()
            ->each(fn ($card, $index) => DB::table('success_stories')->where('id', $card->id)->update(['position' => $index + 1]));
    }

    /** section => name, letters, instrument, detail, link, button wording, proof */
    private function musicians(): array
    {
        return [
            'soloists' => [
                ['Hebe Kan Yuet', 'LTCL FTCL', 'Harp', 'Passed her LTCL with distinction at 11 and her FTCL at 16. Won the United Kingdom Harp Competition in 2024, and has played Glière’s Harp Concerto in London.', 'https://walesharpfestival.co.uk/a-celebration-of-the-harps-of-wales-and-ireland/', 'Read more about her', 'https://walesharpfestival.co.uk/a-celebration-of-the-harps-of-wales-and-ireland/'],
                ['Marc Ongley', 'FTCL', 'Guitar', 'Opened for The Beach Boys in a rock band at 17, then turned to classical guitar and made his UK debut at Wigmore Hall.', 'https://naturallightrecords.com/biographical-notes-marc-ongley', 'Visit his website', 'https://naturallightrecords.com/biographical-notes-marc-ongley'],
                ['Rellon Brown', 'LTCL FTCL', 'Trumpet', 'Began teaching himself the trumpet in 1997, and by 2007 was the soloist in Haydn’s concerto with the National Sinfonia of Trinidad and Tobago.', 'https://www.pmauriatmusic.com/en/artists/rellon-brown/', 'Read more about him', 'https://www.pmauriatmusic.com/en/artists/rellon-brown/'],
                ['Simon Rennard', 'LTCL', 'Bassoon and recorder', 'Has played with the Scottish Chamber Orchestra, the Royal Scottish National Orchestra and the London Philharmonic, and been the soloist in Mozart’s Bassoon Concerto.', 'https://www.e-y-m.org.uk/staff/', 'Read more about him', 'https://www.e-y-m.org.uk/staff/'],
                ['Barrie Johnson', 'LTCL FTCL', 'Euphonium', 'Started out in Salvation Army bands in Newcastle, became a principal euphonium, and toured Norway and Canada. Was Director of Music at Northampton School for Boys.', 'https://ncbf.info/contact/', 'Read more about him', 'https://ncbf.info/contact/'],
            ],
            'orchestras' => [
                ['Willine Thoe', 'LTCL', 'Viola', 'Passed her LTCL on both piano and viola as a teenager in Hong Kong. Joined the Portland Symphony in the USA as assistant principal viola in 2009.', 'https://portlandsymphony.org/sights-sounds-stories/meet-the-musicians/1525/willine-thoe-assistant-principal-viola/', 'Portland Symphony profile', 'https://portlandsymphony.org/sights-sounds-stories/meet-the-musicians/1525/willine-thoe-assistant-principal-viola/'],
            ],
            'rock-pop-jazz' => [
                ['Maddy Shaw', 'ATCL LTCL', 'Flute', 'Was a barrister before becoming a full-time musician. Has played at Ronnie Scott’s, and set up jazz workshops for girls.', 'https://maddyshawflute.co.uk/', 'Visit her website', 'https://londonmusicco.com/music-teachers/flute-teachers/'],
            ],
            'military-bands' => [
                ['Claire Hutton', 'FTCL', 'Flute and piccolo', 'Was principal flute of the Band of the Parachute Regiment, and joined the Band of the Coldstream Guards in 2023.', 'https://www.nfaonline.org/docs/default-source/convention-documents/2025-convention/2025-performer-biographies-(1).pdf?sfvrsn=39af206c_2', 'Read more about her', 'https://www.nfaonline.org/docs/default-source/convention-documents/2025-convention/2025-performer-biographies-(1).pdf?sfvrsn=39af206c_2'],
                ['Chris I’Anson', 'LTCL', 'Percussion and conducting', 'Joined the RAF as a percussionist in 2003, and was a xylophone and marimba soloist on tour. Went on to lead its Central Band in the RAF’s centenary year.', 'https://willowhaynerecords.com/Genres/tabid/1347/rvdsfcatid/artists-conductor-lanson-squadron-leader-chris-2669/Default.aspx', 'Read more about him', 'https://crosseyedpianist.com/tag/raf-music/'],
            ],
            'teachers-composers' => [
                ['Mark Parry', 'LTCL', 'Trumpet', 'Played with the Hallé, the BBC Philharmonic and Opera North while he was a student, then taught brass in Shropshire and Wales for over 30 years.', 'https://www.telfordmusicschool.co.uk/TMS%20Teachers/TMS%20Brass%20Teachers/', 'Read more about him', 'https://www.telfordmusicschool.co.uk/TMS%20Teachers/TMS%20Brass%20Teachers/'],
                ['John J Ferguson', 'LTCL', 'Classical guitar', 'Taught classical guitar in Newcastle schools for more than 40 years, and has given recitals at Newcastle Cathedral.', self::RGS, 'Read more about him', self::RGS],
                ['Julia Jasinski', 'LTCL', 'Violin', 'Taught at the Royal Academy of Music’s junior schools for 23 years and conducted their orchestra, then led the strings department at Sage Gateshead.', self::RGS, 'Read more about her', self::RGS],
            ],
        ];
    }

    /** name => what you will hear, YouTube id */
    private function recordings(): array
    {
        return [
            'Hebe Kan Yuet' => ['Glière’s Harp Concerto at Sinfonia Smith Square in London', 'cjop6Sjr1pU'],
            'Marc Ongley' => ['A concert in his home town of Maitland, Australia', 'r8OJplYuB_4'],
            'Rellon Brown' => ['His calypso jazz band, live in Trinidad', 'eNxugX9aCCA'],
            'Simon Rennard' => ['Mozart’s Bassoon Concerto with the Scottish Sinfonia', 'Row6dqTjDQ8'],
        ];
    }
};
