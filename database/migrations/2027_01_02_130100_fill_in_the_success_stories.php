<?php

// database/migrations/2027_01_02_130100_fill_in_the_success_stories.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Success Stories page's first 32 musicians and 6 Trinity stories, moved
 * from resources/js/data/successStories.ts, each checked against a public page
 * on 2 Jan 2027. From here on the list is kept in admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach ($this->stories() as $section => $rows) {
            foreach ($rows as $index => $row) {
                DB::table('success_stories')->insert([
                    ...array_combine(
                        ['name', 'letters', 'subtitle', 'detail', 'link', 'link_text', 'proof_url', 'youtube_id'],
                        array_pad($row, 8, null),
                    ),
                    'section' => $section,
                    'position' => $index + 1,
                    'checked_on' => '2027-01-02',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('success_stories')->delete();
    }

    /** name, letters, instrument or exam, detail, link, button wording, proof, YouTube id */
    private function stories(): array
    {
        return [
            'orchestras' => [
                ['Paul Beniston', 'FTCL', 'Trumpet', 'Joined the London Philharmonic Orchestra as Principal Trumpet in 1994. Featured on its recordings of Mahler’s Fifth Symphony and Shostakovich’s First Piano Concerto.', 'https://www.ram.ac.uk/profile/paul-beniston', 'Royal Academy of Music profile', 'https://www.ram.ac.uk/profile/paul-beniston'],
                ['Gareth Small', 'LTCL', 'Trumpet', 'Joined the Hallé in 1993 and became its Principal Trumpet in 2007. Has been guest Principal Trumpet with most of Britain’s orchestras.', 'https://www.ram.ac.uk/profile/gareth-small', 'Royal Academy of Music profile', 'https://www.ram.ac.uk/profile/gareth-small'],
                ['Margaret Faultless', 'FTCL', 'Violin', 'Has co-led the Orchestra of the Age of Enlightenment, and led the Amsterdam Baroque Orchestra for 12 years, recording Bach’s cantatas.', 'https://www.ram.ac.uk/profile/margaret-faultless', 'Royal Academy of Music profile', 'https://www.ram.ac.uk/profile/margaret-faultless'],
                ['Daniel Bates', 'FTCL', 'Oboe', 'Has held principal oboe posts with the Irish Chamber Orchestra, the City of London Sinfonia and the Royal Northern Sinfonia.', 'https://danielsebastianbates.com/biography', 'Visit his website', 'https://danielsebastianbates.com/biography'],
                ['Tony Hougham', 'LTCL', 'Double bass', 'Appointed principal double bass of the Orchestra of the Royal Opera House in 1986. Has been guest principal with the London Symphony, London Philharmonic and Royal Philharmonic orchestras.', 'https://www.rcm.ac.uk/strings/professors/details?id=01883', 'Royal College of Music profile', 'https://www.rcm.ac.uk/strings/professors/details?id=01883'],
                ['Cameron Sinclair', 'LTCL', 'Percussion', 'Has been section principal of the Glyndebourne Sinfonia and worked with the Philharmonia. Also a composer, whose choral work won a British Composer Award.', 'https://www.rcm.ac.uk/junior/rcmjdteachers/details?id=01406', 'Royal College of Music profile', 'https://www.rcm.ac.uk/junior/rcmjdteachers/details?id=01406'],
                ['Paul Denegri', 'LTCL FTCL', 'Trumpet', 'Has performed and recorded with orchestras including the BBC Symphony, and led brass teaching at Wells Cathedral School for 31 years.', 'https://www.pauldenegripandon.com', 'Visit his website', 'https://www.pauldenegripandon.com'],
                ['Hilary Dennis', 'FTCL', 'Oboe', 'Principal oboist of the Camerata of London from its first season in 2000. Has been the soloist in concertos by Richard Strauss, Bach and Alwyn.', 'https://www.hilarydennis.co.uk', 'Visit her website', 'https://www.hilarydennis.co.uk'],
                ['Boyan Ivanov', 'FTCL', 'Clarinet', 'Appointed Principal Clarinet of the Hastings Philharmonic in 2016. Has performed at the Royal Albert Hall, the Barbican and the Royal Festival Hall.', 'https://encoremusicians.com/Boyan-Ivanov', 'See his profile', 'https://encoremusicians.com/Boyan-Ivanov'],
            ],
            'soloists' => [
                ['Ian Tracey', 'FTCL', 'Organ', 'Organist of Liverpool Cathedral from 1980 to 2026, and Chorus Master to the Royal Liverpool Philharmonic for 38 years. Has toured widely in Europe, America and Australia, and recorded for EMI, Chandos and Priory.', 'http://iantracey.com', 'Visit his website', 'https://www.liturgicalmusicians.org/patron.html'],
                ['Vincent Ong', 'LTCL', 'Piano', 'The first Malaysian to reach the final and win a prize at the International Chopin Piano Competition, in 2025, seven years after taking his LTCL.', 'https://www.trinitycollege.com/about-us/success-stories/Vincent-Ong-story', 'Read his story on Trinity’s site', 'https://www.trinitycollege.com/about-us/success-stories/Vincent-Ong-story'],
                ['Carol Williams', 'FTCL', 'Organ', 'San Diego’s Civic Organist Emerita, and appointed Organist of Hull City Hall in 2026. Has performed across the UK, Europe, America and Asia.', 'https://www.drcarolwilliams.co.uk', 'Visit her website', 'https://ignatius.nyc/music/concerts/carol-williams/'],
                ['Mark Tanner', 'FTCL', 'Piano', 'Has given many recitals at Wigmore Hall, performed on five continents and recorded rarely heard British piano music.', 'https://www.marktanner.info', 'Visit his website', 'https://www.jackdaws.org.uk/course-leaders/piano/mark-tanner/'],
                ['Susan Landale', 'LTCL', 'Organ', 'Won the first international organ competition at the St Albans festival, and was organist of St George’s Anglican Church in Paris for 18 years.', 'https://www.ram.ac.uk/profile/susan-landale', 'Royal Academy of Music profile', 'https://www.ram.ac.uk/profile/susan-landale'],
                ['Richard Deering', 'FTCL', 'Piano', 'His work as a pianist has taken him to more than 90 countries, from remote villages to major cities.', 'https://www.impulse-music.co.uk/richarddeering', 'Read more about him', 'https://www.sande-award.co.uk/patron--adjudicators/'],
                ['Geoffrey Govier', 'LTCL', 'Fortepiano', 'A specialist in early pianos who has performed in Europe, America, New Zealand and the Far East, and made recordings with leading period-instrument groups.', 'https://www.rcm.ac.uk/hp/professors/details?id=01542', 'Royal College of Music profile', 'https://www.rcm.ac.uk/hp/professors/details?id=01542'],
                ['Juan Rezzuto', 'FTCL', 'Piano', 'Concert pianist and composer who founded the WKMT piano school in London.', 'https://juanrezzuto.com', 'Visit his website', 'https://www.piano-composer-teacher-london.co.uk/'],
                ['David Hobourn', 'LTCL FTCL', 'Organ', 'Was Organ Scholar at Canterbury Cathedral and Assistant Organist at Bristol Cathedral, and has directed choirs in France and New Zealand.', 'https://organistsonline.org/organist/David-Hobourn', 'See his profile', 'https://organistsonline.org/organist/David-Hobourn'],
            ],
            'rock-pop-jazz' => [
                ['Ollie Woods', 'FTCL', 'Drums', 'Session drummer who has played with Cynthia Erivo at the London Palladium, toured Asia with Samantha Barks and worked on projects for BBC Radio 1.', 'https://www.olliewoodsdrums.com', 'Visit his website', 'https://www.olliewoodsdrums.com'],
                ['Martin Speake', 'LTCL FTCL', 'Saxophone', 'Has made many jazz albums as leader, including Change of Heart on ECM, and toured Europe, Africa and the Americas with the saxophone quartet Itchy Fingers.', 'https://www.martinspeake.com', 'Visit his website', 'https://www.ram.ac.uk/profile/martin-speake'],
                ['Jade Gall', 'FTCL', 'Saxophone and flute', 'Has worked across jazz, pop, classical and musical theatre, and been heard on BBC Radio.', 'https://jadegall.com/bio', 'Visit her website', 'https://jadegall.com/bio'],
                ['Mike Lovatt', 'LTCL', 'Trumpet', 'Has been principal trumpet of the BBC Big Band and the John Wilson Orchestra, and a featured soloist on film scores including Avengers: Endgame and Judy.', 'https://www.rcm.ac.uk/brass/professors/details?id=03299', 'Royal College of Music profile', 'https://www.rcm.ac.uk/brass/professors/details?id=03299'],
                ['Paula Gardiner', 'LTCL FTCL', 'Double bass', 'Jazz bassist and composer who has led her own bands and written for theatre, radio and film. Head of Jazz at the Royal Welsh College of Music and Drama until 2023.', 'https://www.rwcmd.ac.uk/staff/paula-gardiner', 'Royal Welsh College profile', 'https://www.rwcmd.ac.uk/staff/paula-gardiner'],
                ['Martin Little', 'FTCL', 'Saxophone', 'Has played everything from classical to big band jazz, in venues from jazz clubs to the state ballroom at Buckingham Palace.', 'https://www.martinlittle.co.uk/index.php/biography/', 'Visit his website', 'https://www.martinlittle.co.uk/index.php/biography/'],
            ],
            'military-bands' => [
                ['Rachel Smith', 'FTCL', 'Flute', 'Has been principal flute of the Band of the Coldstream Guards, and performed in concert halls across Europe, the USA and Japan.', 'https://www.rachelsmithflute.co.uk', 'Visit her website', 'https://www.householddivision.org.uk/musicians-articles-smith'],
                ['Andy Lightfoot', 'LTCL FTCL', 'Clarinet and saxophone', 'Has been principal clarinet and saxophone of the Band of the Welsh Guards, playing at events such as Trooping the Colour.', 'https://encoremusicians.com/Andy-Lightfoot', 'See his profile', 'https://encoremusicians.com/Andy-Lightfoot'],
            ],
            'teachers-composers' => [
                ['Vanessa Latarche', 'FTCL', 'Piano', 'Appointed Head of Keyboard at the Royal College of Music in 2005. Has performed all 48 of Bach’s Preludes and Fugues over four evenings in a row.', 'https://www.rcm.ac.uk/keyboard/professors/details?id=92233', 'Royal College of Music profile', 'https://www.rcm.ac.uk/keyboard/professors/details?id=92233'],
                ['Caroline Emery', 'LTCL', 'Double bass', 'Helped open up the double bass to young children through the Yorke Mini-Bass Project from 1984, and wrote the Bass is Best books.', 'https://www.rcm.ac.uk/strings/professors/details?id=01261', 'Royal College of Music profile', 'https://www.rcm.ac.uk/strings/professors/details?id=01261'],
                ['John Hardy', 'LTCL', 'Composer and trumpet', 'Has composed for film, opera and theatre in Wales and around the world. His LTCL was on the trumpet.', 'https://www.rwcmd.ac.uk/staff/john-hardy', 'Royal Welsh College profile', 'https://www.rwcmd.ac.uk/staff/john-hardy'],
                ['Simon Carr', 'LTCL FTCL', 'Woodwind', 'Led woodwind and brass at Radley College for 27 years, alongside orchestral, session and musical theatre work.', 'https://www.ram.ac.uk/profile/simon-carr', 'Royal Academy of Music profile', 'https://www.ram.ac.uk/profile/simon-carr'],
                ['Jonathan Clinch', 'FTCL', 'Organ', 'Organist and lecturer who completed Herbert Howells’s unfinished Cello Concerto, recorded with the Royal Scottish National Orchestra.', 'https://www.ram.ac.uk/profile/jonathan-clinch', 'Royal Academy of Music profile', 'https://www.ram.ac.uk/profile/jonathan-clinch'],
                ['Briony Cox-Williams', 'FTCL', 'Piano', 'Pianist and researcher whose work has centred on women in music, from the salons of the 1800s onwards.', 'https://www.ram.ac.uk/profile/briony-cox-williams', 'Royal Academy of Music profile', 'https://www.ram.ac.uk/profile/briony-cox-williams'],
            ],
            'trinity-stories' => [
                ['Joseph', null, 'Grade 8 Rock & Pop Guitar', 'At 11 he played Zack in the touring production of School of Rock. He says learning his exam songs helped him learn the solos.', 'https://www.trinitycollege.com/about-us/success-stories/joseph', null, null, 'fUZKNIWwl64'],
                ['Bertie', null, 'Grade 7 Rock & Pop Drums', 'By 12 he had been in the film Wonka and in The Witches at the National Theatre, and was working through his drum grades.', 'https://www.trinitycollege.com/about-us/success-stories/bertie', null, null, null],
                ['Kayleigh', null, 'Grade 5 Rock & Pop Vocals', 'A blood infection took away her singing voice. She built it back up and passed her exam.', 'https://www.trinitycollege.com/about-us/success-stories/kayleigh', null, null, 'QkhtQZXwSRg'],
                ['Miguel', null, 'LTCL Piano', 'Came back to the piano after around 25 years away, and went from graded exams to a diploma.', 'https://www.trinitycollege.com/about-us/success-stories/Miguel', null, null, null],
                ['Aurora', null, 'LTCL Violin', 'Took her first Trinity exam at five. By 15 she had her LTCL and had played as a soloist at festivals around Europe.', 'https://www.trinitycollege.com/about-us/success-stories/aurora-darrigo-story', null, null, null],
                ['Lara', null, 'Singing teacher', 'Sang professionally for 20 years before she became a teacher. She says studying Trinity’s syllabus changed the way she teaches.', 'https://www.trinitycollege.com/about-us/success-stories/lara', null, null, null],
            ],
        ];
    }
};
