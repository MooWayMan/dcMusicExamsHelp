<?php

// app/Http/Controllers/Admin/OrderController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamContact;
use App\Models\ExamEntry;
use App\Models\Instrument;
use App\Models\Order;
use App\Models\School;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Orders holding FEWER entries than Trinity says they have candidates.
     *
     * This began as doesntHave('examEntries') — orders holding nothing at all.
     * That misses a PARTIAL import, which is the more dangerous shape: the
     * July 2026 face-to-face session imported 53 of 59 candidates across four
     * orders, so every one of them passed a zero-entries check while six
     * children existed in no system at all — no dashboard, no Pending Results,
     * no draw ticket, no certificate — and Trinity had already paid commission
     * on all 59.
     *
     * GREATEST(..., 1) keeps an order with a blank or zero `candidates` in the
     * net: holding no entries is always incomplete, whatever the CSV claims.
     */
    private function applyIncompleteFilter($query)
    {
        return $query->whereRaw(
            '(SELECT COUNT(*) FROM exam_entries WHERE exam_entries.order_id = orders.id)'
            .' < GREATEST(COALESCE(orders.candidates, 0), 1)'
        );
    }

    public function index(Request $request): Response
    {
        $query = Order::with(['createdByContact:id,name', 'school:id,name'])
            ->withCount('examEntries')
            ->withPupilsPaid();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('trinity_order_number', 'ilike', "%{$search}%")
                  ->orWhere('venue', 'ilike', "%{$search}%")
                  ->orWhere('applicant_name', 'ilike', "%{$search}%")
                  ->orWhereHas('createdByContact', fn ($cq) => $cq->where('name', 'ilike', "%{$search}%"))
                  ->orWhereHas('school', fn ($sq) => $sq->where('name', 'ilike', "%{$search}%"));
            });
        }

        // Delivery method filter
        if ($method = $request->input('method')) {
            $query->where('delivery_method', $method);
        }

        // Status filter
        if ($status = $request->input('status')) {
            $query->where('order_status', $status);
        }

        // Paid filter — has Trinity remitted commission on this order yet?
        $paid = $request->input('paid');
        if ($paid === 'paid') {
            $query->paid();
        } elseif ($paid === 'unpaid') {
            $query->unpaid();
        }

        // Half-imported orders: Section 1 (Bulk Orders) created the order from
        // the orders CSV, but the Enrolment List has never been run against it,
        // so it has no candidates of its own.
        //
        // These are easy to miss because the Cands column comes from a COLUMN
        // IN THE ORDERS CSV, not from the entries — an order can read "1
        // candidate" while holding none. The visible symptoms are Applicant "—"
        // and £0.00 commission, since both are filled in by the enrolment-list
        // import. Until it runs, those candidates exist nowhere: not on the
        // teacher's dashboard, not in Pending Results, not in the prize draw.
        // (James Worthington, order 1-18204862774, Q3 2026.)
        $entries = $request->input('entries');
        if ($entries === 'missing') {
            $this->applyIncompleteFilter($query);
        }

        // Time period filter — use the exam date (requested_start_date), not
        // created_at. A March exam that was imported in April belongs to Q1
        // because it happened in Q1, regardless of when the row was inserted.
        // Handles both the relative pills (this_quarter, …) and the specific
        // quarter/year values from the dropdown (q-2026-2, y-2026).
        $period = $request->input('period');
        $this->applyPeriod($query, $period);

        $sortBy = $request->input('sort', 'created_at');
        $sortDir = $request->input('direction', 'desc');
        $allowedSorts = ['trinity_order_number', 'candidates', 'commission_amount', 'order_status', 'delivery_method', 'subject_area', 'requested_start_date', 'created_at'];

        if ($sortBy === 'teacher') {
            // Sort by the unified contact's name, falling back to legacy
            // applicant_name for orders that aren't yet linked.
            $query->orderBy(
                ExamContact::select('name')
                    ->whereColumn('exam_contacts.id', 'orders.created_by_contact_id')
                    ->limit(1),
                $sortDir
            );
        } elseif ($sortBy === 'school') {
            $query->orderBy(
                School::select('name')
                    ->whereColumn('schools.id', 'orders.school_id')
                    ->limit(1),
                $sortDir
            );
        } elseif (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir);
        }

        // Imported together means the same created_at. Without a tie-break the
        // database may order those differently for each page, repeating some
        // orders and hiding others.
        $query->orderByDesc('orders.id');

        $orders = $query->paginate(15)->withQueryString();

        $orders->through(fn ($order) => [
            'id' => $order->id,
            'trinity_order_number' => $order->trinity_order_number,
            'teacher_name' => $order->createdByContact->name ?? $order->applicant_name ?? '—',
            'teacher_contact_id' => $order->created_by_contact_id,
            'school_name' => $order->school->name ?? '—',
            'school_id' => $order->school_id,
            'delivery_method' => $order->isDigital() ? 'DG' : 'F2F',
            'subject_area' => $order->subject_area,
            'candidates' => $order->candidates,
            'venue' => $order->venue,
            'order_status' => $order->order_status,
            'commission_rate' => $order->commission_rate . '%',
            'commission_amount' => number_format($order->commission_amount, 2),
            'commission_paid_at' => $order->commission_paid_at?->format('d M Y'),
            'commission_paid_amount' => $order->commission_paid_amount
                ? number_format($order->commission_paid_amount, 2)
                : null,
            'is_paid' => $order->isPaid(),
            'requested_start_date' => $order->requested_start_date?->format('d M Y'),
            'exam_entries_count' => $order->exam_entries_count,
            'pupils_paid' => $order->pupils_paid,
            'pupils_due' => $order->pupils_due,
        ]);

        // Summary stats for the top of the page
        $summaryQuery = Order::query();
        if ($search) {
            $summaryQuery->where(function ($q) use ($search) {
                $q->where('trinity_order_number', 'ilike', "%{$search}%")
                  ->orWhere('applicant_name', 'ilike', "%{$search}%")
                  ->orWhereHas('createdByContact', fn ($cq) => $cq->where('name', 'ilike', "%{$search}%"));
            });
        }
        if ($method) $summaryQuery->where('delivery_method', $method);
        if ($status) $summaryQuery->where('order_status', $status);
        if ($paid === 'paid') $summaryQuery->paid();
        if ($paid === 'unpaid') $summaryQuery->unpaid();
        if ($entries === 'missing') $this->applyIncompleteFilter($summaryQuery);
        $this->applyPeriod($summaryQuery, $period);

        $summary = [
            'total_orders' => $summaryQuery->count(),
            'total_commission' => number_format($summaryQuery->sum('commission_amount'), 2),
            'total_candidates' => $summaryQuery->sum('candidates'),
            'total_paid' => number_format($summaryQuery->sum('commission_paid_amount'), 2),
            'total_unpaid' => number_format(Order::awaitingCommission($summaryQuery), 2),
            // How many orders in the CURRENT view still need their enrolment
            // list running. Ignores the entries filter itself so the badge
            // keeps showing a count while you're looking at the filtered list.
            'needs_entries' => $this->applyIncompleteFilter(clone $summaryQuery)->count(),
        ];

        return Inertia::render('admin/Orders/Index', [
            'orders' => $orders,
            'summary' => $summary,
            'periodOptions' => $this->periodOptions(),
            'filters' => [
                'search' => $search,
                'method' => $method,
                'status' => $status,
                'paid' => $paid,
                'entries' => $entries,
                'period' => $period,
                'sort' => $sortBy,
                'direction' => $sortDir,
            ],
        ]);
    }

    /**
     * Apply the period filter to a query. Accepts the relative pill values
     * (this_quarter / last_quarter / this_year / last_12) AND the dropdown's
     * specific values: `q-YYYY-Q` (one quarter) and `y-YYYY` (one year).
     * Anything unrecognised is a no-op, so a stale value never hides the list.
     */
    private function applyPeriod($query, ?string $period): void
    {
        if (! $period) {
            return;
        }

        if (preg_match('/^q-(\d{4})-([1-4])$/', $period, $m)) {
            $start = Carbon::create((int) $m[1], (((int) $m[2]) - 1) * 3 + 1, 1)->startOfDay();
            $end = $start->copy()->addMonths(3)->subDay()->endOfDay();
            $query->whereBetween('requested_start_date', [$start, $end]);

            return;
        }

        if (preg_match('/^y-(\d{4})$/', $period, $m)) {
            $query->whereBetween('requested_start_date', [
                Carbon::create((int) $m[1], 1, 1)->startOfDay(),
                Carbon::create((int) $m[1], 12, 31)->endOfDay(),
            ]);

            return;
        }

        $now = Carbon::now();
        match ($period) {
            'this_quarter' => $query->whereBetween('requested_start_date', [$now->copy()->startOfQuarter(), $now->copy()->endOfQuarter()]),
            'last_quarter' => $query->whereBetween('requested_start_date', [
                $now->copy()->subQuarter()->startOfQuarter(),
                $now->copy()->subQuarter()->endOfQuarter(),
            ]),
            'this_year' => $query->whereBetween('requested_start_date', [$now->copy()->startOfYear(), $now->copy()->endOfYear()]),
            'last_12' => $query->where('requested_start_date', '>=', $now->copy()->subMonths(12)),
            default => null,
        };
    }

    /**
     * Build the specific quarter + year options for the period dropdown,
     * derived from the actual order dates (newest first). This is the list
     * that grows over time, unlike the fixed relative pills.
     */
    private function periodOptions(): array
    {
        $dates = Order::whereNotNull('requested_start_date')->pluck('requested_start_date');

        $quarters = $dates
            ->map(fn ($d) => ['year' => (int) $d->year, 'q' => (int) ceil($d->month / 3)])
            ->unique(fn ($x) => $x['year'].'-'.$x['q'])
            ->sortByDesc(fn ($x) => $x['year'] * 10 + $x['q'])
            ->map(fn ($x) => ['value' => "q-{$x['year']}-{$x['q']}", 'label' => "Q{$x['q']} {$x['year']}"])
            ->values();

        $years = $dates
            ->map(fn ($d) => (int) $d->year)
            ->unique()
            ->sortDesc()
            ->map(fn ($y) => ['value' => "y-{$y}", 'label' => (string) $y])
            ->values();

        return ['quarters' => $quarters, 'years' => $years];
    }

    public function create(): Response
    {
        return Inertia::render('admin/Orders/Create', [
            'teachers' => ExamContact::withType('teacher')
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'schools' => School::orderBy('name')->get(['id', 'name']),
            'instruments' => Instrument::orderBy('name')->get(['id', 'name']),
            'options' => [
                'delivery_methods' => [
                    ['value' => 'Digital', 'label' => 'Digital (DG)', 'default_rate' => 20],
                    ['value' => 'Default', 'label' => 'Face-to-Face (F2F)', 'default_rate' => 28],
                    ['value' => 'DigitalTheory', 'label' => 'Digital Theory', 'default_rate' => 12.5],
                ],
                'subject_areas' => ['Music', 'Rock and Pop', 'Drama', 'Rockschool', 'Dance', 'Art'],
                'order_statuses' => ['Submitted', 'In Progress', 'Delivered', 'Cancelled'],
                'grades' => ['Initial', '1', '2', '3', '4', '5', '6', '7', '8', 'ATCL', 'LTCL', 'FTCL'],
                'results' => ['Distinction', 'Merit', 'Pass', 'Below Pass'],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'trinity_order_number' => 'required|string|max:255|unique:orders,trinity_order_number',
            'delivery_method' => 'required|string|max:50',
            'subject_area' => 'nullable|string|max:100',
            'order_status' => 'required|string|max:50',
            'requested_start_date' => 'required|date',
            'created_by_contact_id' => 'nullable|exists:exam_contacts,id',
            'school_id' => 'nullable|exists:schools,id',
            'venue' => 'nullable|string|max:255',
            'commission_rate' => 'required|numeric|min:0|max:100',
            'commission_amount' => 'nullable|numeric|min:0',
            'applicant_name' => 'nullable|string|max:255',
            'applicant_email' => 'nullable|email|max:255',
            'notes' => 'nullable|string',

            'entries' => 'required|array|min:1',
            'entries.*.candidate_name' => 'required|string|max:255',
            'entries.*.candidate_number' => 'nullable|string|max:100',
            'entries.*.instrument_id' => 'nullable|exists:instruments,id',
            'entries.*.grade' => 'nullable|string|max:50',
            'entries.*.exam_date' => 'nullable|date',
            'entries.*.score' => 'nullable|integer|min:0|max:100',
            'entries.*.result' => 'nullable|string|max:50',
            'entries.*.fee' => 'nullable|numeric|min:0',
            'entries.*.notes' => 'nullable|string',
        ]);

        $order = DB::transaction(function () use ($validated) {
            $entries = $validated['entries'];
            unset($validated['entries']);

            $validated['candidates'] = count($entries);

            $order = Order::create($validated);

            foreach ($entries as $entry) {
                $order->examEntries()->create(array_merge($entry, [
                    'subject_area' => $validated['subject_area'] ?? null,
                    'delivery_method' => $validated['delivery_method'],
                    'source' => 'manual',
                ]));
            }

            return $order;
        });

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "Order {$order->trinity_order_number} added with {$order->candidates} candidate(s).");
    }

    public function show(Order $order): Response
    {
        $order = Order::withPupilsPaid()->findOrFail($order->id);
        $order->load([
            'createdByContact:id,name,email,phone',
            'school:id,name,city',
            'examEntries' => fn ($q) => $q->with(['student:id,first_name,last_name', 'instrument:id,name']),
        ]);

        $orderData = [
            'id' => $order->id,
            'trinity_order_number' => $order->trinity_order_number,
            'delivery_method' => $order->isDigital() ? 'DG' : 'F2F',
            'delivery_method_raw' => $order->delivery_method,
            'subject_area' => $order->subject_area,
            'candidates' => $order->candidates,
            'venue' => $order->venue,
            'order_status' => $order->order_status,
            'commission_rate' => $order->commission_rate,
            'commission_amount' => number_format($order->commission_amount, 2),
            'commission_paid_at' => $order->commission_paid_at?->format('d M Y'),
            'commission_paid_amount' => $order->commission_paid_amount
                ? number_format($order->commission_paid_amount, 2)
                : null,
            'is_paid' => $order->isPaid(),
            'pupils_paid' => $order->pupils_paid,
            'pupils_due' => $order->pupils_due,
            'requested_start_date' => $order->requested_start_date?->format('d M Y'),
            'notes' => $order->notes,
            'created_at' => $order->created_at->format('d M Y'),
            // Single source of truth: the unified contact for this order.
            'teacher' => $order->createdByContact ? [
                'id' => $order->createdByContact->id,
                'name' => $order->createdByContact->name,
                'email' => $order->createdByContact->email,
                'phone' => $order->createdByContact->phone,
            ] : null,
            'school' => $order->school ? [
                'id' => $order->school->id,
                'name' => $order->school->name,
                'city' => $order->school->city,
            ] : null,
            'exam_entries' => $order->examEntries->map(fn ($e) => [
                'id' => $e->id,
                'student_id' => $e->student_id,
                'student_name' => $e->student
                    ? "{$e->student->first_name} {$e->student->last_name}"
                    : ($e->candidate_name ?? '—'),
                'candidate_number' => $e->candidate_number,
                'instrument' => $e->instrument->name ?? '—',
                'grade' => $e->grade,
                'result' => $e->result ?? 'Pending',
                'score' => $e->score,
                'exam_date' => $e->exam_date?->format('d M Y') ?? '—',
                'trinity_paid' => $e->commission_paid_at
                    ? '£'.number_format((float) $e->commission_paid_amount, 2).' on '.$e->commission_paid_at->format('d M Y')
                    : ($order->isPaid() ? 'With the order' : ($e->earnsCommission() ? 'Not yet' : '—')),
            ]),
        ];

        return Inertia::render('admin/Orders/Show', [
            'order' => $orderData,
        ]);
    }

    public function edit(Order $order): Response
    {
        $order->load(['examEntries']);

        return Inertia::render('admin/Orders/Edit', [
            'order' => [
                'id' => $order->id,
                'trinity_order_number' => $order->trinity_order_number,
                'delivery_method' => $order->delivery_method,
                'subject_area' => $order->subject_area,
                'order_status' => $order->order_status,
                'requested_start_date' => $order->requested_start_date?->format('Y-m-d'),
                'created_by_contact_id' => $order->created_by_contact_id,
                'school_id' => $order->school_id,
                'venue' => $order->venue,
                'commission_rate' => $order->commission_rate,
                'commission_amount' => $order->commission_amount,
                'applicant_name' => $order->applicant_name,
                'applicant_email' => $order->applicant_email,
                'notes' => $order->notes,
                'entries' => $order->examEntries->map(fn ($e) => [
                    'id' => $e->id,
                    'candidate_name' => $e->candidate_name,
                    'candidate_number' => $e->candidate_number,
                    'instrument_id' => $e->instrument_id,
                    'grade' => $e->grade,
                    'exam_date' => $e->exam_date?->format('Y-m-d'),
                    'score' => $e->score,
                    'result' => $e->result,
                    'fee' => $e->fee,
                    'notes' => $e->notes,
                ])->values(),
            ],
            'teachers' => ExamContact::withType('teacher')
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'schools' => School::orderBy('name')->get(['id', 'name']),
            'instruments' => Instrument::orderBy('name')->get(['id', 'name']),
            'options' => [
                'delivery_methods' => [
                    ['value' => 'Digital', 'label' => 'Digital (DG)', 'default_rate' => 20],
                    ['value' => 'Default', 'label' => 'Face-to-Face (F2F)', 'default_rate' => 28],
                    ['value' => 'DigitalTheory', 'label' => 'Digital Theory', 'default_rate' => 12.5],
                ],
                'subject_areas' => ['Music', 'Rock and Pop', 'Drama', 'Rockschool', 'Dance', 'Art'],
                'order_statuses' => ['Submitted', 'In Progress', 'Delivered', 'Cancelled'],
                'grades' => ['Initial', '1', '2', '3', '4', '5', '6', '7', '8', 'ATCL', 'LTCL', 'FTCL'],
                'results' => ['Distinction', 'Merit', 'Pass', 'Below Pass'],
            ],
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'trinity_order_number' => 'required|string|max:255|unique:orders,trinity_order_number,' . $order->id,
            'delivery_method' => 'required|string|max:50',
            'subject_area' => 'nullable|string|max:100',
            'order_status' => 'required|string|max:50',
            'requested_start_date' => 'required|date',
            'created_by_contact_id' => 'nullable|exists:exam_contacts,id',
            'school_id' => 'nullable|exists:schools,id',
            'venue' => 'nullable|string|max:255',
            'commission_rate' => 'required|numeric|min:0|max:100',
            'commission_amount' => 'nullable|numeric|min:0',
            'applicant_name' => 'nullable|string|max:255',
            'applicant_email' => 'nullable|email|max:255',
            'notes' => 'nullable|string',

            // Allow an empty array: an order awaiting Trinity's candidate
            // import legitimately has zero entries, and editing its header /
            // applicant must not force the user to invent a candidate.
            'entries' => 'present|array',
            'entries.*.id' => 'nullable|integer|exists:exam_entries,id',
            'entries.*.candidate_name' => 'required|string|max:255',
            'entries.*.candidate_number' => 'nullable|string|max:100',
            'entries.*.instrument_id' => 'nullable|exists:instruments,id',
            'entries.*.grade' => 'nullable|string|max:50',
            'entries.*.exam_date' => 'nullable|date',
            'entries.*.score' => 'nullable|integer|min:0|max:100',
            'entries.*.result' => 'nullable|string|max:50',
            'entries.*.fee' => 'nullable|numeric|min:0',
            'entries.*.notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $order) {
            $entries = $validated['entries'] ?? [];
            unset($validated['entries']);

            // Only recompute the booked candidate count when entries were
            // actually supplied. Otherwise an applicant/header-only edit on a
            // zero-entry order (awaiting candidate import) would overwrite the
            // count Trinity booked with 0.
            if (count($entries) > 0) {
                $validated['candidates'] = count($entries);
            }

            $order->update($validated);

            foreach ($entries as $entry) {
                $entryData = array_merge($entry, [
                    'subject_area' => $validated['subject_area'] ?? null,
                    'delivery_method' => $validated['delivery_method'],
                ]);

                if (! empty($entry['id'])) {
                    // Update existing entry — only if it belongs to this order
                    $order->examEntries()
                        ->where('id', $entry['id'])
                        ->update(collect($entryData)->except('id')->toArray());
                } else {
                    // New entry
                    $order->examEntries()->create(array_merge($entryData, ['source' => 'manual']));
                }
            }
        });

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "Order {$order->trinity_order_number} updated.");
    }
}
