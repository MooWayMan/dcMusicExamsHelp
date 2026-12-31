<?php

// app/Http/Controllers/Admin/ReconciliationController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportRun;
use App\Services\RemittanceParser;
use App\Services\RemittanceReconciler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * /admin/reconciliation — drop a Trinity "Remittance Advice" PDF and mark the
 * orders it lists as commission-paid. App\Services\RemittanceReconciler does
 * the work; this reads the upload and keeps the record.
 *
 * Preview returns JSON so the Vue page can show a matched/mismatch/not-found
 * table before Paul presses Commit. Commit marks orders paid, stores the PDF
 * for the record, and logs an ImportRun (type=remittance). Mirrors the
 * preview→commit pattern of ImportController.
 */
class ReconciliationController extends Controller
{
    public function __construct(private RemittanceParser $parser, private RemittanceReconciler $reconciler) {}

    public function index(): Response
    {
        $recent = ImportRun::with('user:id,name')
            ->where('type', 'remittance')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->map(fn (ImportRun $r) => [
                'id' => $r->id,
                'filename' => $r->filename,
                'summary' => $r->summary,
                'created_at' => $r->created_at?->format('d M Y H:i'),
                'user_name' => $r->user?->name,
            ]);

        return Inertia::render('admin/Reconciliation/Index', [
            'recent' => $recent,
        ]);
    }

    /**
     * JSON preview — parse the PDF and match each row against orders, without
     * writing anything.
     */
    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|mimetypes:application/pdf|max:10240',
        ]);

        try {
            $parsed = $this->parser->parseFile($validated['file']->getRealPath());
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Could not read this PDF. ' . $e->getMessage()], 422);
        }

        if (empty($parsed['rows'])) {
            return response()->json([
                'error' => 'No transaction rows found. Is this a Trinity Remittance Advice PDF?',
            ], 422);
        }

        return response()->json($this->reconciler->preview($parsed));
    }

    /**
     * Commit — re-parse the uploaded PDF (never trust the client), mark what
     * it pays for, store the PDF and log the run. `matches` is the pupils Paul
     * agreed for each Rock & Pop booking line in the preview.
     */
    public function commit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|mimetypes:application/pdf|max:10240',
            'matches' => 'nullable|array',
            'matches.*' => 'array',
            'matches.*.*' => 'integer',
        ]);

        try {
            $parsed = $this->parser->parseFile($validated['file']->getRealPath());
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => 'Could not read this PDF. ' . $e->getMessage()]);
        }

        if (empty($parsed['rows'])) {
            return back()->withErrors(['file' => 'No transaction rows found in this PDF.']);
        }

        $paidDate = $parsed['remittance_date'];
        if (! $paidDate) {
            return back()->withErrors(['file' => 'Could not read the Remittance Date from this PDF, so orders cannot be dated as paid.']);
        }

        if (! RemittanceParser::addsUp($parsed['rows'], $parsed['total'])) {
            return back()->withErrors(['file' => RemittanceReconciler::DOES_NOT_ADD_UP]);
        }

        $done = $this->reconciler->commit($parsed, $validated['matches'] ?? []);

        // Keep the statement on file. Private disk — financial document.
        $storedPath = null;
        try {
            $original = $validated['file']->getClientOriginalName();
            $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', $original) ?: 'remittance.pdf';
            $storedPath = $validated['file']->storeAs(
                'remittances',
                $paidDate . '-' . $safe,
                'local',
            ) ?: null;
        } catch (\Throwable $e) {
            // Storing the PDF is a nice-to-have; don't fail the reconciliation
            // if the disk write hiccups — the orders are already marked.
            $storedPath = null;
        }

        ImportRun::create([
            'user_id' => $request->user()?->id,
            'type' => 'remittance',
            'filename' => $validated['file']->getClientOriginalName(),
            'summary' => [
                'remittance_date' => $paidDate,
                'account_code' => $parsed['account_code'],
                'total' => $parsed['total'],
                'rows_total' => count($parsed['rows']),
                'marked' => $done['marked'],
                'pupils' => $done['pupils'],
                'already_paid' => $done['already_paid'],
                'not_found' => count($done['not_found']),
                'not_found_orders' => $done['not_found'],
                'stored_path' => $storedPath,
            ],
        ]);

        $parts = array_filter([
            $done['marked'] || ! $done['pupils'] ? "{$done['marked']} order(s) marked paid" : null,
            $done['pupils'] ? "{$done['pupils']} Rock & Pop pupil(s) marked paid" : null,
            $done['already_paid'] ? "{$done['already_paid']} already paid" : null,
            $done['not_found'] ? count($done['not_found']).' not found' : null,
        ]);

        return redirect()->route('admin.reconciliation.index')
            ->with('success', "Reconciled remittance dated {$paidDate}: ".implode(', ', $parts).'.');
    }
}
