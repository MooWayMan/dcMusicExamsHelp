<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamEntry extends Model
{
    use HasFactory;

    // ──────────────────────────────────────────
    // Notes-flag semantics
    // ──────────────────────────────────────────
    // CANCELLED — true cancellation: refund issued, no fee paid, no
    // commission earned. Excluded from EVERYTHING: Recognition page,
    // top-scorer awards, prize draw, certificates, AND teacher volume
    // metrics (Bronze/Silver/Gold/Top Award badges).
    //
    // NO_SHOW — booked, paid, no submission within the 28-day window.
    // Trinity charged the fee, Paul earned commission. Excluded from
    // result-based things (no score, no certificate, can't appear on
    // Recognition or in the prize draw) but DOES count for teacher
    // volume tallies — the booking was made, the entry happened from
    // the teacher's perspective.
    //
    // RE_ENTRY — booked and paid, didn't sit, and Trinity issued a Re-entry
    // Permit: a voucher at 100% credit, valid twelve months. Behaves like
    // NO_SHOW (the fee and commission were real, the booking counts toward
    // teacher volume) but is recorded separately because a free exam is owed,
    // and re-entering on the voucher earns NO second commission.
    //
    // It exists mainly so booked-versus-sat adds up. Trinity's orders CSV
    // counts everyone BOOKED; exam_entries holds everyone who SAT. Leaving the
    // withdrawn candidates absent made four July 2026 orders permanently short
    // — 53 rows against 59 candidates — which reads as a broken import forever.
    public const NOTE_CANCELLED = 'CANCELLED';
    public const NOTE_NO_SHOW = 'NO_SHOW';
    public const NOTE_RE_ENTRY = 'RE_ENTRY';

    /**
     * Notes values meaning no exam outcome will exist. Used by every
     * result-based filter (Recognition page, top scorers, prize draw
     * eligibility, pending-results queue, certificate generation).
     */
    public const NOTES_NO_RESULT = [self::NOTE_CANCELLED, self::NOTE_NO_SHOW, self::NOTE_RE_ENTRY];

    /**
     * Scope: limit to entries that are still result-possible — exclude
     * both CANCELLED and NO_SHOW. Use anywhere a downstream consumer
     * needs a real exam outcome (score, certificate, draw ticket).
     *
     * Teacher VOLUME tallies should NOT use this scope — they want the
     * narrower CANCELLED-only filter so a NO_SHOW still counts toward
     * the teacher's quarterly entry count.
     */
    public function scopeWhereResultPossible($query)
    {
        // Columns are table-qualified so this scope stays composition-safe
        // when callers join other tables that also have a `notes` column
        // (e.g. `orders.notes`). See docs/dev-rules.md "Model scopes" rule.
        return $query->where(function ($q) {
            $q->whereNull('exam_entries.notes')
                ->orWhereNotIn('exam_entries.notes', self::NOTES_NO_RESULT);
        });
    }

    protected $fillable = [
        'order_id',
        'student_id',
        'instrument_id',
        'candidate_number',
        'candidate_name',
        'teacher_name',
        'booking_role',
        'school_name',
        'show_full_name',
        'show_on_thank_you',
        'grade',
        'subject_area',
        'delivery_method',
        'result',
        'score',
        'fee',
        'exam_date',
        'date_of_birth',
        'notes',
        're_entry_code',
        'teacher_contact_id',
        'teacher_credit_status',
        'source',
        'applicant_name',
        'applicant_email',
        'submitter_contact_id',
        'certificate_sent_at',
        'report',
        'enrolment_reference',
        'booked_on',
        'commission_decision',
        'commission_paid_at',
        'commission_paid_amount',
        'commission_booking_number',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'booked_on' => 'date',
            'commission_paid_at' => 'date',
            'commission_paid_amount' => 'decimal:2',
            'date_of_birth' => 'date',
            'score' => 'integer',
            'show_full_name' => 'boolean',
            'show_on_thank_you' => 'boolean',
            'certificate_sent_at' => 'datetime',
            'report' => 'array',
        ];
    }

    /**
     * The fields that link an entry to its teacher. The contact link puts the
     * entry on that teacher's dashboard and certificates; the name counts it
     * for their badge tally and draw tickets. Both always move together, so
     * every place that links a teacher (the Exam Entries edit window, the
     * MyTrinity bookers paste) writes them from here.
     *
     * @return array{teacher_contact_id: int, teacher_name: string}
     */
    public static function teacherLinkFields(ExamContact $contact): array
    {
        return [
            'teacher_contact_id' => $contact->id,
            'teacher_name' => $contact->name,
        ];
    }

    /**
     * Whether Trinity pays commission on this entry: there was a fee and it
     * was not refunded. A no-show still counts, because the fee was kept.
     * scopeWhereEarnsCommission() is the same rule for a query.
     */
    public function earnsCommission(): bool
    {
        return $this->notes !== self::NOTE_CANCELLED && (float) $this->fee > 0;
    }

    public function scopeWhereEarnsCommission($query)
    {
        return $query->where('exam_entries.fee', '>', 0)
            ->where(fn ($q) => $q->whereNull('exam_entries.notes')->orWhere('exam_entries.notes', '!=', self::NOTE_CANCELLED));
    }

    /**
     * Has Trinity paid the commission on this pupil? On the whole order, or,
     * in a Rock & Pop session paid booking by booking, on this one.
     */
    public function isCommissionPaid(): bool
    {
        return $this->commission_paid_at !== null || (bool) $this->order?->isPaid();
    }

    // ──────────────────────────────────────────
    // Weekly cert-send tracking
    // ──────────────────────────────────────────

    /**
     * Scope: entries whose weekly cert email has NOT yet been sent.
     * Drives the Weekly Send section on /admin/certificates.
     */
    public function scopeCertNotSent($query)
    {
        return $query->whereNull('exam_entries.certificate_sent_at');
    }

    /**
     * Scope: entries whose weekly cert email has been marked sent.
     */
    public function scopeCertSent($query)
    {
        return $query->whereNotNull('exam_entries.certificate_sent_at');
    }

    // ──────────────────────────────────────────
    // Computed Attributes
    // ──────────────────────────────────────────

    /**
     * Result band based on score.
     */
    public function getResultBandAttribute(): ?string
    {
        if ($this->score === null) {
            return $this->result;
        }

        return match (true) {
            $this->score >= 87 => 'Distinction',
            $this->score >= 75 => 'Merit',
            $this->score >= 60 => 'Pass',
            default => 'Below Pass',
        };
    }

    /**
     * Is this a Hall of Fame entry? (Merit or Distinction)
     */
    public function isHallOfFame(): bool
    {
        return $this->score !== null && $this->score >= 75;
    }

    /**
     * Get the certificate name for this result.
     */
    public function getCertificateNameAttribute(): ?string
    {
        if ($this->score === null) {
            return null;
        }

        return match (true) {
            $this->score >= 87 => 'Standing Ovation Certificate',
            $this->score >= 75 => 'Take a Bow Certificate',
            default => 'Bravo Certificate',
        };
    }

    /**
     * What the public Recognition page may say about this result.
     *
     * Distinction and Merit are named. Pass and Below Pass are deliberately
     * the SAME public value, "Sat", so a candidate who did not pass cannot be
     * told apart from one who did: not by a label, not by where their name
     * sorts, and not in the page source. Unscored entries are "Waiting".
     */
    public function getRecognitionResultAttribute(): string
    {
        if ($this->score === null) {
            return 'Waiting';
        }

        return match ($this->result_band) {
            'Distinction', 'Merit' => $this->result_band,
            default => 'Sat',
        };
    }

    // ──────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(Instrument::class);
    }

    /**
     * The confirmed teacher contact for this exam entry.
     */
    public function teacherContact(): BelongsTo
    {
        return $this->belongsTo(ExamContact::class, 'teacher_contact_id');
    }
}
