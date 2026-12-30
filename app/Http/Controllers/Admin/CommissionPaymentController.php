<?php

// app/Http/Controllers/Admin/CommissionPaymentController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionPayment;
use App\Models\ExamEntry;
use App\Services\CommissionLedger;
use App\Services\CommissionPayments;
use App\Services\PaymentDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * The buttons on the Commission page. What they show is
 * CommissionMemberController's.
 */
class CommissionPaymentController extends Controller
{
    public function store(Request $request, CommissionPayments $payments, CommissionLedger $ledger): RedirectResponse
    {
        $data = $request->validate([
            'payee' => ['required', 'string', 'max:300'],
            'total_pence' => ['required', 'integer', 'min:1'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'after:2026-12-31', 'before_or_equal:'.$ledger->today()->toDateString()],
        ], ['paid_on.before_or_equal' => 'The payment date can’t be in the future.']);

        ['payment' => $payment, 'emailed' => $emailed] = $payments->record(
            $data['payee'],
            (int) $data['total_pence'],
            Carbon::parse($data['paid_on']),
        );

        $message = PaymentDocuments::money($payment->total_pence)." to {$payment->payee_name} marked as paid";

        return back()->with(
            $emailed ? 'success' : 'error',
            $emailed ? "{$message}, and their list has been emailed." : "{$message}, but the email with their list didn’t send. Email them yourself at {$payment->email}.",
        );
    }

    /** Pressed by mistake: the exams go back on the pay list. */
    public function destroy(CommissionPayment $commissionPayment): RedirectResponse
    {
        $commissionPayment->delete();

        return back()->with('success', "The payment to {$commissionPayment->payee_name} has been undone, and its exams are back on the list.");
    }

    public function decide(Request $request, ExamEntry $examEntry): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(CommissionLedger::DECISIONS)]]);

        $examEntry->update(['commission_decision' => $data['decision']]);

        return back()->with('success', $data['decision'] === 'count'
            ? "{$examEntry->candidate_name} counts towards commission."
            : "{$examEntry->candidate_name} doesn’t count towards commission.");
    }
}
