<?php

// tests/Feature/CommissionAccountTest.php
//
// Opening a dashboard after joining the commission scheme: the button in the
// welcome email, then a password, and nothing else. The button is what proves
// the address is theirs, so without it there is no way in.

use App\Mail\CommissionWelcome;
use App\Models\CommissionMember;
use App\Models\ExamContact;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\CommissionScheme;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

const NEW_PASSWORD = ['password' => 'Trumpet-2027-Blues', 'password_confirmation' => 'Trumpet-2027-Blues'];

function joinedMember(array $extra = []): CommissionMember
{
    app(CommissionScheme::class)->join([
        'name' => 'Tina Teacher', 'email' => 'tina@example.com', 'joining_as' => 'teacher',
        'school_name' => null, 'pupils_per_year' => '5-9', 'marketing_consent' => false, 'source' => null,
        ...$extra,
    ]);

    return CommissionMember::sole();
}

function emailButton(CommissionMember $member): string
{
    return URL::signedRoute('teacher-commission.dashboard', $member);
}

beforeEach(function () {
    Mail::fake();
    Notification::fake();
});

test('the email button, a password, and they are on their dashboard', function (array $joined, string $role) {
    $member = joinedMember($joined);

    expect((new CommissionWelcome($member))->render())->toContain('Choose a password');

    $this->get(emailButton($member))->assertRedirect('/teacher-commission/password');
    $this->get('/teacher-commission/password')->assertOk()->assertInertia(fn ($page) => $page
        ->component('auth/ChoosePassword')
        ->where('firstName', 'Tina')
        ->where('email', 'tina@example.com'));
    $this->post('/teacher-commission/password', NEW_PASSWORD)->assertRedirect(route('dashboard'));
    $this->get('/dashboard')->assertOk();

    $user = User::sole();
    expect(Auth::id())->toBe($user->id)
        ->and($user->name)->toBe('Tina Teacher')
        ->and($user->email)->toBe('tina@example.com')
        ->and($user->role)->toBe($role)
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(ExamContact::findByEmail('tina@example.com')?->user_id)->toBe($user->id);

    // Already proved, so no second email asking them to confirm it.
    Notification::assertNothingSent();
})->with([
    'teacher' => [[], 'teacher'],
    'school' => [['joining_as' => 'school', 'school_name' => 'Hilltop Music'], 'school_admin'],
]);

test('joining on its own never opens a dashboard', function () {
    $this->postJson('/teacher-commission/join', [
        'name' => 'Tina Teacher', 'email' => 'tina@example.com', 'joining_as' => 'teacher', 'school_name' => null,
        'pupils_per_year' => '5-9', 'agreed' => true, 'rules_version' => config('commission_rules.version'),
        'marketing_consent' => false, 'source' => null, 'website_url' => '',
    ])->assertOk();

    $this->get('/teacher-commission/password')->assertRedirect(route('login'));
    $this->post('/teacher-commission/password', NEW_PASSWORD)->assertRedirect(route('login'));

    expect(User::count())->toBe(0);
});

test('their answer about news and offers is kept', function (bool $wantsNews) {
    $this->get(emailButton(joinedMember(['marketing_consent' => $wantsNews])));
    $this->post('/teacher-commission/password', NEW_PASSWORD);

    expect(Subscriber::sole()->marketing_consent_at !== null)->toBe($wantsNews);
})->with(['yes' => true, 'no' => false]);

test('the two passwords must match', function () {
    $this->get(emailButton(joinedMember()));
    $this->post('/teacher-commission/password', [...NEW_PASSWORD, 'password_confirmation' => 'something else'])
        ->assertSessionHasErrors('password');

    expect(User::count())->toBe(0);
});

test('once they have a dashboard the button logs them in or opens it, and cannot change the password', function () {
    $member = joinedMember();
    $user = User::factory()->create(['role' => 'teacher', 'email' => 'Tina@example.com']);

    expect((new CommissionWelcome($member))->render())->toContain('Open your dashboard');
    $this->get(emailButton($member))->assertRedirect(route('login'));
    $this->post('/teacher-commission/password', NEW_PASSWORD)->assertRedirect(route('login'));
    expect($user->fresh()->password)->toBe($user->password);

    $this->actingAs($user)->get(emailButton($member))->assertRedirect(route('dashboard'));
});

test('a stranger who signed up with their address first is replaced, and signed out', function () {
    $member = joinedMember();
    $stranger = User::factory()->unverified()->create(['name' => 'Stranger', 'email' => 'tina@example.com', 'role' => 'parent']);

    $this->get(emailButton($member))->assertRedirect('/teacher-commission/password');
    $this->post('/teacher-commission/password', NEW_PASSWORD)->assertRedirect(route('dashboard'));

    $user = User::sole();
    expect($user->id)->toBe($stranger->id)
        ->and($user->name)->toBe('Tina Teacher')
        ->and($user->role)->toBe('teacher')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check(NEW_PASSWORD['password'], $user->password))->toBeTrue();
});
