<?php

// tests/Feature/CommissionSchemeTest.php
//
// The teacher commission scheme: the public page, joining it, the emails and
// the admin list. The calculator's sums are in tests/js/commission.test.ts.

use App\Mail\CommissionMemberJoined;
use App\Mail\CommissionWelcome;
use App\Models\CommissionMember;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

function commissionForm(array $overrides = []): array
{
    return [
        'name' => 'Tina Teacher',
        'email' => 'Tina@Example.com',
        'joining_as' => 'teacher',
        'school_name' => null,
        'pupils_per_year' => '5-9',
        'agreed' => true,
        'rules_version' => config('commission_rules.version'),
        'marketing_consent' => false,
        'source' => null,
        'website_url' => '',
        ...$overrides,
    ];
}

beforeEach(function () {
    Mail::fake();
});

test('the calculator sums are right', function () {
    $process = new Process(
        ['node', '--import', './tests/js/register-alias.mjs', '--test', 'tests/js/commission.test.ts'],
        base_path(),
    );
    $process->setTimeout(120);
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getOutput().$process->getErrorOutput());
});

test('the page gets its figures from config', function () {
    $this->get('/teacher-commission')->assertOk()->assertInertia(
        fn ($page) => $page
            ->component('TeacherCommission')
            ->where('year', 2027)
            ->where('digitalPercent', 12)
            ->where('faceToFace.0.percent', 10)
            ->where('faceToFace.1.from', 10)
            ->where('minimumPayment', config('commission.minimum_payment_pence'))
            ->where('rules.version', config('commission_rules.version'))
            ->has('rules.sections', count(config('commission_rules.sections')))
            ->has('pupilBands', 4)
    );
});

test('the rules say the same figures as config', function () {
    $rules = json_encode(config('commission_rules.sections'), JSON_UNESCAPED_UNICODE);

    expect($rules)
        ->toContain('Digital practical grades and diplomas: '.config('commission.digital_percent').'% of the exam fee')
        ->toContain('The exam date is in '.config('commission.year').'.');

    foreach (config('commission.face_to_face') as $rate) {
        $band = $rate['to'] ? "{$rate['from']} to {$rate['to']}" : "{$rate['from']} or more";
        expect($rules)->toContain("Face-to-face, {$band} pupils in one session: {$rate['percent']}% of the exam fees");
    }
});

test('the join form shows the rules over the form, never by leaving it', function () {
    $sources = guardSources();
    $form = $sources['resources/js/components/commission/CommissionJoinForm.vue'];

    expect($form)
        ->toContain('<CommissionRulesPopup')
        ->toContain('mainPoints(terms)')
        ->toContain('rules_version: props.rules.version')
        ->not->toContain('/teacher-commission/rules');
});

test('everything the join form insists on is marked with a star', function () {
    $form = guardSources()['resources/js/components/commission/CommissionJoinForm.vue'];

    foreach (['name', 'email', 'joining_as', 'pupils_per_year', 'school_name', 'agreed'] as $field) {
        expect($form)->toMatch('/v-model="form\.'.$field.'"[^>]*\srequired\s*\/>/', $field);
    }
});

test('someone signed in finds their own name and email on the join form', function () {
    expect(guardSources()['resources/js/components/commission/CommissionJoinForm.vue'])
        ->toContain("name: user.value?.name ?? ''")
        ->toContain("email: user.value?.email ?? ''");
});

test('the rules are laid out in one place', function () {
    $files = array_keys(array_filter(
        guardSources(),
        fn (string $code, string $path) => str_starts_with($path, 'resources/js/') && str_contains($code, 'in rules.sections'),
        ARRAY_FILTER_USE_BOTH,
    ));

    expect($files)->toBe(['resources/js/components/commission/CommissionRulesText.vue']);
});

test('a teacher can join, and what they agreed to is saved', function () {
    $this->postJson('/teacher-commission/join', commissionForm(['source' => 'Facebook']))
        ->assertOk()
        ->assertJson(['success' => true, 'emailed' => true]);

    $member = CommissionMember::sole();

    expect($member->name)->toBe('Tina Teacher')
        ->and($member->email)->toBe('tina@example.com')
        ->and($member->joining_as)->toBe('teacher')
        ->and($member->school_name)->toBe('')
        ->and($member->pupils_per_year)->toBe('5-9')
        ->and($member->rules_version)->toBe(config('commission_rules.version'))
        ->and($member->rules_agreed['sections'])->toHaveCount(count(config('commission_rules.sections')))
        ->and($member->agreed_at)->not->toBeNull()
        ->and($member->source)->toBe('facebook');

    Mail::assertSent(CommissionWelcome::class, fn ($mail) => $mail->hasTo('tina@example.com'));
    Mail::assertSent(CommissionMemberJoined::class, fn ($mail) => $mail->hasTo('musicexams@musicexams.help'));
});

test('a school must give its name', function () {
    $this->postJson('/teacher-commission/join', commissionForm(['joining_as' => 'school']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('school_name');

    $this->postJson('/teacher-commission/join', commissionForm(['joining_as' => 'school', 'school_name' => 'Hilltop Music']))
        ->assertOk();

    expect(CommissionMember::sole()->school_name)->toBe('Hilltop Music');
});

test('someone who teaches privately and for a school can join as both', function () {
    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();
    $this->postJson('/teacher-commission/join', commissionForm(['joining_as' => 'school', 'school_name' => 'Hilltop Music']))->assertOk();

    expect(CommissionMember::count())->toBe(2);
});

test('joining again keeps the first record and does not tell Paul twice', function () {
    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();
    $this->postJson('/teacher-commission/join', commissionForm(['name' => 'Someone Else', 'pupils_per_year' => '20+']))->assertOk();

    expect(CommissionMember::sole()->name)->toBe('Tina Teacher');
    Mail::assertSentCount(3);
    Mail::assertSent(CommissionMemberJoined::class, 1);
});

test('a new version of the rules is a new record beside the old one', function () {
    $first = config('commission_rules.version');
    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();

    config(['commission_rules.version' => $first + 1]);
    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();

    expect(CommissionMember::orderBy('rules_version')->pluck('rules_version')->all())->toBe([$first, $first + 1]);
});

test('nobody joins without agreeing, or by agreeing to rules that have changed', function (array $bad, string $field) {
    $this->postJson('/teacher-commission/join', commissionForm($bad))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(CommissionMember::count())->toBe(0);
    Mail::assertNothingSent();
})->with([
    'box not ticked' => [['agreed' => false], 'agreed'],
    'old rules' => [['rules_version' => 0], 'rules_version'],
    'no pupils chosen' => [['pupils_per_year' => ''], 'pupils_per_year'],
    'a link as a name' => [['name' => 'See https://spam.example'], 'name'],
    'a markdown link as a name' => [['name' => '[Click](spam)'], 'name'],
]);

test('honeypot: a bot is thanked and nothing is saved or sent', function () {
    $this->postJson('/teacher-commission/join', commissionForm(['website_url' => 'https://spam.example']))
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(CommissionMember::count())->toBe(0);
    Mail::assertNothingSent();
});

test('throttle: the sixth try in a minute is refused', function () {
    for ($i = 1; $i <= 5; $i++) {
        $this->postJson('/teacher-commission/join', commissionForm(['email' => "t{$i}@example.com"]))->assertOk();
    }

    $this->postJson('/teacher-commission/join', commissionForm(['email' => 't6@example.com']))->assertStatus(429);
});

test('joining without answering the news question is refused', function () {
    $form = commissionForm();
    unset($form['marketing_consent']);

    $this->postJson('/teacher-commission/join', $form)->assertJsonValidationErrors('marketing_consent');
    expect(CommissionMember::count())->toBe(0);
});

test('everyone who joins gets service emails, and only a yes is consent to news and offers', function () {
    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();
    expect(Subscriber::sole())
        ->email->toBe('tina@example.com')
        ->role->toBe('teacher')
        ->marketing_consent_at->toBeNull();

    $this->postJson('/teacher-commission/join', commissionForm(['email' => 'news@example.com', 'marketing_consent' => true]))->assertOk();

    expect(Subscriber::where('email', 'news@example.com')->sole())
        ->source->toBe('commission_scheme')
        ->marketing_consent_at->not->toBeNull();
});

test('an existing subscriber keeps their own details when they say yes', function () {
    Subscriber::factory()->create(['name' => 'T. Teacher', 'email' => 'Tina@example.com', 'source' => 'website', 'marketing_consent_at' => null]);

    $this->postJson('/teacher-commission/join', commissionForm(['marketing_consent' => true]))->assertOk();

    expect(Subscriber::sole())
        ->name->toBe('T. Teacher')
        ->source->toBe('website')
        ->marketing_consent_at->not->toBeNull();
});

test('the welcome email carries every rule they agreed to', function () {
    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();

    $html = html_entity_decode((new CommissionWelcome(CommissionMember::sole()))->render(), ENT_QUOTES);

    expect($html)->toContain('Hi Tina');
    foreach (config('commission_rules.sections') as $section) {
        expect($html)->toContain($section['title']);
        foreach ($section['blocks'] as $block) {
            foreach ($block['list'] ?? [$block['text']] as $line) {
                expect($html)->toContain($line);
            }
        }
    }
});

test('the email to Paul says who joined', function () {
    $this->postJson('/teacher-commission/join', commissionForm(['joining_as' => 'school', 'school_name' => 'Hilltop Music']))->assertOk();

    expect((new CommissionMemberJoined(CommissionMember::sole()))->render())
        ->toContain('Tina Teacher')
        ->toContain('Hilltop Music')
        ->toContain('/admin/commission-members');
});

test('the site has nowhere to keep bank details', function () {
    foreach (Schema::getColumnListing('commission_members') as $column) {
        expect($column)->not->toMatch('/bank|sort_code|account|iban/');
    }
});

test('the admin list is for admins only', function () {
    $this->get('/admin/commission-members')->assertRedirect('/login');

    $this->actingAs(User::factory()->create(['role' => 'teacher']))
        ->get('/admin/commission-members')
        ->assertForbidden();
});

test('the admin list shows who joined', function () {
    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();

    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get('/admin/commission-members')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/CommissionMembers/Index')
            ->has('members', 1)
            ->where('members.0.name', 'Tina Teacher')
            ->where('members.0.joining_as', 'Teacher')
            ->where('members.0.pupils', '5 to 9')
            ->where('members.0.source', 'Not known'));
});

test('/earn is the short address for the page', function () {
    $this->get('/earn')->assertStatus(302)->assertRedirect('/teacher-commission?utm_source=earn');
    $this->get('/earn?utm_source=facebook')->assertRedirect('/teacher-commission?utm_source=facebook');
});

test('the promo gets its figures from config and takes itself down after the scheme year', function () {
    $this->travelTo('2027-12-31 12:00:00');
    $this->get('/for-teachers')->assertInertia(
        fn ($page) => $page->where('commissionScheme', ['year' => 2027, 'percent' => 12, 'faceToFace' => config('commission.face_to_face.0'), 'joined' => false])
    );

    $this->travelTo('2028-01-01 12:00:00');
    $this->get('/for-teachers')->assertInertia(fn ($page) => $page->where('commissionScheme', null));
});

test('the promo is on the pages teachers use, and never on the parent or student pages', function () {
    $sources = guardSources();

    foreach (['Welcome', 'ForTeachers', 'TeacherAwards', 'SwitchToCentre120', 'Incentives', 'Dashboard'] as $name) {
        expect(substr_count($sources["resources/js/pages/{$name}.vue"], '<CommissionPromo'))->toBe(1, $name);
    }

    foreach (['ForParents', 'ForStudents'] as $name) {
        expect($sources["resources/js/pages/{$name}.vue"])->not->toContain('CommissionPromo');
    }

    expect($sources['resources/js/pages/Dashboard.vue'])
        ->toContain("canEarnCommission = computed(() => ['teacher', 'school_admin', 'admin']")
        ->toMatch('/v-if="canEarnCommission"[^>]*>\s*<CommissionPromo look="dashboard"/');
});

test('joining with a no leaves an unsubscribed person unsubscribed', function () {
    Subscriber::factory()->create(['email' => 'tina@example.com', 'unsubscribed_at' => now(), 'marketing_consent_at' => null]);

    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();

    expect(Subscriber::sole())->unsubscribed_at->not->toBeNull()->marketing_consent_at->toBeNull();
});

test('someone signed in who has joined is told so instead of being asked again', function () {
    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();

    $this->actingAs(User::factory()->create(['role' => 'teacher', 'email' => 'tina@example.com']))
        ->get('/for-teachers')
        ->assertInertia(fn ($page) => $page->where('commissionScheme.joined', true));

    $this->actingAs(User::factory()->create(['role' => 'teacher']))
        ->get('/for-teachers')
        ->assertInertia(fn ($page) => $page->where('commissionScheme.joined', false));
});

test('the dashboard has the rules to open over itself, only for someone who has joined', function () {
    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();

    $this->actingAs(User::factory()->create(['role' => 'teacher', 'email' => 'tina@example.com']))
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('commissionRules.version', config('commission_rules.version'))->has('commissionRules.sections'));

    $this->actingAs(User::factory()->create(['role' => 'teacher']))
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('commissionRules', null));

    expect(guardSources()['resources/js/pages/Dashboard.vue'])->toContain('<CommissionPromo look="dashboard" :rules="commissionRules" />');
});

test('after joining, the account page already has their name and email', function (array $form, string $role) {
    $this->get('/register')->assertInertia(fn ($page) => $page->where('prefill', null));

    $this->postJson('/teacher-commission/join', commissionForm($form))->assertOk();

    $this->get('/register')->assertInertia(fn ($page) => $page->where('prefill', [
        'name' => 'Tina Teacher', 'email' => 'tina@example.com', 'role' => $role,
    ]));
})->with([
    'teacher' => [[], 'teacher'],
    'school' => [['joining_as' => 'school', 'school_name' => 'Hilltop Music'], 'school_admin'],
]);

test('the page says they are in instead of asking again', function () {
    $joinedAs = fn (?string $email) => fn ($page) => $page->where('joinedAs', $email);
    $this->get('/teacher-commission')->assertInertia($joinedAs(null));

    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();
    $this->get('/teacher-commission')->assertInertia($joinedAs('tina@example.com'));

    // Another visit, signed in.
    $this->flushSession();
    $this->get('/teacher-commission')->assertInertia($joinedAs(null));
    $this->actingAs(User::factory()->create(['role' => 'teacher', 'email' => 'tina@example.com']))
        ->get('/teacher-commission')->assertInertia($joinedAs('tina@example.com'));
});

test('an account that has not confirmed its email is not told whether that address has joined', function () {
    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();
    $this->flushSession();

    $this->actingAs(User::factory()->unverified()->create(['role' => 'teacher', 'email' => 'tina@example.com']))
        ->get('/teacher-commission')
        ->assertInertia(fn ($page) => $page->where('joinedAs', null)->where('commissionScheme.joined', false));
});

test('nobody can read a name and email by guessing the dashboard link', function () {
    $this->postJson('/teacher-commission/join', commissionForm())->assertOk();

    $this->get('/teacher-commission/dashboard/'.CommissionMember::sole()->id)->assertForbidden();
});

test('every link in the rules is on words that are really there, once', function () {
    foreach (config('commission_rules.sections') as $section) {
        foreach ($section['blocks'] as $block) {
            if (isset($block['link'])) {
                expect(substr_count($block['text'], $block['link']['words']))->toBe(1);
            }
        }
    }
});

test('signed-in pages still open if the members table is not there yet', function () {
    Schema::drop('commission_members');

    $this->actingAs(User::factory()->create(['role' => 'teacher']))
        ->get('/for-teachers')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('commissionScheme.joined', false));
});
