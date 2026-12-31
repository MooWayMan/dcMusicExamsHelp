<?php

// app/Http/Controllers/Admin/GroupEmailController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailImage;
use App\Models\EmailList;
use App\Models\GroupEmail;
use App\Models\GroupEmailRecipient;
use App\Services\GroupEmails\Audience;
use App\Services\GroupEmails\EmailContent;
use App\Services\GroupEmails\EmailRenderer;
use App\Services\GroupEmails\GroupEmailSender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/** Write, design, test and send an email to many people. */
class GroupEmailController extends Controller
{
    public function __construct(
        private Audience $audience,
        private EmailRenderer $renderer,
        private GroupEmailSender $sender,
    ) {}

    public function index(): Response
    {
        return Inertia::render('admin/Emails/Index', [
            'emails' => GroupEmail::query()
                ->whereNull('template_name')
                ->withCount(['recipients', 'recipients as sent_count' => fn ($q) => $q->where('status', 'sent')])
                ->orderByDesc('updated_at')->orderByDesc('id')->get()
                ->map(fn (GroupEmail $email) => [
                    ...$email->only(['id', 'subject', 'status', 'recipients_count', 'sent_count']),
                    'stream' => Audience::STREAMS[$email->stream],
                    'changed' => $email->updated_at->format('j M Y'),
                    'changed_at' => $email->updated_at->toIso8601String(), // the date column sorts on this
                ]),
            'templates' => GroupEmail::templates()->orderBy('template_name')->get(['id', 'template_name']),
            'sentToday' => $this->sender->sentInLastDay(),
            'dailyLimit' => (int) config('group_emails.daily_limit'),
            'sendsRealEmail' => $this->sender->sendsRealEmail(),
        ]);
    }

    /** A new draft: from a starter the page holds, or a copy of any email or template. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['copy_id' => ['nullable', 'integer', 'exists:group_emails,id']]);

        $email = $request->filled('copy_id')
            ? GroupEmail::findOrFail($request->integer('copy_id'))->replicate(['template_name', 'status', 'started_at', 'finished_at'])
            : new GroupEmail($this->content($request->validate(EmailContent::rules(), EmailContent::messages())));

        $email->audience = $this->withoutDeletedLists($email->audience);
        $email->save();

        return redirect()->route('admin.emails.edit', $email);
    }

    public function edit(GroupEmail $email): Response|RedirectResponse
    {
        if (! $email->canBeEdited()) {
            return redirect()->route('admin.emails.show', $email);
        }

        return Inertia::render('admin/Emails/Edit', [
            'email' => [
                ...$email->only(['id', 'subject', 'preview_text', 'stream', 'design', 'blocks', 'template_name']),
                'audience' => [...Audience::EVERYONE, ...$email->audience], // older drafts lack newer choices
            ],
            'state' => $this->state($email),
            'choices' => [
                'streams' => $this->options(Audience::STREAMS),
                'groups' => $this->options(Audience::GROUPS),
                'roles' => $this->options(Audience::ROLES),
                'lists' => EmailList::orderBy('name')->get()->map(fn (EmailList $l) => ['value' => $l->id, 'label' => $l->name]),
            ],
            'testTo' => request()->user()->email,
            'sendsRealEmail' => $this->sender->sendsRealEmail(),
        ]);
    }

    /** Saves as he types, and answers with the email as it now looks. */
    public function update(Request $request, GroupEmail $email): JsonResponse
    {
        abort_unless($email->canBeEdited(), 409, 'This email has already been sent.');

        $email->update($this->content($request->validate(EmailContent::rules(), EmailContent::messages())));

        return response()->json($this->state($email));
    }

    public function destroy(GroupEmail $email): RedirectResponse
    {
        abort_unless($email->canBeEdited(), 409, 'A sent email is kept as the record of who had it.');

        $email->delete();

        return redirect()->route('admin.emails.index')->with('success', 'Deleted.');
    }

    public function saveTemplate(Request $request, GroupEmail $email): RedirectResponse
    {
        $name = $request->validate(['name' => ['required', 'string', 'max:100']])['name'];

        $template = GroupEmail::templates()->where('template_name', $name)->first() ?? new GroupEmail(['template_name' => $name]);
        $template->fill([...$email->only(['subject', 'preview_text', 'stream', 'audience', 'design', 'blocks']), 'template_name' => $name])->save();

        return back()->with('success', "Saved as the template “{$name}”.");
    }

    public function test(Request $request, GroupEmail $email): JsonResponse
    {
        $to = $request->validate(['to' => ['required', 'email', 'max:255']])['to'];

        $this->sender->test($email, $to);

        return response()->json(['message' => $this->sender->sendsRealEmail()
            ? "Test sent to {$to}."
            : 'This copy of the site doesn’t send real emails, so the test went to its log.']);
    }

    public function start(GroupEmail $email): RedirectResponse
    {
        $this->sender->start($email);

        return redirect()->route('admin.emails.show', $email);
    }

    public function show(GroupEmail $email): Response|RedirectResponse
    {
        if ($email->canBeEdited()) {
            return redirect()->route('admin.emails.edit', $email);
        }

        return Inertia::render('admin/Emails/Show', [
            'email' => [
                ...$email->only(['id', 'subject']),
                'stream' => Audience::STREAMS[$email->stream],
                'started' => $email->started_at?->format('j M Y, H:i'),
                'finished' => $email->finished_at?->format('j M Y, H:i'),
            ],
            'progress' => $this->progress($email),
            'html' => $this->renderer->html($email, null),
            'recipients' => $email->recipients()->orderBy('name')->orderBy('id')->get()->map(fn (GroupEmailRecipient $r) => [
                ...$r->only(['id', 'name', 'email', 'reason']),
                'status' => GroupEmailRecipient::STATUSES[$r->status],
                'sent_at' => $r->sent_at?->toIso8601String(), // the When column sorts on this
                'sent_label' => $r->sent_at?->format('j M Y, H:i'),
            ]),
            'sendsRealEmail' => $this->sender->sendsRealEmail(),
        ]);
    }

    public function sendBatch(GroupEmail $email): JsonResponse
    {
        $stopped = $this->sender->sendBatch($email);

        return response()->json([...$this->progress($email->refresh()), 'message' => $stopped]);
    }

    public function stop(GroupEmail $email): RedirectResponse
    {
        $this->sender->stop($email);

        return back();
    }

    /** Kept in the database, shrunk to fit an email. A PNG stays a PNG so it can be see-through. */
    public function image(Request $request): JsonResponse
    {
        $file = $request->validate(['image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:15360']])['image'];

        $isPng = $file->getMimeType() === 'image/png';
        $picture = (new ImageManager(new Driver))->decodePath($file->getRealPath())->scaleDown(width: 1100);
        $encoded = $isPng ? $picture->encodeUsingFileExtension('png') : $picture->encodeUsingFileExtension('jpg', quality: 82);

        $image = EmailImage::create([
            'name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => $isPng ? 'image/png' : 'image/jpeg',
            'data' => base64_encode((string) $encoded),
        ]);

        return response()->json(['url' => route('email-images.show', $image)]);
    }

    /** @return array{html: string, count: int, problems: list<string>} */
    private function state(GroupEmail $email): array
    {
        return [
            'html' => $this->renderer->html($email, null),
            'count' => $this->audience->people($email->stream, $email->audience)->count(),
            'problems' => EmailContent::problems($email->subject, $email->blocks),
        ];
    }

    /** @return array{status: string, total: int, sent: int, waiting: int, other: int} */
    private function progress(GroupEmail $email): array
    {
        $by = $email->recipients()->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $waiting = (int) ($by['waiting'] ?? 0) + (int) ($by['sending'] ?? 0);

        return [
            'status' => $email->status,
            'total' => (int) $by->sum(),
            'sent' => (int) ($by['sent'] ?? 0),
            'waiting' => $waiting,
            'other' => (int) $by->sum() - (int) ($by['sent'] ?? 0) - $waiting,
        ];
    }

    /** Blank boxes arrive as null; the columns hold text. */
    private function content(array $data): array
    {
        return [...$data, 'subject' => (string) ($data['subject'] ?? ''), 'preview_text' => (string) ($data['preview_text'] ?? '')];
    }

    private function withoutDeletedLists(array $audience): array
    {
        foreach (['list_id', 'except_list_id'] as $key) {
            if (($audience[$key] ?? null) && ! EmailList::whereKey($audience[$key])->exists()) {
                $audience[$key] = null;
            }
        }

        return $audience;
    }

    /** @return list<array{value: string, label: string}> */
    private function options(array $labels): array
    {
        return collect($labels)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values()->all();
    }
}
