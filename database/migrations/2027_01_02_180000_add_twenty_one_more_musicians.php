<?php

// database/migrations/2027_01_02_180000_add_twenty_one_more_musicians.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Twenty-one more musicians for the Success Stories page, found on 2 Jan 2027.
 * Each one's letters were read on the page in `proof`. Anyone already listed is
 * left as they are.
 */
return new class extends Migration
{
    private const RCO = 'https://www.rco.org.uk/education_find_teachers_all.php';

    private const ST_JOHNS = 'https://masj.org.uk/past-events.html';

    private const MLC = 'https://www.musiclearningcollective.com/about/';

    private const TRINITY_SHEET = 'https://www.trinitycollege.com/resource?id=6186';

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
    }

    public function down(): void
    {
        DB::table('success_stories')
            ->where('section', '!=', 'trinity-stories')
            ->whereIn('name', array_column(array_merge(...array_values($this->musicians())), 0))
            ->delete();
    }

    /** section => name, letters, instrument, detail, link, button wording, proof */
    private function musicians(): array
    {
        return [
            'orchestras' => [
                ['Huw Jones', 'FTCL', 'Tuba and piano', 'Worked with the BBC Concert Orchestra, then the BBC Radio Orchestra and Big Band, and has played for opera and ballet companies. From a family with four generations in the Cory Band.', self::ST_JOHNS, 'Read more about him', self::ST_JOHNS],
                ['Joanna Reveley', 'LTCL FTCL', 'Flute', 'Was already a flute teacher when she took her LTCL in 2011, then her FTCL in 2014. Has been principal flute of the Hertfordshire Philharmonia.', self::ST_JOHNS, 'Read more about her', self::ST_JOHNS],
            ],
            'soloists' => [
                ['Emmanuel Lawler', 'LTCL FTCL', 'Voice (tenor)', 'Sang as a soloist at the Royal Albert Hall and Carnegie Hall, and with the London Symphony Orchestra. Studied in Italy with Carlo Bergonzi.', 'https://www.emmanuellawler.com/', 'Visit his website', 'https://www.tudublin.ie/explore/faculties-and-schools/arts-humanities/schools/conservatoire/people/academic-staff/vocal-opera-drama-studies/emmanuel-lawler.php'],
                ['Katherine Dienes-Williams', 'LTCL', 'Organ', 'Was appointed Director of Music at Winchester Cathedral in 2026, after 18 years leading the music at Guildford Cathedral. Has also been organist at Liverpool Metropolitan Cathedral.', 'https://www.winchester-cathedral.org.uk/news/winchester-cathedral-appoints-new-director-of-music/', 'Read more about her', 'https://www.winchester-cathedral.org.uk/news/winchester-cathedral-appoints-new-director-of-music/'],
                ['Richard Brasier', 'ATCL', 'Organ', 'Has given recitals across Europe, the USA and Asia, and edited César Franck’s music for organ.', 'https://www.richardbrasier.com/', 'Visit his website', self::RCO],
                ['James Lloyd Thomas', 'FTCL', 'Organ', 'Has held organist posts at Shrewsbury Abbey and at Nelson Cathedral in New Zealand, and led the music at three schools.', self::RCO, 'Royal College of Organists profile', self::RCO],
                ['David Thomas', 'LTCL', 'Organ', 'Won the Stephen Bicknell Organ Prize at the Royal Academy of Music, and has accompanied choirs in Messiah, Rutter’s Requiem and The Armed Man.', self::RCO, 'Royal College of Organists profile', self::RCO],
                ['Siegfried Franke', 'FTCL', 'Organ', 'Joined the choir of St Paul’s Cathedral in Melbourne as a boy in 1974, and went on to become its Cathedral Organist.', 'https://cathedral.org.au/worship/music/', 'St Paul’s Cathedral profile', 'https://cathedral.org.au/worship/music/'],
                ['Peter Wells', 'LTCL', 'Recorder and voice', 'Studied in the Netherlands, and has sung as a lay clerk, edited early music and taught chamber music at universities in Ireland.', self::TRINITY_SHEET, 'Read more about him', self::TRINITY_SHEET],
            ],
            'rock-pop-jazz' => [
                ['Stewart Forbes', 'LTCL', 'Saxophone', 'Founder member of the Scottish National Jazz Orchestra, who has also played in the BBC Big Band. Has worked with Tony Bennett, Natalie Cole and Kenny Rogers.', 'https://scottishjazzarchive.org/archive-item/stewart-forbes-interviewed-for-the-scottish-jazz-archive-2020/', 'Watch him interviewed', 'https://www.thewindsection.com/pages/saxophone-teachers'],
                ['Marie McNally', 'LTCL', 'Clarinet and saxophone', 'Has played in orchestras, soul and blues bands, and the UK Pink Floyd Experience. Has also examined for Trinity College London.', 'https://www.mariemcnally.co.uk/about-marie/', 'Visit her website', 'https://www.mariemcnally.co.uk/about-marie/'],
                ['Paul Hose', 'LTCL', 'Drums', 'Drummer and author of Drumset for Beginners. Wrote the sight-reading tests for Trinity’s drum kit syllabus in 2004.', self::MLC, 'Read more about him', self::MLC],
                ['Laura Spencer', 'LTCL', 'Voice', 'Worked for a big retailer before training as a singer. Has sung at the Theatre Royal in Nottingham, and recorded in the UK and Los Angeles.', self::MLC, 'Read more about her', self::MLC],
                ['Steve McCabe', 'ATCL', 'Guitar', 'Started on piano and violin, then toured the UK and Europe as a session guitarist. Has recorded a solo acoustic album.', self::MLC, 'Read more about him', self::MLC],
                ['Robin Harrison', 'LTCL', 'Organ, piano and voice', 'Has improvised as a jazz musician, directed a gospel, rock and pop choir, and performed and coached in theatres for shows such as We Will Rock You.', self::RCO, 'Royal College of Organists profile', self::RCO],
            ],
            'teachers-composers' => [
                ['Tim Harvey', 'LTCL', 'Organ and piano', 'Liverpool musician with a love of improvising. Was Director of Music at Liverpool College and at the King’s School, Chester.', 'https://churchorganworld.co.uk/our-composers/', 'Read more about him', 'https://churchorganworld.co.uk/our-composers/'],
                ['John Herbert', 'LTCL', 'Trombone', 'Trombonist, composer and arranger. Taught the lower brass players of the Royal Oman Symphony Orchestra from 1989 to 1994.', self::TRINITY_SHEET, 'Read more about him', self::TRINITY_SHEET],
                ['Timothy Jones', 'LTCL', 'Musicologist', 'Professor and Deputy Principal at the Royal Academy of Music, who has completed more than 70 pieces that Mozart left unfinished.', 'https://www.ram.ac.uk/people/timothy-jones', 'Royal Academy of Music profile', 'https://www.ram.ac.uk/people/timothy-jones'],
                ['Wiebke Thormählen', 'LTCL', 'Violin', 'Violinist and historian who has played with period instrument groups in Britain, the Netherlands and the USA. Professor at the Royal Northern College of Music.', 'https://www.rncm.ac.uk/people/wiebke-thormahlen/', 'Royal Northern College of Music profile', 'https://www.rncm.ac.uk/people/wiebke-thormahlen/'],
                ['Emyr Roberts', 'LTCL', 'Piano', 'Had piano lessons with Yvonne Loriod in Paris, and has taught at Cardiff University and the Royal Welsh College of Music and Drama.', 'https://www.rwcmd.ac.uk/staff/emyr-roberts', 'Royal Welsh College profile', 'https://www.rwcmd.ac.uk/staff/emyr-roberts'],
                ['Ollie Mansfield', 'LTCL FTCL', 'Cello', 'Passed both of his Trinity performance diplomas with distinction. Has taught young cellists at Junior Trinity in London.', 'https://www.trinitylaban.ac.uk/junior-trinity/', 'Junior Trinity profile', 'https://www.trinitylaban.ac.uk/junior-trinity/'],
            ],
        ];
    }

    /** name => what you will hear, YouTube id */
    private function recordings(): array
    {
        return [
            'Emmanuel Lawler' => ['Nessun Dorma', '7gHAQaYhEEY'],
            'Katherine Dienes-Williams' => ['Elgar’s Organ Sonata in G', 'mm70Qd__tOY'],
            'Richard Brasier' => ['Organ music by Bach', 'WDSzLJFfvvQ'],
            'Stewart Forbes' => ['A Night in Tunisia, with his quartet', 'w3WXQMVwjTY'],
            'Paul Hose' => ['A samba on the drum kit', 'i65JkUG6irg'],
            'Tim Harvey' => ['César Franck on the organ of Liverpool Cathedral', 'MQsMu7LXtic'],
        ];
    }
};
