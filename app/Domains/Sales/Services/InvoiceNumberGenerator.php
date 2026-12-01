<?php

namespace App\Domains\Sales\Services;

use App\Domains\Sales\Models\Invoice;
use App\Support\DocumentNumberService;
use Illuminate\Support\Carbon;

class InvoiceNumberGenerator
{
    public function __construct(
        protected DocumentNumberService $documentNumberService
    ) {}

    public function generate(?string $prefix = 'INV', ?Carbon $date = null, ?int $companyId = null): string
    {
        $type = strtoupper(trim((string) ($prefix ?: 'INV'))) ?: 'INV';
        $companyId = $companyId ?? auth()->user()?->company_id;

        return $this->documentNumberService->nextDocument(
            documentType: $type,
            date: $date ?? now(),
            padding: 4,
            companyId: $companyId,
            collisionCheck: function (string $no) use ($companyId): bool {
                $query = Invoice::query()->where('invoice_no', $no);
                if ($companyId) {
                    $query->where('company_id', $companyId);
                }

                return $query->exists();
            },
        );
    }
}
