<?php

// app/Mail/CommissionWelcome.php

namespace App\Mail;

use App\Models\CommissionMember;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * Sent to a teacher or school on joining the commission scheme, with the
 * rules exactly as saved when they agreed to them.
 */
class CommissionWelcome extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CommissionMember $member) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('musicexams@musicexams.help', 'Paul Sheridan, musicExams.help'),
            subject: 'You’ve joined the teacher commission scheme',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.commission-welcome',
            with: [
                'rules' => $this->member->rules_agreed,
                'hasAccount' => $this->member->hasAccount(),
                'dashboardUrl' => URL::signedRoute('teacher-commission.dashboard', $this->member),
            ],
        );
    }
}
