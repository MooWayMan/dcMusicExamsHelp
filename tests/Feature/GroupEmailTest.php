<?php

// tests/Feature/GroupEmailTest.php

use App\Mail\GroupEmailMessage;
use App\Models\CommissionMember;
use App\Models\ContactEmail;
use App\Models\EmailImage;
use App\Models\EmailList;
use App\Models\ExamContact;
use App\Models\ExamEntry;
use App\Models\GroupEmail;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\GroupEmails\Audience;
use App\Services\GroupEmails\EmailPreferences;
use App\Services\GroupEmails\EmailRenderer;
use App\Services\GroupEmails\GroupEmailSender;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

function emailAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function emailBlock(string $type, array $details = []): array
{
    return [...['id' => 'b'.uniqid(), 'type' => $type, 'tone' => 'white', 'align' => 'left', 'size' => 'medium', 'text' => '', 'url' => '', 'image' => '', 'alt' => '', 'items' => []], ...$details];
}

function emailContent(array $details = []): array
{
    return [...[
        'subject' => 'Hello {first_name}',
        'preview_text' => 'A line',
        'stream' => 'news',
        'audience' => Audience::EVERYONE,
        'design' => App\Services\GroupEmails\EmailContent::DESIGN,
        'blocks' => [emailBlock('text', ['text' => 'Hi {first_name}, **exams** are open.'])],
    ], ...$details];
}

function newsPerson(array $details = []): Subscriber
{
    return Subscriber::factory()->create(['marketing_consent_at' => now(), ...$details]);
}

function sendAll(GroupEmail $email): void
{
    $sender = app(GroupEmailSender::class);
    $sender->start($email);

    for ($i = 0; $i < 20 && $email->refresh()->status === GroupEmail::SENDING; $i++) {
        $sender->sendBatch($email);
    }
}

// ── Who can be emailed ──────────────────────────────────────────

test('news only reaches people who said yes, and updates only people on that list', function () {
    $both = newsPerson(['service_updates_at' => now()]);
    $news = newsPerson();
    $updates = Subscriber::factory()->create(['service_updates_at' => now()]);
    Subscriber::factory()->create();
    newsPerson(['service_updates_at' => now(), 'unsubscribed_at' => now()]);
    newsPerson(['service_updates_at' => now(), 'bounced_at' => now()]);
    $stoppedUpdates = newsPerson(['service_updates_at' => now(), 'service_opted_out_at' => now()]);

    $ids = fn (string $stream) => app(Audience::class)->onStream($stream)->orderBy('id')->pluck('id')->all();

    expect($ids('news'))->toBe([$both->id, $news->id, $stoppedUpdates->id])
        ->and($ids('updates'))->toBe([$both->id, $updates->id]);
});

test('groups and own lists narrow a list down, and never let anyone else in', function () {
    $booked = newsPerson(['email' => 'Second@Example.com', 'role' => 'teacher']);
    $member = newsPerson(['email' => 'member@example.com', 'role' => 'teacher']);
    $parent = newsPerson(['email' => 'parent@example.com', 'role' => 'parent']);
    $noConsent = Subscriber::factory()->create();

    $contact = ExamContact::create(['name' => 'Booker', 'email' => 'first@example.com']);
    ContactEmail::create(['exam_contact_id' => $contact->id, 'email' => 'second@example.com']);
    ExamEntry::create(['order_id' => App\Models\Order::factory()->create()->id, 'candidate_name' => 'A Pupil', 'submitter_contact_id' => $contact->id]);
    CommissionMember::create(['name' => 'M', 'email' => 'member@example.com', 'joining_as' => 'teacher', 'school_name' => '', 'pupils_per_year' => '1-4', 'rules_version' => 1, 'rules_agreed' => [], 'agreed_at' => now()]);
    User::factory()->create(['email' => 'parent@example.com', 'role' => 'parent']);

    $list = EmailList::create(['name' => 'Mine']);
    $list->subscribers()->attach([$parent->id, $noConsent->id]);

    $who = fn (array $a) => app(Audience::class)->people('news', $a)->pluck('id')->all();

    expect($who(['group' => 'booked']))->toBe([$booked->id])
        ->and($who(['group' => 'not_booked']))->toBe([$member->id, $parent->id])
        ->and($who(['group' => 'commission']))->toBe([$member->id])
        ->and($who(['group' => 'not_commission']))->toBe([$booked->id, $parent->id])
        ->and($who(['group' => 'account']))->toBe([$parent->id])
        ->and($who(['group' => 'no_account']))->toBe([$booked->id, $member->id])
        ->and($who(['role' => 'teacher']))->toBe([$booked->id, $member->id])
        ->and($who(['list_id' => $list->id]))->toBe([$parent->id])
        ->and($who(['except_list_id' => $list->id]))->toBe([$booked->id, $member->id]);
});

test('exam updates can leave out anyone who also gets news, and news ignores the choice', function () {
    $both = newsPerson(['service_updates_at' => now()]);
    $updatesOnly = Subscriber::factory()->create(['service_updates_at' => now()]);
    $who = fn (string $stream, bool $skip) => app(Audience::class)->people($stream, ['skip_news' => $skip])->pluck('id')->all();

    expect($who('updates', false))->toBe([$both->id, $updatesOnly->id])
        ->and($who('updates', true))->toBe([$updatesOnly->id])
        ->and($who('news', true))->toBe([$both->id]);
});

// The starting designs are written in the browser's code, so they are made
// there for real and then put through the server's own checks.
test('every starting design is accepted and can be drawn', function () {
    $process = new Symfony\Component\Process\Process(['node', '--import', './tests/js/register-alias.mjs', 'tests/js/emailStarters.mjs'], base_path());
    $process->mustRun();
    $starters = json_decode($process->getOutput(), true);
    $this->actingAs(emailAdmin());

    expect($starters)->toHaveKeys(['usual', 'dates', 'blank']);

    foreach ($starters as $name => $content) {
        $this->post('/admin/emails', $content)->assertSessionHasNoErrors();
        $email = GroupEmail::latest('id')->first();
        $this->get("/admin/emails/{$email->id}/edit")->assertOk();
        expect(app(EmailRenderer::class)->html($email, null))->toContain('Unsubscribe', $name === 'blank' ? '' : 'musicexams@musicexams.help');
    }

    // Every design has its message and button before its first picture.
    foreach (['usual' => 'Find out more', 'dates' => 'See dates and fees'] as $name => $button) {
        $html[$name] = app(EmailRenderer::class)->html(new GroupEmail($starters[$name]), null);
        expect(strpos($html[$name], $button))->toBeInt()->toBeLessThan(strpos($html[$name], 'musicStudioTeachCerts.png'));
    }

    expect($html['usual'])->toContain('Earn '.config('commission.digital_percent').'% commission');
});

test('nothing promotional is offered in an exam updates email', function () {
    $process = new Symfony\Component\Process\Process(['node', '--import', './tests/js/register-alias.mjs', 'tests/js/emailStarters.mjs', 'updates'], base_path());
    $process->mustRun();

    expect($process->getOutput())->not->toMatch('/commission|gift token|prize/i')->toContain('Trinity exam dates');
});

test('opening an account puts someone on exam updates, but not back on after they stopped them', function () {
    $sub = Subscriber::factory()->create(['email' => 'back@example.com', 'service_opted_out_at' => now()]);

    $this->post('/register', ['name' => 'Back Again', 'email' => 'back@example.com', 'role' => 'teacher', 'password' => 'Str0ng-Passw0rd!x', 'password_confirmation' => 'Str0ng-Passw0rd!x', 'marketing_consent' => false])->assertSessionHasNoErrors();
    auth()->logout();
    $this->post('/register', ['name' => 'New One', 'email' => 'new@example.com', 'role' => 'teacher', 'password' => 'Str0ng-Passw0rd!x', 'password_confirmation' => 'Str0ng-Passw0rd!x', 'marketing_consent' => false])->assertSessionHasNoErrors();

    $audience = app(Audience::class);
    expect($sub->refresh()->service_updates_at)->not->toBeNull()
        ->and($audience->mayReceive($sub, 'updates'))->toBeFalse()
        ->and($audience->mayReceive(Subscriber::where('email', 'new@example.com')->sole(), 'updates'))->toBeTrue()
        ->and($audience->mayReceive(Subscriber::where('email', 'new@example.com')->sole(), 'news'))->toBeFalse();
});

// ── Writing one ─────────────────────────────────────────────────

test('only an admin can get at emails and lists', function () {
    $email = GroupEmail::create(emailContent());
    $this->actingAs(User::factory()->create(['role' => 'teacher']));

    $this->get('/admin/emails')->assertForbidden();
    $this->get('/admin/email-lists')->assertForbidden();
    $this->post("/admin/emails/{$email->id}/start")->assertForbidden();
    $this->postJson("/admin/emails/{$email->id}/batch")->assertForbidden();
});

test('what is saved is exactly what comes back', function () {
    $this->actingAs(emailAdmin());
    $list = EmailList::create(['name' => 'L']);

    $this->post('/admin/emails', emailContent())->assertRedirect();
    $email = GroupEmail::sole();

    $changed = emailContent([
        'subject' => 'New subject',
        'preview_text' => 'Beside it',
        'stream' => 'updates',
        'audience' => ['group' => 'booked', 'role' => 'teacher', 'list_id' => $list->id, 'except_list_id' => null, 'skip_news' => true],
        'design' => ['header' => 'name', 'header_tone' => 'dark', 'button_colour' => 'success', 'button_shape' => 'pill', 'font' => 'serif'],
        'blocks' => [
            emailBlock('heading', ['text' => 'Big', 'size' => 'large', 'tone' => 'blue', 'align' => 'center']),
            emailBlock('columns', ['items' => [['title' => 'One', 'text' => 'x', 'label' => 'Go', 'url' => 'https://a.test', 'image' => 'https://a.test/c.png', 'alt' => 'A cert'], ['title' => 'Two', 'text' => 'y', 'label' => 'Go', 'url' => 'https://b.test']]]),
            emailBlock('image', ['image' => 'https://a.test/i.png', 'alt' => 'A piano', 'url' => 'https://a.test']),
        ],
    ]);

    // Blank boxes are turned into null on the way in, as they are from the browser.
    $this->putJson("/admin/emails/{$email->id}", $changed)->assertOk()->assertJsonStructure(['html', 'count', 'problems']);

    $this->get("/admin/emails/{$email->id}/edit")->assertInertia(fn ($page) => $page
        ->component('admin/Emails/Edit')
        ->where('email', fn ($served) => collect($served)->except(['id', 'template_name', 'blocks'])->sortKeys()->toArray() == collect($changed)->except('blocks')->sortKeys()->toArray())
        ->where('email.blocks', fn ($blocks) => json_decode(json_encode($blocks), true) == $changed['blocks']));
});

test('a draft can be copied, kept as a template and deleted, and a used list is not', function () {
    $this->actingAs(emailAdmin());
    $list = EmailList::create(['name' => 'L']);
    $email = GroupEmail::create(emailContent(['audience' => [...Audience::EVERYONE, 'list_id' => $list->id]]));

    $this->delete("/admin/email-lists/{$list->id}")->assertSessionHasErrors('list');

    $this->post("/admin/emails/{$email->id}/template", ['name' => 'Monthly'])->assertSessionHasNoErrors();
    $this->post("/admin/emails/{$email->id}/template", ['name' => 'Monthly'])->assertSessionHasNoErrors();
    $template = GroupEmail::templates()->sole();

    $this->post('/admin/emails', ['copy_id' => $template->id])->assertRedirect();
    $copy = GroupEmail::latest('id')->first();
    expect($copy->isTemplate())->toBeFalse()->and($copy->blocks)->toEqual($email->blocks);

    $this->post("/admin/emails/{$template->id}/start")->assertSessionHasErrors('send');
    $this->delete("/admin/emails/{$email->id}")->assertRedirect('/admin/emails');
    expect(GroupEmail::find($email->id))->toBeNull();
});

test('typed HTML and unsafe links never reach the email', function () {
    $this->actingAs(emailAdmin());
    $email = GroupEmail::create(emailContent(['blocks' => [emailBlock('text', ['text' => '<script>alert(1)</script> [x](javascript:alert(1))']), emailBlock('heading', ['text' => '<img src=x>'])]]));

    $html = app(EmailRenderer::class)->html($email, null);
    expect($html)->not->toContain('<script>')->not->toMatch('/(href|src)="javascript:/i')->not->toContain('<img src=x>');

    $this->putJson("/admin/emails/{$email->id}", emailContent(['blocks' => [emailBlock('button', ['text' => 'x', 'url' => 'javascript:alert(1)'])]]))->assertJsonValidationErrors('blocks.0.url');
});

test('someone’s name can’t put anything into the email either', function () {
    $email = GroupEmail::create(emailContent());
    $person = newsPerson(['name' => '<b>Eve</b> Smith']);

    expect(app(EmailRenderer::class)->html($email, $person))->toContain('&lt;b&gt;Eve&lt;/b&gt;')->not->toContain('<b>Eve</b>');
});

test('with pictures blocked, the name in place of the logo can be read on any top background', function (string $tone, string $colour) {
    $design = [...App\Services\GroupEmails\EmailContent::DESIGN, 'header' => 'logo', 'header_tone' => $tone];
    $html = app(EmailRenderer::class)->html(new GroupEmail(emailContent(['design' => $design])), null);

    expect($html)->toMatch('/<img [^>]*alt="musicExams\.help"[^>]*font-size:28px[^>]*[; ]color:'.config("group_emails.colours.{$colour}").'/');
})->with([['white', 'text'], ['dark', 'text-inverse']]);

test('a picture is shrunk, kept, and served without a login or cookie', function () {
    $url = $this->actingAs(emailAdmin())
        ->postJson('/admin/emails/image', ['image' => UploadedFile::fake()->image('big.jpg', 3000, 1500)])
        ->assertOk()->json('url');
    auth()->logout();

    $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    expect(getimagesizefromstring($response->getContent())[0])->toBe(1100)
        ->and($response->headers->getCookies())->toBe([])
        ->and($response->headers->get('Cache-Control'))->toContain('immutable')
        ->and(EmailImage::count())->toBe(1);
});

// ── Sending ─────────────────────────────────────────────────────

test('everyone gets one copy with their own name and their own unsubscribe link', function () {
    Mail::fake();
    $ann = newsPerson(['name' => 'Ann Lee', 'email' => 'ann@example.com']);
    $bob = newsPerson(['name' => '', 'email' => 'bob@example.com']);
    newsPerson(['email' => 'ANN@example.com']);
    $email = GroupEmail::create(emailContent());

    sendAll($email);

    Mail::assertSentCount(2);
    Mail::assertSent(GroupEmailMessage::class, function (GroupEmailMessage $mail) use ($ann) {
        if (! $mail->hasTo('ann@example.com')) {
            return false;
        }

        $mail->assertHasSubject('Hello Ann');
        $mail->assertFrom('musicexams@musicexams.help');
        $mail->assertSeeInHtml('Hi Ann, <strong>exams</strong> are open.', false);
        $mail->assertSeeInHtml(e(app(EmailPreferences::class)->pageUrl($ann, 'news')), false);
        $mail->assertSeeInText('Hi Ann, **exams** are open.');
        $mail->assertSeeInText(app(EmailPreferences::class)->pageUrl($ann, 'news'));
        expect($mail->headers()->text['List-Unsubscribe'])->toBe('<'.app(EmailPreferences::class)->oneClickUrl($ann, 'news').'>')
            ->and($mail->headers()->text['List-Unsubscribe-Post'])->toBe('List-Unsubscribe=One-Click');

        return true;
    });
    Mail::assertSent(GroupEmailMessage::class, fn ($mail) => $mail->hasTo('bob@example.com') && str_contains($mail->render(), 'Hi there,'));

    expect($email->refresh()->status)->toBe(GroupEmail::SENT)
        ->and($email->recipients()->where('status', 'sent')->whereNotNull('sent_at')->count())->toBe(2);
});

test('sending again, or from two pages at once, never sends a second copy', function () {
    Mail::fake();
    newsPerson();
    $email = GroupEmail::create(emailContent());
    sendAll($email);

    app(GroupEmailSender::class)->sendBatch($email);
    expect(fn () => app(GroupEmailSender::class)->start($email))->toThrow(Illuminate\Validation\ValidationException::class);
    Mail::assertSentCount(1);

    $this->actingAs(emailAdmin())->putJson("/admin/emails/{$email->id}", emailContent())->assertStatus(409);
    $this->delete("/admin/emails/{$email->id}")->assertStatus(409);
});

test('someone who unsubscribes while it is going out is left out', function () {
    Mail::fake();
    config(['group_emails.batch_size' => 1]);
    newsPerson();
    $later = newsPerson();
    $email = GroupEmail::create(emailContent());

    $sender = app(GroupEmailSender::class);
    $sender->start($email);
    $sender->sendBatch($email);
    app(EmailPreferences::class)->stop($later, 'news');
    $sender->sendBatch($email);

    Mail::assertSentCount(1);
    expect($email->recipients()->where('subscriber_id', $later->id)->sole()->status)->toBe('skipped')
        ->and($email->refresh()->status)->toBe(GroupEmail::SENT);
});

test('it stops at the daily limit with the rest still waiting', function () {
    Mail::fake();
    config(['group_emails.daily_limit' => 2]);
    collect(range(1, 3))->each(fn () => newsPerson());
    $email = GroupEmail::create(emailContent());
    $sender = app(GroupEmailSender::class);
    $sender->start($email);

    expect($sender->sendBatch($email))->toContain('limit')
        ->and($email->recipients()->where('status', 'waiting')->count())->toBe(1);

    $this->travel(25)->hours();
    expect($sender->sendBatch($email))->toBeNull()->and($email->refresh()->status)->toBe(GroupEmail::SENT);
});

test('a refused address is noted, a refused account stops everything, and a lost connection is never retried', function () {
    [$bad, $good, $limit, $lost] = collect(['bad', 'good', 'limit', 'lost'])->map(fn ($n) => newsPerson(['email' => "{$n}@example.com"]))->all();
    $email = GroupEmail::create(emailContent());
    $sender = app(GroupEmailSender::class);
    $sender->start($email);

    $tries = [];
    Mail::shouldReceive('to')->andReturnUsing(function ($to) use (&$tries) {
        $tries[] = $to;

        return new class($to, count(array_keys($tries, $to)))
        {
            public function __construct(private string $to, private int $try) {}

            public function send($mail): void
            {
                match (true) {
                    $this->to === 'bad@example.com' => throw new TransportException('550-5.1.1 no such user', 550),
                    $this->to === 'limit@example.com' && $this->try === 1 => throw new TransportException('550-5.4.5 Daily user sending limit exceeded', 550),
                    $this->to === 'lost@example.com' => throw new TransportException('Connection timed out'),
                    default => null,
                };
            }
        };
    });

    expect($sender->sendBatch($email))->toContain('Gmail refused')
        ->and($sender->sendBatch($email))->toContain('connection')
        ->and($sender->sendBatch($email))->toBeNull();

    $status = $email->recipients()->pluck('status', 'email');
    expect($status->all())->toEqual(['bad@example.com' => 'failed', 'good@example.com' => 'sent', 'limit@example.com' => 'sent', 'lost@example.com' => 'unsure'])
        ->and(array_count_values($tries)['lost@example.com'])->toBe(1)
        ->and($email->refresh()->status)->toBe(GroupEmail::SENT);
});

test('stopping leaves out everyone still waiting', function () {
    Mail::fake();
    config(['group_emails.batch_size' => 1]);
    newsPerson();
    newsPerson();
    $email = GroupEmail::create(emailContent());
    $sender = app(GroupEmailSender::class);
    $sender->start($email);
    $sender->sendBatch($email);

    $this->actingAs(emailAdmin())->post("/admin/emails/{$email->id}/stop")->assertRedirect();
    $sender->sendBatch($email->refresh());

    Mail::assertSentCount(1);
    expect($email->refresh()->status)->toBe(GroupEmail::STOPPED)
        ->and($email->recipients()->where('status', 'skipped')->count())->toBe(1);
});

test('a copy of the site with real email set up refuses to email anyone', function () {
    Mail::fake();
    newsPerson();
    $email = GroupEmail::create(emailContent());
    config(['mail.default' => 'smtp']);

    $this->actingAs(emailAdmin())->post("/admin/emails/{$email->id}/start")->assertSessionHasErrors('send');
    $this->postJson("/admin/emails/{$email->id}/test", ['to' => 'a@example.com'])->assertUnprocessable();
    Mail::assertNothingSent();
});

test('an unfinished email can’t be sent, and a test goes to one address only', function () {
    Mail::fake();
    newsPerson();
    $this->actingAs(emailAdmin());

    $empty = GroupEmail::create(emailContent(['subject' => '', 'blocks' => [emailBlock('button', ['text' => 'Go'])]]));
    $this->post("/admin/emails/{$empty->id}/start")->assertSessionHasErrors('send');

    $email = GroupEmail::create(emailContent());
    $this->postJson("/admin/emails/{$email->id}/test", ['to' => 'me@example.com'])->assertOk();
    Mail::assertSentCount(1);
    Mail::assertSent(GroupEmailMessage::class, fn ($mail) => $mail->hasTo('me@example.com') && $mail->envelope()->subject === '[Test] Hello there');
    expect($email->refresh()->status)->toBe(GroupEmail::DRAFT);
});

test('every admin page opens', function () {
    Mail::fake();
    newsPerson();
    $this->actingAs(emailAdmin());
    $email = GroupEmail::create(emailContent());

    $this->get('/admin/emails')->assertOk()->assertInertia(fn ($p) => $p->component('admin/Emails/Index')->has('emails', 1)->where('sendsRealEmail', false));
    $this->get("/admin/emails/{$email->id}")->assertRedirect("/admin/emails/{$email->id}/edit");
    $this->get('/admin/email-lists')->assertOk()->assertInertia(fn ($p) => $p->component('admin/EmailLists/Index')->where('streams.0.count', 1));
    sendAll($email);
    $this->get("/admin/emails/{$email->id}/edit")->assertRedirect("/admin/emails/{$email->id}");
    $this->get("/admin/emails/{$email->id}")->assertOk()->assertInertia(fn ($p) => $p->component('admin/Emails/Show')->where('progress.sent', 1)->has('recipients', 1));
});

// ── Unsubscribing ───────────────────────────────────────────────

test('opening the unsubscribe link changes nothing, pressing the button does', function () {
    $sub = newsPerson(['email' => 'jane@example.com', 'service_updates_at' => now()]);
    $url = app(EmailPreferences::class)->pageUrl($sub, 'news');

    $this->get($url)->assertOk()->assertInertia(fn ($p) => $p->component('EmailPreferences')->where('email', 'j•••@example.com')->where('getting.news', true));
    expect($sub->refresh()->marketing_consent_at)->not->toBeNull();

    $this->post($url, ['action' => 'stop', 'which' => 'news'])->assertRedirect($url);
    $audience = app(Audience::class);
    expect($audience->mayReceive($sub, 'news'))->toBeFalse()->and($audience->mayReceive($sub, 'updates'))->toBeTrue();

    $this->post($url, ['action' => 'stop_everything', 'which' => 'news']);
    expect($audience->mayReceive($sub, 'updates'))->toBeFalse()->and($sub->refresh()->unsubscribed_at)->not->toBeNull();

    $this->post($url, ['action' => 'start', 'which' => 'updates']);
    expect($audience->mayReceive($sub, 'updates'))->toBeTrue()->and($audience->mayReceive($sub, 'news'))->toBeFalse();
});

test('a link that has been altered is refused', function () {
    $mine = newsPerson();
    $theirs = newsPerson();
    $url = str_replace("/emails/{$mine->id}/", "/emails/{$theirs->id}/", app(EmailPreferences::class)->pageUrl($mine, 'news'));

    $this->get($url)->assertForbidden();
    $this->post($url, ['action' => 'stop', 'which' => 'news'])->assertForbidden();
    $this->post("/emails/{$theirs->id}/news/unsubscribe")->assertForbidden();
});

test('a mail app’s own unsubscribe button works without a session', function () {
    $sub = newsPerson(['service_updates_at' => now()]);
    $url = app(EmailPreferences::class)->oneClickUrl($sub, 'news');

    $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk();
    expect(app(Audience::class)->mayReceive($sub, 'news'))->toBeFalse()
        ->and(app(Audience::class)->mayReceive($sub, 'updates'))->toBeTrue()
        ->and(app(Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)->getExcludedPaths())->toContain('emails/*/unsubscribe');
});

test('ticking the box in the profile brings news back after unsubscribing from everything', function () {
    $user = User::factory()->create();
    $sub = newsPerson(['email' => $user->email, 'service_updates_at' => now()]);
    app(EmailPreferences::class)->stopEverything($sub);

    $this->actingAs($user)->patch('/settings/email-preferences', ['marketing_consent' => true]);

    expect(app(Audience::class)->mayReceive($sub, 'news'))->toBeTrue()
        ->and(app(Audience::class)->mayReceive($sub, 'updates'))->toBeFalse();
});

// ── Saying yes to news ──────────────────────────────────────────

test('a yes told to Paul is kept with how and when, and the list shows it', function () {
    $this->actingAs(emailAdmin());
    $emily = Subscriber::factory()->create(['name' => 'Emily', 'marketing_consent_at' => null, 'service_updates_at' => now()]);

    $this->get('/admin/email-lists')->assertInertia(fn ($p) => $p->where('people.0.can_say_yes', true)->where('people.0.news_how', null)->has('ways', 3));
    $this->post("/admin/email-lists/said-yes/{$emily->id}")->assertSessionHasErrors('how');
    $this->post("/admin/email-lists/said-yes/{$emily->id}", ['how' => 'because'])->assertSessionHasErrors('how');
    expect(app(Audience::class)->mayReceive($emily, 'news'))->toBeFalse();

    $this->post("/admin/email-lists/said-yes/{$emily->id}", ['how' => 'phone'])->assertSessionHasNoErrors();
    expect(app(Audience::class)->mayReceive($emily, 'news'))->toBeTrue();
    $this->get('/admin/email-lists')->assertInertia(fn ($p) => $p
        ->where('people.0.can_say_yes', false)
        ->where('people.0.news', true)
        ->where('people.0.news_how', 'By phone, '.now()->format('j M Y')));
});

test('a yes pressed by mistake can be undone, back to no answer', function () {
    $this->actingAs(emailAdmin());
    $adrian = Subscriber::factory()->create(['marketing_consent_at' => null, 'service_updates_at' => now()]);
    $this->post("/admin/email-lists/said-yes/{$adrian->id}", ['how' => 'in_person']);

    $this->delete("/admin/email-lists/said-yes/{$adrian->id}")->assertSessionHasNoErrors();

    expect(app(Audience::class)->mayReceive($adrian, 'news'))->toBeFalse()
        ->and(app(Audience::class)->mayReceive($adrian, 'updates'))->toBeTrue();
    $this->get('/admin/email-lists')->assertInertia(fn ($p) => $p
        ->where('people.0.news_how', null)
        ->where('people.0.news_stopped', null)
        ->where('people.0.can_say_yes', true));
});

test('someone the site has never met can be added when they say yes', function () {
    $this->actingAs(emailAdmin());
    $dave = ['name' => 'Dave', 'email' => ' Dave@Example.com', 'role' => 'teacher', 'how' => 'message'];

    $this->post('/admin/email-lists/add', ['how' => 'message'])->assertSessionHasErrors(['name', 'email', 'role']);
    $this->post('/admin/email-lists/add', [...$dave, 'how' => ''])->assertSessionHasErrors('how');
    expect(Subscriber::count())->toBe(0);

    $this->post('/admin/email-lists/add', $dave)->assertSessionHasNoErrors();
    $sub = Subscriber::sole();
    expect($sub->email)->toBe('dave@example.com')->and($sub->role)->toBe('teacher')->and($sub->marketing_consent_how)->toBe('message')
        ->and(app(Audience::class)->mayReceive($sub, 'news'))->toBeTrue();

    $this->post('/admin/email-lists/add', $dave)->assertSessionHasErrors('email');
    expect(Subscriber::count())->toBe(1);
});

test('adding someone by hand gets round neither a no nor a dead address', function () {
    $this->actingAs(emailAdmin());
    $add = fn (Subscriber $s) => $this->post('/admin/email-lists/add', ['name' => 'X', 'email' => strtoupper($s->email), 'role' => 'teacher', 'how' => 'phone']);
    $no = newsPerson();
    app(EmailPreferences::class)->stop($no, 'news');
    $dead = newsPerson(['bounced_at' => now()]);
    $unasked = Subscriber::factory()->create(['name' => 'Una', 'marketing_consent_at' => null]);

    $add($no)->assertSessionHasErrors('how');
    $add($dead)->assertSessionHasErrors('email');
    $add($unasked)->assertSessionHasNoErrors();

    expect(app(Audience::class)->onStream('news')->pluck('id')->all())->toBe([$unasked->id])
        ->and($unasked->refresh()->name)->toBe('Una')->and(Subscriber::count())->toBe(3);

    $this->actingAs(User::factory()->create(['role' => 'teacher']));
    $this->post('/admin/email-lists/add', ['name' => 'Y', 'email' => 'y@example.com', 'role' => 'teacher', 'how' => 'phone'])->assertForbidden();
});

test('someone who tells Paul no is taken off everything, and he cannot put them back', function () {
    $denise = newsPerson(['service_updates_at' => now()]);

    $this->actingAs(User::factory()->create(['role' => 'teacher']))->post("/admin/email-lists/said-no/{$denise->id}")->assertForbidden();
    expect(app(Audience::class)->mayReceive($denise, 'news'))->toBeTrue();

    $this->actingAs(emailAdmin())->post("/admin/email-lists/said-no/{$denise->id}")->assertSessionHasNoErrors();
    expect(app(Audience::class)->mayReceive($denise, 'news'))->toBeFalse()
        ->and(app(Audience::class)->mayReceive($denise, 'updates'))->toBeFalse();
    $this->get('/admin/email-lists')->assertInertia(fn ($p) => $p->where('people.0.can_say_yes', false)->where('people.0.news_stopped', now()->format('j M Y')));
    $this->post("/admin/email-lists/said-yes/{$denise->id}", ['how' => 'phone'])->assertSessionHasErrors('how');
});

test('a yes they gave themselves cannot be undone, and a teacher cannot undo one', function () {
    $own = newsPerson();
    $this->actingAs(emailAdmin())->delete("/admin/email-lists/said-yes/{$own->id}")->assertSessionHasErrors('how');

    $told = newsPerson(['marketing_consent_how' => 'phone']);
    $this->actingAs(User::factory()->create(['role' => 'teacher']))->delete("/admin/email-lists/said-yes/{$told->id}")->assertForbidden();

    expect(app(Audience::class)->mayReceive($own, 'news'))->toBeTrue()
        ->and(app(Audience::class)->mayReceive($told, 'news'))->toBeTrue();
});

test('Paul cannot say yes for someone who stopped the emails themselves', function (string $stop) {
    $this->actingAs(emailAdmin());
    $sub = newsPerson(['service_updates_at' => now()]);
    $choices = app(EmailPreferences::class);
    $stop === 'news' ? $choices->stop($sub, 'news') : $choices->stopEverything($sub);

    $this->get('/admin/email-lists')->assertInertia(fn ($p) => $p->where('people.0.can_say_yes', false)->where('people.0.news_stopped', now()->format('j M Y')));
    $this->post("/admin/email-lists/said-yes/{$sub->id}", ['how' => 'phone'])->assertSessionHasErrors('how');
    expect(app(Audience::class)->mayReceive($sub, 'news'))->toBeFalse();

    // They can still turn it back on themselves.
    $choices->start($sub->refresh(), 'news');
    expect(app(Audience::class)->mayReceive($sub, 'news'))->toBeTrue()->and($sub->refresh()->news_stopped_at)->toBeNull();
})->with(['news', 'everything']);

test('someone known from bookings can be put on the news list with one button', function () {
    $this->actingAs(emailAdmin());
    $chris = ExamContact::create(['name' => 'Chris', 'email' => 'Chris@Home.example']);
    $chris->addType('teacher');
    ExamContact::create(['name' => 'Pupil', 'email' => 'pupil@example.com'])->addType('candidate');
    ExamContact::create(['name' => 'No email'])->addType('teacher');

    $this->get('/admin/email-lists')->assertInertia(fn ($p) => $p->has('contacts', 1)->where('contacts.0.id', $chris->id));
    $this->post("/admin/email-lists/said-yes/contact/{$chris->id}")->assertSessionHasErrors('how');
    expect(Subscriber::count())->toBe(0);

    $this->post("/admin/email-lists/said-yes/contact/{$chris->id}", ['how' => 'in_person'])->assertSessionHasNoErrors();
    $sub = Subscriber::sole();
    expect($sub->email)->toBe('chris@home.example')
        ->and($sub->role)->toBe('teacher')
        ->and($sub->marketing_consent_how)->toBe('in_person')
        ->and(app(Audience::class)->mayReceive($sub, 'news'))->toBeTrue();

    // Listed now, so he isn't offered twice and can't be added twice.
    $this->get('/admin/email-lists')->assertInertia(fn ($p) => $p->has('contacts', 0)->has('people', 1));
    $this->post("/admin/email-lists/said-yes/contact/{$chris->id}", ['how' => 'phone'])->assertSessionHasErrors('how');
    expect(Subscriber::count())->toBe(1);
});

test('a booking contact who stopped the emails at another address is not offered', function () {
    $this->actingAs(emailAdmin());
    $ann = ExamContact::create(['name' => 'Ann', 'email' => 'ann@home.example']);
    $ann->addType('teacher');
    ContactEmail::create(['exam_contact_id' => $ann->id, 'email' => 'ann@work.example']);
    app(EmailPreferences::class)->stop(newsPerson(['email' => 'ann@work.example']), 'news');

    $this->get('/admin/email-lists')->assertInertia(fn ($p) => $p->has('contacts', 0));
    $this->post("/admin/email-lists/said-yes/contact/{$ann->id}", ['how' => 'phone'])->assertSessionHasErrors('how');
    expect(Subscriber::where('email', 'ann@home.example')->exists())->toBeFalse();
});

test('a teacher cannot record a yes', function () {
    $sub = Subscriber::factory()->create(['marketing_consent_at' => null]);

    $this->actingAs(User::factory()->create(['role' => 'teacher']))->post("/admin/email-lists/said-yes/{$sub->id}", ['how' => 'phone'])->assertForbidden();
    $this->post('/admin/email-lists/said-yes/contact/'.ExamContact::create(['name' => 'C', 'email' => 'c@example.com'])->id, ['how' => 'phone'])->assertForbidden();
    expect($sub->refresh()->marketing_consent_at)->toBeNull()->and(Subscriber::count())->toBe(1);
});

test('a yes or no to news is only ever written by the Subscriber model', function () {
    expect(guardOffenders('/->marketing_consent_at\s*(\?\?)?=(?![=>])/', ['app/Models/Subscriber.php']))->toBe([]);
});

test('both sign-up forms ask the same news question, with nothing chosen', function () {
    foreach (['resources/js/pages/auth/Register.vue' => "const news = ref('')", 'resources/js/components/commission/CommissionJoinForm.vue' => "marketing_consent: ''"] as $file => $unanswered) {
        expect(guardSources()[$file])->toContain('<NewsQuestion v-model=')->toContain($unanswered);
    }
});

// ── Lists and HubSpot ───────────────────────────────────────────

test('a list’s people are saved, and addresses that don’t work are blocked and allowed again', function () {
    $this->actingAs(emailAdmin());
    [$a, $b] = [newsPerson(['email' => 'A.B+c@example.com']), newsPerson()];

    $this->post('/admin/email-lists', ['name' => 'Choir'])->assertSessionHasNoErrors();
    $list = EmailList::sole();
    $this->put("/admin/email-lists/{$list->id}", ['name' => 'Choirs', 'members' => [$a->id]])->assertSessionHasNoErrors();
    $this->get('/admin/email-lists')->assertInertia(fn ($p) => $p->where('lists.0.name', 'Choirs')->where('lists.0.members', [$a->id]));

    $this->post('/admin/email-lists/block', ['emails' => "Address not found: <a.b+c@example.com>, nobody@example.com\n\"odd\"@x"])->assertSessionHasNoErrors();
    expect($a->refresh()->bounced_at)->not->toBeNull()->and($b->refresh()->bounced_at)->toBeNull();

    $this->post("/admin/email-lists/unblock/{$a->id}");
    expect($a->refresh()->bounced_at)->toBeNull();

    $this->delete("/admin/email-lists/{$list->id}")->assertSessionHasNoErrors();
    expect(Subscriber::count())->toBe(2);
});

function hubSpotFile(array $rows): UploadedFile
{
    $columns = ['Record ID', 'First Name', 'Last Name', 'Email', 'Create Date', 'Unsubscribed from all email', 'Opted out of email: Marketing Information', 'Opted out of email: Service/admin updates', 'Email hard bounce reason', 'Legal basis for processing contact\'s data'];
    $file = fopen('php://temp', 'r+');
    fputcsv($file, $columns, escape: '');
    foreach ($rows as $row) {
        fputcsv($file, array_values([...array_fill_keys($columns, ''), ...$row]), escape: '');
    }
    rewind($file);

    return UploadedFile::fake()->createWithContent('list.csv', "\xEF\xBB\xBF".stream_get_contents($file));
}

test('a HubSpot list comes over with every unsubscribe and dead address, once he has seen it', function () {
    $this->actingAs(emailAdmin());
    Subscriber::factory()->create(['email' => 'site@example.com']);
    newsPerson(['email' => 'already@example.com']);
    Subscriber::factory()->create(['email' => 'left@example.com', 'unsubscribed_at' => now()]);

    $rows = [
        ['Record ID' => '11', 'First Name' => 'New', 'Last Name' => 'Person', 'Email' => 'New@Example.com', 'Create Date' => '2026-05-09 12:00'],
        ['Email' => 'gone@example.com', 'Unsubscribed from all email' => 'true'],
        ['Email' => 'nonews@example.com', 'Opted out of email: Marketing Information' => 'Yes'],
        ['Email' => 'noservice@example.com', 'Opted out of email: Service/admin updates' => 'true'],
        ['Email' => 'dead@example.com', 'Email hard bounce reason' => 'Unknown user'],
        ['Email' => 'spam@example.com', 'Email hard bounce reason' => 'Spam'],
        ['Email' => 'site@example.com'],
        ['Email' => 'ALREADY@example.com'],
        ['Email' => 'left@example.com'],
        ['Email' => 'not an email'],
    ];
    $bring = fn (bool $save) => $this->postJson('/admin/email-lists/hubspot', ['file' => hubSpotFile($rows), 'stream' => 'news', 'role' => 'teacher', 'save' => $save])->assertOk()->json();

    $check = $bring(false);
    expect(Subscriber::count())->toBe(3)
        ->and($check)->toBe(['added' => 4, 'turned_on' => 0, 'already_on' => 1, 'unsubscribed' => 3, 'dead' => 1, 'invalid' => ['not an email'], 'left_alone' => ['site@example.com']]);

    expect($bring(true))->toBe($check);
    expect(app(Audience::class)->onStream('news')->orderBy('email')->pluck('email')->all())
        ->toBe(['already@example.com', 'new@example.com', 'noservice@example.com', 'spam@example.com']);

    $new = Subscriber::where('email', 'new@example.com')->sole();
    expect($new->name)->toBe('New Person')->and($new->role)->toBe('teacher')->and($new->hubspot_contact_id)->toBe('11')
        ->and($new->marketing_consent_at->toDateString())->toBe('2026-05-09');

    expect($bring(true)['added'])->toBe(0);
});

test('a yes HubSpot holds comes over for someone who missed the box here, but never past their own no', function () {
    $this->actingAs(emailAdmin());
    $basis = 'Legal basis for processing contact\'s data';
    $yes = ['Create Date' => '2026-05-09 12:06', $basis => 'Freely given consent from contact'];
    foreach (['missed', 'customer', 'no', 'optedout'] as $who) {
        Subscriber::factory()->create(['email' => "{$who}@example.com", 'marketing_consent_at' => null, 'news_stopped_at' => $who === 'no' ? now() : null]);
    }

    $result = $this->postJson('/admin/email-lists/hubspot', ['stream' => 'news', 'role' => 'teacher', 'save' => true, 'file' => hubSpotFile([
        ['Email' => 'missed@example.com', ...$yes],
        ['Email' => 'customer@example.com', $basis => 'Legitimate interest – existing customer'],
        ['Email' => 'no@example.com', ...$yes],
        ['Email' => 'optedout@example.com', ...$yes, 'Opted out of email: Marketing Information' => 'true'],
    ])])->assertOk()->json();

    expect($result)->toMatchArray(['turned_on' => 1, 'unsubscribed' => 2, 'left_alone' => ['customer@example.com']])
        ->and(app(Audience::class)->onStream('news')->pluck('email')->all())->toBe(['missed@example.com'])
        ->and(Subscriber::where('email', 'missed@example.com')->sole()->marketing_consent_at->toDateString())->toBe('2026-05-09');
});

test('a file that doesn’t say who unsubscribed is refused', function () {
    $this->actingAs(emailAdmin())
        ->postJson('/admin/email-lists/hubspot', ['file' => UploadedFile::fake()->createWithContent('l.csv', "Email,First Name\na@example.com,A\n"), 'stream' => 'news', 'role' => 'teacher', 'save' => true])
        ->assertJsonValidationErrors('file');
    expect(Subscriber::count())->toBe(0);
});
