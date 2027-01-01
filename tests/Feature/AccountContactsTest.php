<?php

// tests/Feature/AccountContactsTest.php
//
// Every account has a person on the contacts side (App\Services\AccountContacts),
// so a teacher who signs up can be picked when linking pupils, and their pupils
// reach their dashboard. Vicki Hambleton, 17 Dec 2026: signed up in July, never
// booked anything herself, so there was nobody to link Theadora to.

use App\Models\ContactEmail;
use App\Models\ExamContact;
use App\Models\ExamEntry;
use App\Models\Order;
use App\Models\User;
use App\Services\AccountContacts;
use Laravel\Fortify\Features;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

function registerAs(string $name, string $email, string $role): User
{
    test()->post(route('register.store'), [
        'name' => $name,
        'email' => $email,
        'role' => $role,
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'marketing_consent' => false,
    ])->assertRedirect();

    return User::where('email', $email)->firstOrFail();
}

test('a teacher who signs up with an unknown email gets a teacher contact', function () {
    $this->skipUnlessFortifyHas(Features::registration());
    $user = registerAs('Vicki Hambleton', 'vicki@example.com', 'teacher');

    $contact = ExamContact::findByEmail('vicki@example.com');
    expect($contact)->not->toBeNull()
        ->and($contact->name)->toBe('Vicki Hambleton')
        ->and($contact->user_id)->toBe($user->id)
        ->and($contact->hasType('teacher'))->toBeTrue();
});

test('each sign-up role gets the matching contact type', function (string $role, string $type) {
    $this->skipUnlessFortifyHas(Features::registration());
    registerAs('Someone', "{$role}@example.com", $role);

    expect(ExamContact::findByEmail("{$role}@example.com")->hasType($type))->toBeTrue();
})->with([
    ['school_admin', 'school_admin'],
    ['parent', 'parent'],
    ['self', 'candidate'],
]);

test('an existing contact is reused, any case, and only its blank user_id changes', function () {
    $this->skipUnlessFortifyHas(Features::registration());
    $existing = ExamContact::create(['name' => 'Roxanne Twomey', 'email' => 'SchoolOfRox@Example.com', 'source' => 'trinity_csv']);
    $existing->addType('parent');

    $user = registerAs('Rox T', 'schoolofrox@example.com', 'teacher');

    $existing->refresh();
    expect(ExamContact::count())->toBe(1)
        ->and($existing->name)->toBe('Roxanne Twomey')
        ->and($existing->email)->toBe('SchoolOfRox@Example.com')
        ->and($existing->user_id)->toBe($user->id)
        ->and($existing->types)->toBe(['parent']);
});

test('a contact found by one of its extra emails is reused', function () {
    $this->skipUnlessFortifyHas(Features::registration());
    $existing = ExamContact::create(['name' => 'Daniel Rogers', 'email' => 'info@example.com', 'source' => 'trinity_csv']);
    ContactEmail::create(['exam_contact_id' => $existing->id, 'email' => 'exams@example.com']);

    registerAs('Dan Rogers', 'exams@example.com', 'teacher');

    expect(ExamContact::count())->toBe(1)
        ->and($existing->fresh()->user_id)->not->toBeNull();
});

test('a user_id already on the contact is never replaced', function () {
    $other = User::factory()->create(['role' => 'teacher']);
    $existing = ExamContact::create(['name' => 'Clare', 'email' => 'clare@example.com', 'user_id' => $other->id]);
    $user = User::factory()->create(['email' => 'clare@example.com', 'role' => 'teacher']);

    app(AccountContacts::class)->ensureFor($user);

    expect($existing->fresh()->user_id)->toBe($other->id);
});

test('admin accounts get no contact', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email' => 'paul@example.com']);

    expect(app(AccountContacts::class)->ensureFor($admin))->toBeNull()
        ->and(ExamContact::count())->toBe(0);
});

test('running it twice makes one contact', function () {
    $user = User::factory()->create(['role' => 'teacher', 'email' => 'twice@example.com']);
    $service = app(AccountContacts::class);

    $service->ensureFor($user);
    $service->ensureFor($user);

    expect(ExamContact::count())->toBe(1);
});

test('round trip: a pupil linked to the new contact shows on that teacher\'s dashboard', function () {
    $this->skipUnlessFortifyHas(Features::registration());
    $user = registerAs('Vicki Hambleton', 'vicki@example.com', 'teacher');
    $user->forceFill(['email_verified_at' => now()])->save();
    $contact = ExamContact::findByEmail('vicki@example.com');

    $order = Order::create([
        'trinity_order_number' => '1-RT-1',
        'delivery_method' => 'Default',
        'subject_area' => 'Rock and Pop',
        'candidates' => 1,
        'order_status' => 'Delivered',
        'requested_start_date' => '2026-12-05',
    ]);
    ExamEntry::create([
        'order_id' => $order->id,
        'candidate_number' => '1-1',
        'candidate_name' => 'Theadora Rose Rowlands',
        'grade' => '2',
        'score' => 80,
        'result' => 'Merit',
        'exam_date' => '2026-12-05',
        'teacher_contact_id' => $contact->id,
        'teacher_name' => $contact->name,
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('examEntries.0.candidate_name', 'Theadora Rose Rowlands'));
});
