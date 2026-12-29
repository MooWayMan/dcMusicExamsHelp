<?php

// app/Mail/CommissionMemberJoined.php

namespace App\Mail;

use App\Models\CommissionMember;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells Paul someone new has joined the commission scheme.
 */
class CommissionMemberJoined extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CommissionMember $member) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Commission scheme: {$this->member->name} has joined",
            replyTo: [$this->member->email],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.commission-member-joined',
            with: ['pupils' => CommissionMember::PUPILS_PER_YEAR[$this->member->pupils_per_year] ?? $this->member->pupils_per_year],
        );
    }
}
