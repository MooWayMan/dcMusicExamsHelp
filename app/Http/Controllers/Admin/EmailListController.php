<?php

// app/Http/Controllers/Admin/EmailListController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailList;
use App\Models\ExamContact;
use App\Models\GroupEmail;
use App\Models\Subscriber;
use App\Services\GroupEmails\Audience;
use App\Services\GroupEmails\EmailPreferences;
use App\Services\GroupEmails\HubSpotListImport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Who can be emailed, the lists Paul makes by hand, and the addresses that don't work. */
class EmailListController extends Controller
{
    public function index(Audience $audience, EmailPreferences $preferences): Response
    {
        $on = collect(Audience::STREAMS)->map(fn (string $label, string $stream) => $audience->onStream($stream)->pluck('id')->flip());

        return Inertia::render('admin/EmailLists/Index', [
            'people' => Subscriber::query()->orderBy('name')->orderBy('id')->get()->map(fn (Subscriber $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'email' => $s->email,
                'news' => $on[Audience::NEWS]->has($s->id),
                'news_how' => $s->marketing_consent_how ? EmailPreferences::TOLD_PAUL[$s->marketing_consent_how].', '.$s->marketing_consent_at?->format('j M Y') : null,
                'news_stopped' => ($s->news_stopped_at ?? $s->unsubscribed_at)?->format('j M Y'),
                'can_say_yes' => ! $s->marketing_consent_at && ! $s->bounced_at && $preferences->canBeToldYes($s),
                'updates' => $on[Audience::UPDATES]->has($s->id),
                'blocked' => $s->bounced_at?->format('j M Y'),
            ]),
            // Known from exam bookings, but never asked about news at that address.
            'contacts' => $preferences->contactsNotListed()->map(fn (ExamContact $c) => ['id' => $c->id, 'name' => $c->name, 'email' => $c->email]),
            'lists' => EmailList::with('subscribers:id')->orderBy('name')->get()->map(fn (EmailList $list) => [
                ...$list->only(['id', 'name']),
                'members' => $list->subscribers->pluck('id'),
            ]),
            'streams' => collect(Audience::STREAMS)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label, 'count' => $on[$value]->count()])->values(),
            'ways' => collect(EmailPreferences::TOLD_PAUL)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values(),
            'roles' => collect(Audience::ROLES)->except('anyone')->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $list = EmailList::create($this->named($request));

        return back()->with('success', "“{$list->name}” has been made.");
    }

    public function update(Request $request, EmailList $emailList): RedirectResponse
    {
        $data = $this->named($request, $emailList);
        $members = $request->validate(['members' => ['present', 'array'], 'members.*' => ['integer', 'exists:subscribers,id']])['members'];

        $emailList->update($data);
        $emailList->subscribers()->sync($members);

        return back()->with('success', "“{$emailList->name}” has been saved.");
    }

    /** Refused while a draft uses it: without its list, that draft would go to far more people. */
    public function destroy(EmailList $emailList): RedirectResponse
    {
        $used = GroupEmail::query()
            ->where('status', GroupEmail::DRAFT)
            ->get()
            ->contains(fn (GroupEmail $e) => in_array($emailList->id, [$e->audience['list_id'] ?? null, $e->audience['except_list_id'] ?? null], true));

        if ($used) {
            throw ValidationException::withMessages(['list' => 'An unsent email or a template uses this list. Change that first.']);
        }

        $emailList->delete();

        return back()->with('success', "“{$emailList->name}” has been deleted. The people on it are still here.");
    }

    /** Addresses that came back as undeliverable, pasted in any shape. */
    public function block(Request $request): RedirectResponse
    {
        $text = $request->validate(['emails' => ['required', 'string', 'max:20000']])['emails'];

        preg_match_all('/[^\s<>,;:"\'()\[\]]+@[^\s<>,;:"\'()\[\]]+\.[a-z]{2,}/i', $text, $found);
        $emails = array_unique(array_map('mb_strtolower', $found[0]));

        $blocked = Subscriber::query()->whereNull('bounced_at')->whereRaw('lower(email) = any(?)', ['{'.implode(',', array_map(fn ($e) => '"'.addcslashes($e, '"\\').'"', $emails)).'}'])
            ->update(['bounced_at' => now()]);

        return back()->with('success', $blocked === 0 ? 'None of those are on your lists, or they’re blocked already.' : "{$blocked} blocked. They won’t be emailed again.");
    }

    public function unblock(Subscriber $subscriber): RedirectResponse
    {
        $subscriber->update(['bounced_at' => null]);

        return back()->with('success', "{$subscriber->email} can be emailed again.");
    }

    /** Someone told Paul they'd like news, so it's written down with how and when. */
    public function saidYes(Request $request, Subscriber $subscriber, EmailPreferences $preferences): RedirectResponse
    {
        $preferences->toldPaul($subscriber, $this->how($request));

        return back()->with('success', ($subscriber->name ?: $subscriber->email).' will get News and offers.');
    }

    public function contactSaidYes(Request $request, ExamContact $contact, EmailPreferences $preferences): RedirectResponse
    {
        $subscriber = $preferences->contactToldPaul($contact, $this->how($request));

        return back()->with('success', ($subscriber->name ?: $subscriber->email).' will get News and offers.');
    }

    /** Someone the site has never met, such as a teacher who wrote in, told Paul yes. */
    public function add(Request $request, EmailPreferences $preferences): RedirectResponse
    {
        $how = $this->how($request);
        $person = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(array_keys(Audience::ROLES))],
        ]);

        $subscriber = $preferences->newPersonToldPaul($person['name'], $person['email'], $person['role'], $how);

        return back()->with('success', "{$subscriber->name} will get News and offers.");
    }

    /** Someone told Paul to take them off. That means every group email, not only news. */
    public function saidNo(Subscriber $subscriber, EmailPreferences $preferences): RedirectResponse
    {
        $preferences->stopEverything($subscriber);

        return back()->with('success', ($subscriber->name ?: $subscriber->email).' won’t be emailed again.');
    }

    /** "They said yes" was pressed by mistake. */
    public function undoSaidYes(Subscriber $subscriber, EmailPreferences $preferences): RedirectResponse
    {
        $preferences->undoToldPaul($subscriber);

        return back()->with('success', ($subscriber->name ?: $subscriber->email).' won’t get News and offers.');
    }

    private function how(Request $request): string
    {
        return $request->validate(['how' => ['required', Rule::in(array_keys(EmailPreferences::TOLD_PAUL))]])['how'];
    }

    public function hubspot(Request $request, HubSpotListImport $import): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'stream' => ['required', Rule::in(array_keys(Audience::STREAMS))],
            'role' => ['required', Rule::in(array_keys(Audience::ROLES))],
            'save' => ['required', 'boolean'],
        ]);

        return response()->json($import->run(
            (string) $data['file']->get(),
            $data['stream'],
            in_array($data['role'], ['anyone', 'unknown'], true) ? null : $data['role'],
            $request->boolean('save'),
        ));
    }

    private function named(Request $request, ?EmailList $list = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('email_lists', 'name')->ignore($list)]]);
    }
}
