<?php

// app/Services/PaymentDocumentPdf.php

namespace App\Services;

use App\Models\PaymentDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PaymentDocumentPdf
{
    private const PREVIEW_KEY = 'payment-document-preview:';

    private const PREVIEW_MINUTES = 10;

    public function __construct(private PaymentDocuments $documents = new PaymentDocuments()) {}

    public function render(PaymentDocument $document): string
    {
        $document->loadMissing('lines', 'order');

        return Pdf::loadView('exports.payment-document', [
            'document' => $document,
            'totals' => $this->documents->totals($document),
            'service' => $this->documents,
            'rep' => config('rep'),
        ])->setPaper('a4', 'portrait')->output();
    }

    public function filename(PaymentDocument $document): string
    {
        $who = preg_replace('/[^A-Za-z0-9]+/', '_', $document->to_name);

        return trim("{$document->number}_{$who}", '_').'.pdf';
    }

    /**
     * Preview PDF is held for a few minutes under a one-off token, so the tab
     * opens a real address and keeps the proper file name. A PDF handed to the
     * tab straight from the browser's memory downloads under a random id
     * (Paul, 5 Dec 2026). Base64 because the database cache cannot hold raw
     * PDF bytes. Only the cache is written, never a payment document.
     */
    public function storePreview(PaymentDocument $document): string
    {
        $token = Str::random(40);

        Cache::put(self::PREVIEW_KEY.$token, [
            'pdf' => base64_encode($this->render($document)),
            'filename' => $this->filename($document),
        ], now()->addMinutes(self::PREVIEW_MINUTES));

        return $token;
    }

    /** @return array{pdf: string, filename: string}|null */
    public function preview(string $token): ?array
    {
        $held = Cache::get(self::PREVIEW_KEY.$token);

        return $held ? ['pdf' => base64_decode($held['pdf']), 'filename' => $held['filename']] : null;
    }
}
