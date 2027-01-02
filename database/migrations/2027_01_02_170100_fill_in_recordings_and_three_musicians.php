<?php

// database/migrations/2027_01_02_170100_fill_in_recordings_and_three_musicians.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Recordings for the musicians who have a good official one, found on
 * 2 Jan 2027, and three more musicians. Anyone whose card already has a
 * recording, or who is already listed, is left as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->musicians() as [$name, $letters, $subtitle, $detail, $link, $linkText, $proof]) {
            if (DB::table('success_stories')->where('section', 'soloists')->where('name', $name)->exists()) {
                continue;
            }

            DB::table('success_stories')->insert([
                'section' => 'soloists',
                'name' => $name,
                'letters' => $letters,
                'subtitle' => $subtitle,
                'detail' => $detail,
                'link' => $link,
                'link_text' => $linkText,
                'proof_url' => $proof,
                'position' => (int) DB::table('success_stories')->where('section', 'soloists')->max('position') + 1,
                'checked_on' => '2027-01-02',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($this->recordings() as $name => [$recording, $youtube, $spotify, $apple]) {
            DB::table('success_stories')
                ->where('name', $name)
                ->where('section', '!=', 'trinity-stories')
                ->whereNull('recording')
                ->whereNull('youtube_id')
                ->update([
                    'recording' => $recording,
                    'youtube_id' => $youtube,
                    'spotify_url' => $spotify ? "https://open.spotify.com/album/{$spotify}" : null,
                    'apple_url' => $apple ? "https://music.apple.com/gb/album/{$apple}" : null,
                ]);
        }
    }

    public function down(): void
    {
        DB::table('success_stories')->where('section', 'soloists')->whereIn('name', array_column($this->musicians(), 0))->delete();
        DB::table('success_stories')->whereIn('name', array_keys($this->recordings()))->where('section', '!=', 'trinity-stories')->update(['youtube_id' => null]);
    }

    /** name, letters, instrument, detail, link, button wording, proof */
    private function musicians(): array
    {
        return [
            ['Milen Earath', 'ATCL LTCL FTCL', 'Piano', 'Took all three Trinity diplomas by the age of 13. Won Second Prize at the Cambridge International Piano Competition in 2026, and has performed in India, Germany and Britain.', 'https://www.conservatoire-international-concert-series.org/past-performances/25-september-milen-earath/', 'Read more about him', 'https://www.conservatoire-international-concert-series.org/past-performances/13-february-milen-manoj-earath/'],
            ['Adrian Goss', 'FTCL', 'Voice (tenor)', 'Has sung as a soloist in concerts, recordings and broadcasts, and as a deputy at St Paul’s Cathedral and Westminster Abbey.', 'https://www.federationoffestivals.org.uk/adrian-goss', 'See his profile', 'https://www.feismaitiu.ie/welcome-to-cork-vocal-adjudicator-mr-adrian-goaa/'],
            ['David Patrick', 'LTCL FTCL', 'Organ', 'Has given organ recitals across the UK and Europe, and made several recordings. Was assistant to Harold Darke at St Michael’s, Cornhill, in London.', 'https://www.federationoffestivals.org.uk/node/136', 'See his profile', 'https://www.sande-award.co.uk/patron--adjudicators/'],
        ];
    }

    /** name => what you will hear, YouTube id, Spotify album id, Apple Music album id */
    private function recordings(): array
    {
        return [
            'Paul Beniston' => ['The solo that opens Mahler’s Fifth Symphony, and Shostakovich’s First Piano Concerto', 'dqgmfPUMmws', null, '1592986462'],
            'Gareth Small' => ['Song of Hope, with Mike Lovatt, Philip Cobb and Foden’s Band', 'O9UO-GOXk4Q', null, null],
            'Margaret Faultless' => ['Bach’s Double Violin Concerto with the Orchestra of the Age of Enlightenment, filmed in 1990', 'MaKnfDddgLI', null, null],
            'Daniel Bates' => ['The oboe in Mahler’s Second Symphony', 'd0JHZhhA7pc', null, null],
            'Cameron Sinclair' => ['A tour of the percussion in the opera The Skating Rink', 'fqmoZuT6HQw', null, null],
            'Boyan Ivanov' => ['Weber’s Clarinet Concerto No. 2 with the Plovdiv Philharmonic', 'LfzAkSy3HhU', null, null],
            'Ian Tracey' => ['The organ of Liverpool Cathedral', 'Efyp0nja5Zg', '4a6avGoQBY0FzBDQ9Yr7UP', '691332219'],
            'Vincent Ong' => ['His performance in the final of the 2025 Chopin Competition', 'xsVgT3vtruM', null, null],
            'Carol Williams' => ['A concert on the organ of Hull City Hall', 'cBFNyE3vuGE', null, null],
            'Richard Deering' => ['Piano music by Hubert Parry', null, '6EtDZJ4evYyqEOogfotBNZ', '1703610027'],
            'Geoffrey Govier' => ['Music for horn and early piano', 'CrtEGI5XGZU', '5jGWeT27KA0pSMycoRH921', '1743197246'],
            'Juan Rezzuto' => ['A Rachmaninov Prelude', '_CMCXoym03w', null, null],
            'David Hobourn' => ['Guilmant on the organ of Notre-Dame in Paris', '0IW2dRNH6ZM', null, null],
            'Milen Earath' => ['Prokofiev’s Piano Concerto No. 2 with the Guildhall Symphony Orchestra', 'to3U-UK02X8', null, null],
            'Ollie Woods' => ['Playing along to Dennis Chambers', 'MK3K0MAueZc', null, null],
            'Martin Speake' => ['His own music, with his big band and his quartet', 'BJk4Wz9oZfE', '3ZHGB5gW7Uw0ks4VX7CXpl', '1443271779'],
            'Jade Gall' => ['Syrinx by Debussy', '_FAn6JjvC9Q', null, null],
            'Mike Lovatt' => ['A Louis Armstrong medley with the Whitburn Band', 'xwSaPfYTvNI', null, null],
            'Paula Gardiner' => ['Her album Tales of Inclination', null, '0aPcyYQlMYe7qQENuVfsfP', '164410940'],
            'Rachel Smith' => ['Her album Summer Was in August', null, '6qsnEsa2IwedUvwoOPt3vu', '258994282'],
            'Andy Lightfoot' => ['Highlights of his recital at the London College of Music', 'j0kHr0zv7G4', null, null],
            'Vanessa Latarche' => ['A piano duet with Martin James Bartlett', 'cSo7yvrdKLM', null, null],
            'John Hardy' => ['Calm Space, a song for choir, and his music for the TV series Hinterland', 'oHYf6j8VEfI', '2mHB9chBl5Tkcv5mujnuVa', '875312605'],
            'Jonathan Clinch' => ['Organ music by Howells, Bach and Saxton', 'U5BRLdhuOHw', '77lw9PtRY1kmeRbprYaAgN', '1644565458'],
        ];
    }
};
