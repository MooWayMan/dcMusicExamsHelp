<?php

// app/Services/CommissionPayments.php

namespace App\Services;

use App\Mail\CommissionPaid;
use App\Models\CommissionMember;
use App\Models\CommissionPayment;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Records that Paul has paid a scheme member, and sends them the list of what
 * it covers. The amounts come from CommissionLedger; Paul makes the transfer
 * himself in his banking app, before pressing the button.
 */
final class CommissionPayments
{
    public function __construct(private readonly CommissionLedger $ledger) {}

    /**
     * Pay everything due to one member. $totalPence is the amount Paul saw and
     * sent: if the sums have moved since (or the button was pressed twice),
     * nothing is recorded.
     *
     * @return array{payment: CommissionPayment, emailed: bool}
     */
    public function record(string $payeeKey, int $totalPence, CarbonInterface $paidOn): array
    {
        [$payment, $firstName] = DB::transaction(function () use ($payeeKey, $totalPence, $paidOn) {
            // One payment at a time, so a double press waits and then finds
            // there is nothing left to pay.
            CommissionMember::query()->orderBy('id')->lockForUpdate()->get(['id']);

            $row = $this->ledger->all()->get($payeeKey);

            if ($row === null || $row['due'] <= 0 || $row['due'] !== $totalPence) {
                throw ValidationException::withMessages([
                    'payment' => 'This amount has changed, so nothing was recorded. Check the new figure below.',
                ]);
            }

            $payee = $row['payee'];
            $payment = CommissionPayment::create([
                'exam_contact_id' => $payee->contact?->id,
                'email' => $payee->email,
                'payee_name' => $payee->name,
                'paid_on' => $paidOn->toDateString(),
                'total_pence' => $row['due'],
            ]);

            foreach ($row['rows'] as $exam) {
                if ($exam['due'] !== 0) {
                    $payment->exams()->create([
                        'exam_entry_id' => $exam['source_id'],
                        'candidate_name' => $exam['candidate'],
                        'exam' => implode(', ', array_filter([$exam['exam'], $exam['type']])),
                        'exam_date' => $exam['exam_date'] ? date('Y-m-d', strtotime($exam['exam_date'])) : null,
                        'amount_pence' => $exam['due'],
                    ]);
                }
            }

            return [$payment->load('exams'), $payee->firstName()];
        });

        return ['payment' => $payment, 'emailed' => $this->tell($payment, $firstName)];
    }

    // The money has gone, so a failed email never undoes the record.
    private function tell(CommissionPayment $payment, string $firstName): bool
    {
        try {
            Mail::to($payment->email)->send(new CommissionPaid($payment, $firstName));

            return true;
        } catch (Throwable $e) {
            Log::error('CommissionPaid email failed: '.$e->getMessage());

            return false;
        }
    }
}
