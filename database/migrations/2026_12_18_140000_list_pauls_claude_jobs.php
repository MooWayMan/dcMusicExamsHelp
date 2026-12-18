<?php

// database/migrations/2026_12_18_140000_list_pauls_claude_jobs.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A job can now exist before its token has been pasted in, so the Claude Jobs
 * page can list every one of Paul's scheduled tasks and he only adds the
 * tokens. On the live site only, the nine tasks he had on 18 Dec 2026 are put
 * on the page (an existing row for the same task is left alone).
 */
return new class extends Migration
{
    private const JOBS = [
        ['Prize claims – musicExams', 'Thursdays 18:54', 'trig_012xpUN4XaJb1yyHSrpfzCh3', 'Reads Gmail for winners claiming a prize, ticks Claimed and fills Their choice on Prizes, and lists the cards to buy.'],
        ['Daily email sort', 'Every day 17:45', 'trig_01SEwmgJzdLVWUkeyk2TtvWu', 'Sorts the inbox and keeps the Trello Jobs board up to date.'],
        ['Weekly work log', 'Sundays 19:44', 'trig_01CTH6FSsdwcEziMG5MXhWoM', "Writes the week's jobs onto the Trello Work Log board."],
        ['Site stats – musicExams + Piano Tabs', 'Mondays 19:12', 'trig_016Aicp1AwAxZGFRYnfwsyKA', 'Who used musicexams.help and Piano Tabs this week, and the Piano Tabs inbox.'],
        ["Money owed – St Anselm's", 'Fridays 18:37', 'trig_01A8jB1V8CBuMRjdJvKKg4hL', 'Families behind on lesson fees in Music Register, with Gmail drafts to check.'],
        ['Quarter-end checklist – musicExams', '3 Jan, Apr, Jul and Oct at 10:47', 'trig_019wJssKcHBNVrbbcSWxkQ1L', 'Results, draws, certificates, prizes, teacher emails and remittance for the quarter just ended.'],
        ['Hosting bill check', '27th of each month, 19:23', 'trig_012TkN6AxHcyUrSba2dN5gY2', 'Laravel Cloud and Neon bills against target, and anything wasting money.'],
        ['Deadlines radar', '1st of each month, 08:41', 'trig_01NoBZEjKUhauTqDz3RMngXc', 'Renewals, expiries and closing dates in the next 6 weeks.'],
        ['Before term: register offline check', 'Once, Sat 2 Jan 11:20', 'trig_01KxZUJQGctVkbhyF2aJ2vpQ', 'Checks PowerSync, the register app and Neon before the first school day.'],
    ];

    public function up(): void
    {
        Schema::table('claude_jobs', function (Blueprint $table) {
            $table->text('token')->nullable()->change();
        });

        if (! app()->environment('production')) {
            return;
        }

        $now = now();

        foreach (self::JOBS as [$name, $when, $triggerId, $what]) {
            if (DB::table('claude_jobs')->where('trigger_id', $triggerId)->exists()) {
                continue;
            }

            DB::table('claude_jobs')->insert([
                'name' => $name,
                'schedule_label' => $when,
                'trigger_id' => $triggerId,
                'description' => $what,
                'token' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('claude_jobs')->whereNull('token')->delete();

        Schema::table('claude_jobs', function (Blueprint $table) {
            $table->text('token')->nullable(false)->change();
        });
    }
};
