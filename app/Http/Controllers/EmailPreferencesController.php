<?php

// app/Http/Controllers/EmailPreferencesController.php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Services\GroupEmails\Audience;
use App\Services\GroupEmails\EmailPreferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as PlainResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The page behind Unsubscribe in a group email. Opening it changes nothing:
 * mail scanners open every link, and would unsubscribe people who never asked.
 */
class EmailPreferencesController extends Controller
{
    public function __construct(private EmailPreferences $preferences) {}

    public function show(Subscriber $subscriber, string $stream): Response
    {
        return Inertia::render('EmailPreferences', [
            // Masked, because an email can be forwarded with its link still in it.
            'email' => $this->masked($subscriber->email),
            'stream' => $stream,
            'streams' => collect(Audience::STREAMS)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values(),
            'getting' => $this->preferences->current($subscriber),
            'done' => session('email_preferences_done'),
        ]);
    }

    public function update(Request $request, Subscriber $subscriber, string $stream): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['stop', 'stop_everything', 'start'])],
            'which' => ['required', Rule::in(array_keys(Audience::STREAMS))],
        ]);

        match ($data['action']) {
            'stop' => $this->preferences->stop($subscriber, $data['which']),
            'stop_everything' => $this->preferences->stopEverything($subscriber),
            'start' => $this->preferences->start($subscriber, $data['which']),
        };

        return redirect()->to($this->preferences->pageUrl($subscriber, $stream))->with('email_preferences_done', $data['action']);
    }

    public function oneClick(Subscriber $subscriber, string $stream): PlainResponse
    {
        $this->preferences->stop($subscriber, $stream);

        return response('You have been unsubscribed.', 200, ['Content-Type' => 'text/plain']);
    }

    private function masked(string $email): string
    {
        [$name, $domain] = explode('@', $email, 2) + [1 => ''];

        return mb_substr($name, 0, 1).'•••@'.$domain;
    }
}
