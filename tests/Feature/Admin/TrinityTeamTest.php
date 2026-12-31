<?php

// tests/Feature/Admin/TrinityTeamTest.php

use App\Models\ExamContact;
use App\Models\Subscriber;
use App\Models\TrinityStaff;
use App\Models\User;
use Symfony\Component\Process\Process;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

function trinityPerson(array $details = []): array
{
    return [...[
        'name' => 'Test Person',
        'job_title' => 'Coordinator',
        'ask_about' => 'Session dates',
        'email' => 'test.person@example.com',
        'phone' => '020 7000 0000',
        'status' => 'current',
        'last_heard_on' => '2026-12-09',
        'notes' => 'Works Tuesdays.',
    ], ...$details];
}

function trinityTeamAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

test('only an admin can see or change the Trinity team', function () {
    $id = TrinityStaff::create(trinityPerson())->id;
    $everyWay = [['get', ''], ['post', ''], ['put', "/{$id}"], ['delete', "/{$id}"]];

    foreach ($everyWay as [$verb, $path]) {
        $this->{$verb}("/admin/trinity-team{$path}")->assertRedirect('/login');
    }

    $this->actingAs(User::factory()->create(['role' => 'teacher']));

    foreach ($everyWay as [$verb, $path]) {
        $this->{$verb}("/admin/trinity-team{$path}")->assertForbidden();
    }

    expect(TrinityStaff::find($id))->not->toBeNull();
});

test('the page starts filled in, with every status it uses on offer', function () {
    $this->actingAs(trinityTeamAdmin())->get('/admin/trinity-team')->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/TrinityTeam/Index')
        ->where('statuses.0', ['value' => 'current', 'label' => 'Current'])
        ->where('people', function ($people) {
            $byName = collect($people)->keyBy('name');

            return $byName['Natalia Marengo']['status'] === 'current'
                && $byName['Natalia Marengo']['last_heard'] === '28 Dec 2026'
                && $byName['Ron Griffith']['status'] === 'current'
                && $byName['Liam Winkworth']['status'] === 'check'
                && $byName['JJ Wheeler']['status'] === 'left'
                && $byName->pluck('status')->unique()->diff(array_keys(TrinityStaff::STATUSES))->isEmpty();
        }));
});

test('someone can be added, changed and removed', function () {
    $this->actingAs(trinityTeamAdmin());

    $this->post('/admin/trinity-team', trinityPerson())->assertSessionHasNoErrors();
    $person = TrinityStaff::where('name', 'Test Person')->sole();
    expect($person->only(['job_title', 'ask_about', 'email', 'phone', 'status', 'notes']))
        ->toBe(collect(trinityPerson())->only(['job_title', 'ask_about', 'email', 'phone', 'status', 'notes'])->all())
        ->and($person->last_heard_on->toDateString())->toBe('2026-12-09');

    $this->put("/admin/trinity-team/{$person->id}", trinityPerson(['status' => 'left', 'phone' => '', 'last_heard_on' => '']))->assertSessionHasNoErrors();
    expect($person->refresh()->status)->toBe('left')
        ->and($person->phone)->toBeNull()
        ->and($person->last_heard_on)->toBeNull();

    $this->delete("/admin/trinity-team/{$person->id}");
    expect(TrinityStaff::find($person->id))->toBeNull();
});

test('who reports to whom starts filled in, and shared inboxes are kept apart', function () {
    $team = TrinityStaff::all()->keyBy('name');

    expect($team['Natalia Marengo']->reports_to_id)->toBe($team['Ron Griffith']->id)
        ->and($team['Ron Griffith']->reports_to_id)->toBe($team['Archie Ilias']->id)
        ->and($team['Archie Ilias']->reports_to_id)->toBeNull()
        ->and($team['Finance']->status)->toBe('inbox');
});

// The tree itself is drawn in the browser; tests/js/trinityTree.test.ts runs that code for real.
test('the tree puts everyone in the right place', function () {
    $process = new Process(['node', '--import', './tests/js/register-alias.mjs', '--test', 'tests/js/trinityTree.test.ts'], base_path());
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getOutput().$process->getErrorOutput());
});

test('nobody can report to themselves or to someone under them', function () {
    $this->actingAs(trinityTeamAdmin());
    $boss = TrinityStaff::create(trinityPerson(['name' => 'Boss']));
    $middle = TrinityStaff::create(trinityPerson(['name' => 'Middle', 'reports_to_id' => $boss->id]));
    $junior = TrinityStaff::create(trinityPerson(['name' => 'Junior', 'reports_to_id' => $middle->id]));

    foreach ([$boss->id, $middle->id, $junior->id, 999999] as $wrong) {
        $this->put("/admin/trinity-team/{$boss->id}", trinityPerson(['reports_to_id' => $wrong]))->assertSessionHasErrors('reports_to_id');
    }

    $this->put("/admin/trinity-team/{$junior->id}", trinityPerson(['reports_to_id' => $boss->id]))->assertSessionHasNoErrors();
    expect($junior->refresh()->reports_to_id)->toBe($boss->id);
});

test('removing someone leaves the people under them on the list', function () {
    $boss = TrinityStaff::create(trinityPerson(['name' => 'Boss']));
    $junior = TrinityStaff::create(trinityPerson(['name' => 'Junior', 'reports_to_id' => $boss->id]));

    $this->actingAs(trinityTeamAdmin())->delete("/admin/trinity-team/{$boss->id}");

    expect($junior->refresh()->reports_to_id)->toBeNull();
});

test('a name and a real status are needed, and an email must look like one', function () {
    $this->actingAs(trinityTeamAdmin())
        ->post('/admin/trinity-team', trinityPerson(['name' => '', 'status' => 'retired', 'email' => 'nope']))
        ->assertSessionHasErrors(['name', 'status', 'email']);
});

test('adding someone never makes a contact, subscriber or login', function () {
    $this->actingAs(trinityTeamAdmin());
    $before = [ExamContact::count(), Subscriber::count(), User::count()];

    $this->post('/admin/trinity-team', trinityPerson());

    expect([ExamContact::count(), Subscriber::count(), User::count()])->toBe($before);
});
