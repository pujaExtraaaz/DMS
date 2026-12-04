<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Inventory\Models\ProductSerial;
use App\Domains\Sales\Models\Invoice;
use App\Http\Controllers\Controller;
use App\Support\WarrantyPeriod;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarrantyStatusController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeView();

        $invoiceNo = trim((string) $request->input('invoice_no', ''));
        $invoice = null;
        $rows = collect();
        $notFound = false;

        if ($invoiceNo !== '') {
            $invoice = Invoice::query()
                ->with([
                    'customer',
                    'items.product.brand',
                    'items.product.category',
                    'items.product.subCategory',
                ])
                ->where('invoice_no', $invoiceNo)
                ->when(auth()->user()?->company_id, fn ($q) => $q->where('company_id', auth()->user()->company_id))
                ->first();

            if (! $invoice) {
                $notFound = true;
            } else {
                $rows = $invoice->items->map(function ($item) use ($invoice) {
                    return $this->buildWarrantyRow($invoice, $item);
                })->values();
            }
        }

        return view('sales.warranty-status.index', [
            'invoiceNo' => $invoiceNo,
            'invoice' => $invoice,
            'rows' => $rows,
            'notFound' => $notFound,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildWarrantyRow(Invoice $invoice, $item): array
    {
        $product = $item->product;
        $serialNumbers = WarrantyPeriod::split($item->serial_numbers ?? $item->serial_no ?? null);
        $serialModels = collect();
        if ($serialNumbers !== []) {
            $serialModels = ProductSerial::query()
                ->whereIn('serial_number', $serialNumbers)
                ->when($product?->id, fn ($q) => $q->where('product_id', $product->id))
                ->get()
                ->keyBy(fn ($s) => strtoupper((string) $s->serial_number));
        }

        $entries = $serialNumbers !== [] ? $serialNumbers : [null];
        $details = [];

        foreach ($entries as $serialNo) {
            $serial = $serialNo
                ? ($serialModels->get(strtoupper((string) $serialNo)) ?? $serialModels->first())
                : null;

            $start = null;
            $expiry = null;
            $months = null;
            $durationLabel = null;
            $statusText = 'Warranty Information Not Recorded';

            if ($serial) {
                $start = $serial->warranty_start_on?->copy()?->startOfDay();
                $expiry = $serial->warranty_expires_on?->copy()?->startOfDay();
                $months = $serial->warranty_months;
                $durationLabel = filled($serial->warranty_label)
                    ? (string) $serial->warranty_label
                    : ($months ? ($months.' month'.($months === 1 ? '' : 's')) : null);
                if (! $expiry && $start && $months) {
                    $expiry = WarrantyPeriod::expiresOn($start, $months);
                }
            } elseif ($product && filled($product->warranty)) {
                $months = WarrantyPeriod::months((string) $product->warranty);
                $durationLabel = trim((string) $product->warranty) ?: null;
                // Only use invoice date when product warranty duration exists and no serial warranty dates are recorded.
                if ($months && $invoice->invoice_date) {
                    $start = $invoice->invoice_date->copy()->startOfDay();
                    $expiry = WarrantyPeriod::expiresOn($start, $months);
                }
            }

            if ($start && $expiry) {
                $today = now()->startOfDay();
                if ($today->lte($expiry)) {
                    $remaining = $this->humanDiff($today, $expiry);
                    $statusText = 'Under Warranty – '.$remaining.' remaining';
                } else {
                    $ago = $this->humanDiff($expiry, $today);
                    $statusText = 'Warranty Expired – Expired '.$ago.' ago';
                }
            } elseif ($product && blank($product->warranty) && ! $serial) {
                $statusText = 'Warranty Not Available';
            } elseif ($serial && ! $start && ! $months) {
                $statusText = 'Warranty information has not been recorded for this product.';
            }

            $details[] = [
                'serial_number' => $serialNo,
                'warranty_start' => $start,
                'warranty_expiry' => $expiry,
                'duration_label' => $durationLabel,
                'duration_months' => $months,
                'status_text' => $statusText,
            ];
        }

        return [
            'product_name' => $product?->name ?? '—',
            'brand' => $product?->brand?->name,
            'category' => $product?->category?->name,
            'sub_category' => $product?->subCategory?->name,
            'details' => $details,
        ];
    }

    protected function humanDiff(Carbon $from, Carbon $to): string
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->startOfDay();
        if ($from->equalTo($to)) {
            return '0 days';
        }

        $months = (int) $from->diffInMonths($to);
        $cursor = $from->copy()->addMonths($months);
        $days = (int) $cursor->diffInDays($to);

        if ($months >= 1) {
            $label = $months.' month'.($months === 1 ? '' : 's');
            if ($days > 0) {
                $label .= ' '.$days.' day'.($days === 1 ? '' : 's');
            }

            return $label;
        }

        $dayCount = (int) $from->diffInDays($to);

        return $dayCount.' day'.($dayCount === 1 ? '' : 's');
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && (
                $user->hasAnyRole(['super-admin', 'client-admin'])
                || $user->can('warranty_status.view')
                || $user->can('warranty_status.search')
                || $user->can('warranty_status.manage')
                || $user->can('sales.view')
                || $user->can('invoices.view')
            ),
            403
        );
    }
}
