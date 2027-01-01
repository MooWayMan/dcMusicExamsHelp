<?php

// tests/Feature/Auth/ConfirmEmailBeforeDashboardTest.php
//
// A dashboard is chosen by email address alone, so until an address is
// confirmed its account must see nobody's pupils. Found 31 Dec 2026: signing
// up with a teacher's email opened that teacher's dashboard.

use App\Models\ExamContact;
use App\Models\ExamEntry;
use App\Models\Order;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

function teacherWithPupil(string $email): void
{
    $contact = ExamContact::create(['name' => 'Real Teacher', 'email' => $email]);
    $contact->addType('teacher');
    ExamEntry::create([
        'order_id' => Order::factory()->create()->id, 'teacher_contact_id' => $contact->id,
        'candidate_name' => 'Pupil Private', 'candidate_number' => '1-1', 'grade' => '1',
        'subject_area' => 'Piano', 'delivery_method' => 'Digital', 'exam_date' => now()->subMonth(),
    ]);
}

function signUpAs(string $email): User
{
    test()->post('/register', [
        'name' => 'Somebody', 'email' => $email, 'role' => 'teacher',
        'password' => 'Trumpet-2027-Blues', 'password_confirmation' => 'Trumpet-2027-Blues',
        'marketing_consent' => false,
    ])->assertRedirect();

    return User::where('email', $email)->sole();
}

beforeEach(fn () => Notification::fake());

test('signing up with a teacher\'s address shows none of their pupils until the emailed link is pressed', function () {
    teacherWithPupil('real@example.com');
    $user = signUpAs('real@example.com');

    $this->get('/dashboard')->assertRedirect(route('verification.notice'));
    $this->get('/dashboard/export/csv')->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/VerifyEmail')->where('email', 'real@example.com'));

    $link = '';
    Notification::assertSentTo($user, VerifyEmail::class, function ($mail) use ($user, &$link) {
        $message = $mail->toMail($user);
        $link = $message->actionUrl;

        return $message->subject === 'Confirm your email to open your dashboard';
    });

    $this->get($link)->assertRedirect();
    // The page's data, not its HTML: with `npm run dev` running, a second page in
    // one test is handed the first one's server-drawn HTML.
    $this->get('/dashboard')->assertOk()
        ->assertInertia(fn ($page) => $page->has('examEntries', 1)->where('examEntries.0.candidate_name', 'Pupil Private'));
});

test('every page and download that shows pupils is behind the check', function () {
    $open = collect(Route::getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'dashboard') || str_starts_with($route->uri(), 'admin'))
        ->reject(fn ($route) => in_array('verified', $route->gatherMiddleware(), true))
        ->map(fn ($route) => $route->uri())
        ->values()
        ->all();

    expect($open)->toBe([]);
});

test('changing to someone else\'s address closes the dashboard until it is confirmed', function () {
    teacherWithPupil('real@example.com');
    $user = User::factory()->create(['role' => 'teacher', 'email' => 'mine@example.com']);

    $this->actingAs($user)
        ->patch('/settings/profile', ['name' => 'Somebody', 'email' => 'real@example.com'])
        ->assertRedirect(route('verification.notice'));

    Notification::assertSentTo($user, VerifyEmail::class);
    $this->get('/dashboard')->assertRedirect(route('verification.notice'));
});

test('email preferences belong to whoever confirmed the address', function () {
    Subscriber::factory()->create(['email' => 'real@example.com', 'marketing_consent_at' => now()]);
    $this->actingAs(User::factory()->unverified()->create(['email' => 'real@example.com']));

    $this->get('/settings/profile')->assertInertia(fn ($page) => $page->where('marketingConsent', false));
    $this->patch('/settings/email-preferences', [])->assertRedirect(route('verification.notice'));

    expect(Subscriber::sole()->marketing_consent_at)->not->toBeNull();
});

test('resetting a password by email confirms the address, and signs out anyone already in', function () {
    $user = signUpAs('real@example.com');
    $this->get(route('verification.notice'))->assertOk();
    $strangersSession = session()->all();
    Auth::logout();
    $this->flushSession();

    $this->post('/reset-password', [
        'token' => Password::createToken($user), 'email' => 'real@example.com',
        'password' => 'Cornet-2027-March', 'password_confirmation' => 'Cornet-2027-March',
    ])->assertSessionHasNoErrors();
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->app['auth']->forgetGuards();
    $this->withSession($strangersSession)->get('/dashboard')->assertRedirect(route('login'));
});

test('accounts from before the check carry on as they were', function () {
    $old = User::factory()->unverified()->create(['created_at' => '2026-07-14 09:30:00']);
    $confirmed = User::factory()->create(['email_verified_at' => '2026-03-31 10:00:00']);

    (require database_path('migrations/2026_12_31_160000_accept_existing_accounts_as_verified.php'))->up();

    expect($old->fresh()->email_verified_at->toDateTimeString())->toBe('2026-07-14 09:30:00')
        ->and($confirmed->fresh()->email_verified_at->toDateTimeString())->toBe('2026-03-31 10:00:00');
    $this->actingAs($old->fresh())->get('/dashboard')->assertOk();
});

test('Paul cannot log in as an account that would only show the confirm page', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $waiting = User::factory()->unverified()->create(['role' => 'teacher']);

    $this->actingAs($admin)->post("/admin/users/{$waiting->id}/impersonate")->assertRedirect();

    expect(Auth::id())->toBe($admin->id);
});
