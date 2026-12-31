<?php

// database/migrations/2026_12_31_170100_fill_in_the_trinity_team.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Trinity Team page's first entries, from email signatures, the business
 * notes and Trinity's March 2023 chart, as they stood on 31 Dec 2026. From
 * here on the page itself is where the list is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('trinity_staff')->insert(array_map(fn (array $row) => [
            ...array_combine(['status', 'name', 'job_title', 'ask_about', 'email', 'phone', 'last_heard_on', 'notes'], $row),
            'created_at' => $now,
            'updated_at' => $now,
        ], $this->team()));
    }

    public function down(): void
    {
        DB::table('trinity_staff')->whereIn('name', array_column($this->team(), 1))->delete();
    }

    private function team(): array
    {
        return [
            ['current', 'Alistair Kennedy', 'Channel Sales Manager', 'Your centre: new venues, taking on another centre', 'alistair.kennedy@trinitycollege.com', '07785 979541', '2026-12-31', 'Jen said in June 2026 to go to Alistair from now on.'],
            ['current', 'Natalia Marengo', 'Music Operations Coordinator, UK & Ireland (live exams)', 'Classical & Jazz: session dates, entries, timetables', 'natalia.marengo@trinitycollege.com', '020 7820 6109', '2026-12-28', null],
            ['current', 'Georgina Morton', 'Operations Co-Ordinator (Live Exams), UKI Rock & Pop', 'Rock & Pop: session dates, entries, refunds', 'georgina.morton@trinitycollege.com', '020 3752 4715', '2026-12-09', 'Took over from Madeleine Gordon on 7 Sep 2026.'],
            ['current', 'Marc Givens', 'Exam Delivery Manager (Live exams)', 'Music Online Booking (Classical & Jazz)', 'marc.givens@trinitycollege.com', '020 7820 6115', '2026-03-11', 'Still named as the Music Online Booking contact in Georgina\'s email of 9 Dec 2026.'],
            ['current', 'Jen Flatman', 'Business Development Manager UK&I, Music', 'Syllabus questions, teachers, anything that matters', 'jen.flatman@trinitycollege.com', '07385 943495', '2026-12-22', 'Reliably replies.'],
            ['current', 'Toby Davies', 'Head of Business Development, Music and Performing Arts UK&I', 'The representative network, MyTrinity plans', 'toby.davies@trinitycollege.com', null, '2026-12-14', 'On the Zoom of 14 Dec 2026 with Alistair.'],
            ['current', 'Archie Ilias', 'Senior Operations Manager', 'Over the exam operations team', 'archie.ilias@trinitycollege.com', '020 3752 4693', '2026-06-23', 'Phone number is from the March 2023 chart.'],
            ['current', 'Kate Attard', 'Head of Sector Support, UK&I', 'MyTrinity accounts, digital exams, support tickets', 'katherine.attard@trinitycollege.com', '020 7820 3375', '2026-08-04', 'Doesn\'t work Monday afternoons.'],
            ['current', 'Natalie Christopher', 'Sector Support Manager, Arts & Music', 'Music hubs and schools, digital webinars', 'natalie.christopher@trinitycollege.com', null, '2026-06-26', null],
            ['current', 'Joy Hannah', 'Written Papers Coordinator', 'Theory exams on paper', 'joy.hannah@trinitycollege.com', null, '2026-08-04', 'Paper only. Sends digital theory questions to Liam Winkworth.'],
            ['current', 'Anna Dryer-Beers', 'Lead Senior Examiner, Music', 'Examiner visits', 'anna.dryer-beers@trinitycollege.com', null, '2026-07-07', 'Examined Liverpool and Wirral, 9 and 10 July 2026.'],
            ['current', 'Finance', 'Shared inbox', 'Remittances and missing payments', 'finance@trinitycollege.com', null, '2026-12-30', 'Their auto-reply says to ask your co-ordinator first. Ask the co-ordinator and copy Finance in.'],
            ['current', 'Customer Support', 'Shared inbox', 'General questions and support tickets', 'support@trinitycollege.com', '020 7820 6100', '2026-07-30', null],
            ['current', 'Music Online Booking helpline', 'Shared inbox', 'Classical & Jazz online bookings: corrections, cancellations', 'musicbooking@trinitycollege.com', '020 7820 6166', null, 'From Trinity\'s website.'],
            ['current', 'Ron Griffith', 'Exam Delivery Manager (Live Exams), UKI Music', 'Main contact above the co-ordinators', 'ronald.griffith@trinitycollege.com', '020 7820 6106', '2025-11-20', 'Last email was the spring 2026 dates request. Natalia and Georgina sent the 2027 ones. Phone number is from the March 2023 chart.'],
            ['check', 'Liam Winkworth', 'Digital Grades and Diplomas team', 'Digital theory exams', 'liam.winkworth@trinitycollege.com', null, null, 'You emailed him on 4 Aug 2026.'],
            ['check', 'Kat Stapley Smith', 'Sector Support Manager, Primary, SEND and Alternative Provision', 'Arts Award, the Access Fund, special needs', 'katherine.stapley-smith@trinitycollege.com', null, null, 'From Trinity\'s website, which still lists people who have left.'],
            ['left', 'Madeleine Gordon', 'Senior Exam Delivery Coordinator (ISE-Digital)', null, 'madeleine.gordon@trinitycollege.com', null, '2026-11-03', 'Left the music team on 7 Sep 2026. Rock & Pop is now Georgina Morton.'],
            ['left', 'Amy Morgan', 'Music Online Booking', null, null, null, '2026-08-20', 'Left on 21 Aug 2026. Classical & Jazz went back to Natalia Marengo.'],
            ['left', 'JJ Wheeler', 'National Development Manager, Rock & Pop', null, null, null, '2026-07-17', 'Left Trinity in Aug 2026, now at RSL Awards. Trinity\'s website still lists him.'],
        ];
    }
};
