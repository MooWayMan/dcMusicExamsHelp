<?php

// app/Mail/GroupEmailMessage.php

namespace App\Mail;

use App\Models\GroupEmail;
use App\Models\Subscriber;
use App\Services\GroupEmails\EmailPreferences;
use App\Services\GroupEmails\EmailRenderer;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\HtmlString;

/** One person's copy of a group email. With nobody passed it is a test. */
class GroupEmailMessage extends Mailable
{
    public function __construct(public GroupEmail $groupEmail, public ?Subscriber $recipient = null, public bool $test = false) {}

    public function envelope(): Envelope
    {
        $subject = app(EmailRenderer::class)->subject($this->groupEmail, $this->recipient);

        return new Envelope(
            from: new Address(config('group_emails.from.address'), config('group_emails.from.name')),
            subject: ($this->test ? '[Test] ' : '').$subject,
        );
    }

    /** Gives Gmail, Apple Mail and Outlook their own Unsubscribe button. */
    public function headers(): Headers
    {
        if ($this->recipient === null) {
            return new Headers;
        }

        return new Headers(text: [
            'List-Unsubscribe' => '<'.app(EmailPreferences::class)->oneClickUrl($this->recipient, $this->groupEmail->stream).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function build(): self
    {
        $renderer = app(EmailRenderer::class);

        $this->textView = new HtmlString($renderer->plainText($this->groupEmail, $this->recipient));

        return $this->html($renderer->html($this->groupEmail, $this->recipient));
    }
}
