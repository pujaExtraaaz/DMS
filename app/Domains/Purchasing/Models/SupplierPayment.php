<?php

namespace App\Domains\Purchasing\Models;

use App\Domains\Banking\Models\OdAccount;
use App\Domains\Master\Models\Customer;
use App\Domains\Organization\Models\Company;
use App\Models\User;
use App\Support\Traits\HasUppercaseNames;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPayment extends Model
{
    use HasUppercaseNames;

    protected $fillable = [
        'payment_no',
        'company_id',
        'supplier_id',
        'purchase_invoice_id',
        'payment_date',
        'amount',
        'method',
        'od_account_id',
        'bank_account_no',
        'bank_name',
        'cheque_number',
        'cheque_date',
        'reference_no',
        'status',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'cheque_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'supplier_id')->withTrashed();
    }

    public function purchaseInvoice(): BelongsTo
    {
        return $this->belongsTo(PurchaseInvoice::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function odAccount(): BelongsTo
    {
        return $this->belongsTo(OdAccount::class, 'od_account_id');
    }

    public function getBankAccountLabelAttribute(): ?string
    {
        if (blank($this->bank_account_no) && blank($this->bank_name)) {
            return null;
        }

        $accNo = trim((string) $this->bank_account_no);
        $masked = $accNo !== '' && strlen($accNo) > 4
            ? str_repeat('•', max(4, strlen($accNo) - 4)) . substr($accNo, -4)
            : $accNo;

        $bankName = trim((string) ($this->bank_name ?: $this->odAccount?->bank_name ?: 'Bank Account'));

        return $masked !== '' ? "{$bankName} — {$masked}" : $bankName;
    }
}
