<?php

// app/Console/Commands/CommissionDemo.php

namespace App\Console\Commands;

use App\Models\CommissionMember;
use App\Models\CommissionPayment;
use App\Models\ExamContact;
use App\Models\ExamEntry;
use App\Models\Instrument;
use App\Models\Order;
use App\Models\User;
use App\Services\CommissionLedger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Made-up teachers and exams for trying out the commission pages. While they
 * are in, the commission sums pretend it is April 2027, so there is something
 * to pay. Everything it makes is on a DEMO- order or a commission-demo.test
 * email, and --remove deletes exactly that.
 */
class CommissionDemo extends Command
{
    protected $signature = 'commission:demo {--remove : Take the made-up teachers and exams away again}';

    protected $description = 'Add made-up commission teachers and exams to try the pages with (never on the live site)';

    private const DOMAIN = '@commission-demo.test';

    private const ORDER = 'DEMO-';

    private const TODAY = '2027-04-12 10:00:00';

    public function handle(CommissionLedger $ledger): int
    {
        if (app()->isProduction()) {
            $this->error('This is the live site, so nothing was added.');

            return self::FAILURE;
        }

        DB::transaction(function () {
            $this->remove();

            if (! $this->option('remove')) {
                $this->add();
            }
        });

        if ($this->option('remove')) {
            Cache::forget(CommissionLedger::PRETEND_TODAY);
            $this->info('The made-up teachers and exams are gone, and the commission pages use today\'s date again.');

            return self::SUCCESS;
        }

        Cache::forever(CommissionLedger::PRETEND_TODAY, self::TODAY);
        $this->info('Added. The commission pages now pretend it is '.$ledger->today()->format('j F Y').'.');
        $this->line('Look at Commission in the admin menu. To see a teacher\'s dashboard, find Tina Demo in Users and log in as her.');

        return self::SUCCESS;
    }

    private function add(): void
    {
        $this->teacher('Tina Demo', 'tina');
        $this->teacher('Sam Demo', 'sam', school: 'Demo Music School');
        $this->teacher('Olly Demo', 'olly');

        // Tina: digital, a full face-to-face session, a session two short of
        // five, and one of everything that is not simply paid.
        $this->exam('tina', 'Amy Adams', '2', 57);
        $this->exam('tina', 'Ben Brown', '5', 80);
        foreach (['Cara Cole', 'Dan Dale', 'Eve Ellis', 'Fay Fox', 'Gus Gray', 'Hal Hunt'] as $pupil) {
            $this->exam('tina', $pupil, '3', 70, ['delivery_method' => 'Default', 'exam_date' => '2027-03-04']);
        }
        foreach (['Ivy Innes', 'Jon Jones', 'Kay King'] as $pupil) {
            $this->exam('tina', $pupil, '4', 75, ['delivery_method' => 'Default', 'exam_date' => '2027-03-06', 'subject_area' => 'Rock and Pop Guitar'], 'Guitar (Rock/Pop)');
        }
        $this->exam('tina', 'Lee Long', '1', 51, ['exam_date' => '2027-04-02'], confirmed: false);
        $this->exam('tina', 'May Moss', '1', 51, ['booked_on' => '2026-12-20']);
        $this->exam('tina', 'Ned Nash', '2', 57, ['notes' => ExamEntry::NOTE_CANCELLED]);
        $this->exam('tina', 'Oz Owen', '6', 91, ['booked_on' => null]);

        $this->exam('sam', 'Pam Park', '8', 125);
        $this->exam('sam', 'Ray Reid', '7', 112);

        // Under the £10 minimum, so it carries over.
        $this->exam('olly', 'Sue Shaw', '2', 57);
    }

    private function teacher(string $name, string $mailbox, string $school = ''): void
    {
        $email = $mailbox.self::DOMAIN;
        $role = $school === '' ? 'teacher' : 'school_admin';

        // Nobody is told the password: log in as them from Users.
        $user = User::create(['name' => $name, 'email' => $email, 'password' => Str::random(40), 'role' => $role]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $contact = ExamContact::create(['name' => $name, 'email' => $email, 'source' => 'commission_demo', 'user_id' => $user->id]);
        $contact->addType($role);

        CommissionMember::create([
            'name' => $name,
            'email' => $email,
            'joining_as' => $school === '' ? CommissionMember::TEACHER : CommissionMember::SCHOOL,
            'school_name' => $school,
            'pupils_per_year' => '10-19',
            'rules_version' => config('commission_rules.version'),
            'rules_agreed' => config('commission_rules'),
            'agreed_at' => '2027-01-04 09:00:00',
            'source' => 'demo',
        ]);
    }

    /** @param  array<string, mixed>  $extra */
    private function exam(string $mailbox, string $pupil, string $grade, int $fee, array $extra = [], string $instrument = 'Piano', bool $confirmed = true): void
    {
        $entry = [
            'candidate_name' => $pupil,
            'candidate_number' => self::ORDER.Str::random(8),
            'grade' => $grade,
            'fee' => $fee,
            'instrument_id' => Instrument::where('name', $instrument)->value('id'),
            'subject_area' => $instrument,
            'delivery_method' => 'Digital',
            'exam_date' => '2027-01-20',
            'booked_on' => '2027-01-10',
            'applicant_email' => $mailbox.self::DOMAIN,
            'source' => 'commission_demo',
            ...$extra,
        ];

        $order = Order::create([
            'trinity_order_number' => self::ORDER.Str::random(10),
            'delivery_method' => $entry['delivery_method'],
            'subject_area' => 'Music',
            'candidates' => 1,
            'order_status' => 'Delivered',
            'requested_start_date' => $entry['exam_date'],
            'commission_paid_at' => $confirmed ? '2027-04-09' : null,
        ]);

        $order->examEntries()->create($entry);
    }

    private function remove(): void
    {
        $theirs = fn ($query) => $query->where('email', 'like', '%'.self::DOMAIN);

        $theirs(CommissionPayment::query())->delete();
        $theirs(CommissionMember::query())->delete();

        $orders = Order::withTrashed()->where('trinity_order_number', 'like', self::ORDER.'%');
        ExamEntry::whereIn('order_id', (clone $orders)->select('id'))->delete();
        $orders->forceDelete();

        $theirs(ExamContact::withTrashed())->get()->each->forceDelete();
        $theirs(User::withTrashed())->get()->each->forceDelete();
    }
}
