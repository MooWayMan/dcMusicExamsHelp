<?php

// app/Mail/CommissionPaid.php

namespace App\Mail;

use App\Models\CommissionPayment;
use App\Models\CommissionPaymentLine;
use App\Services\PaymentDocuments;
use App\Support\PublicName;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells a scheme member they have been paid, with the list of exams the
 * payment covers. Pupils are first name and initial, as in every email.
 */
class CommissionPaid extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CommissionPayment $payment, public string $firstName) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('musicexams@musicexams.help', 'Paul Sheridan, musicExams.help'),
            subject: 'Your commission payment: '.PaymentDocuments::money($this->payment->total_pence),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.commission-paid',
            with: [
                'total' => PaymentDocuments::money($this->payment->total_pence),
                'lines' => $this->payment->exams->map(fn (CommissionPaymentLine $line) => [
                    'pupil' => PublicName::short($line->candidate_name),
                    'exam' => $line->exam,
                    'date' => $line->exam_date?->format('j M Y') ?? '',
                    'amount' => ($line->amount_pence < 0 ? '-' : '').PaymentDocuments::money($line->amount_pence),
                ]),
                'tookBack' => $this->payment->exams->contains(fn (CommissionPaymentLine $line) => $line->amount_pence < 0),
            ],
        );
    }
}
