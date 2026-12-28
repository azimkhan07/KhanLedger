<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\InvoiceMaster;
use App\Models\PaymentMaster;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingService
{
    private const PREFIXES = [
        'Sales' => 'SV',
        'Purchase' => 'PV',
        'Receipt' => 'RV',
        'Payment' => 'PMT',
        'Contra' => 'CV',
        'Journal' => 'JV',
    ];

    public function postSalesInvoice(InvoiceMaster $invoice): ?Voucher
    {
        return DB::transaction(function () use ($invoice) {
            $existing = Voucher::where('reference_type', InvoiceMaster::class)
                ->where('reference_id', $invoice->invoice_id)
                ->first();

            if ($existing) {
                return $existing;
            }

            $invoice->loadMissing('lines');

            $salesAmount = round((float) $invoice->lines->sum('extended_price'), 2);
            $taxAmount = round((float) $invoice->lines->sum('vat_amount'), 2);
            $totalAmount = round((float) $invoice->lines->sum('total'), 2);

            if ($totalAmount <= 0) {
                return null;
            }

            $receivable = $this->account('1100', 'Accounts Receivable', 'asset');
            $sales = $this->account('4000', 'Sales Revenue', 'income');
            $tax = $this->account('2100', 'VAT Payable', 'liability');

            $entries = [
                [
                    'account_id' => $receivable->id,
                    'debit' => $totalAmount,
                    'credit' => 0,
                    'narration' => 'Invoice '.$invoice->invoice_number.' - '.$invoice->customer_name,
                ],
                [
                    'account_id' => $sales->id,
                    'debit' => 0,
                    'credit' => $salesAmount,
                    'narration' => 'Sales value',
                ],
            ];

            if ($taxAmount > 0) {
                $entries[] = [
                    'account_id' => $tax->id,
                    'debit' => 0,
                    'credit' => $taxAmount,
                    'narration' => 'VAT on sales',
                ];
            }

            return $this->createVoucher([
                'voucher_type' => 'Sales',
                'voucher_date' => $invoice->invoice_date ?: now()->toDateString(),
                'narration' => 'Sales invoice '.$invoice->invoice_number.' - '.$invoice->customer_name,
                'reference_type' => InvoiceMaster::class,
                'reference_id' => $invoice->invoice_id,
                'reference_no' => $invoice->invoice_number,
                'org_id' => $invoice->org_id ?? '',
                'created_by' => auth()->id(),
            ], $entries, false);
        });
    }

    public function postPaymentReceipt($payment): ?Voucher
    {
        return $this->postPaymentVoucher($payment);
    }

    public function postPaymentVoucher($payment): ?Voucher
    {
        return DB::transaction(function () use ($payment) {
            $id = (int) ($payment->payment_id ?? $payment->id ?? 0);
            $existing = Voucher::where('reference_type', PaymentMaster::class)
                ->where('reference_id', $id)
                ->first();
            if ($existing) {
                return $existing;
            }

            $amount = round((float) ($payment->total ?? 0), 2);
            if ($amount <= 0) {
                return null;
            }

            if ($payment instanceof \App\Models\PaymentMaster && ! $payment->isCompleted()) {
                return null;
            }

            $type = strtolower((string) ($payment->payment_type ?? 'receipt')); // receipt|payment
            $method = (string) ($payment->payment_method ?? 'Cash');
            $contra = $this->contraAccountFor($method);
            $detail = $payment instanceof \App\Models\PaymentMaster ? $payment->referenceDetail() : null;
            $receivable = $this->account('1100', 'Accounts Receivable', 'asset');
            $payable = $this->account('2000', 'Accounts Payable', 'liability');
            $name = $payment->supplier_name ?? $payment->customer_name ?? ($type === 'payment' ? 'Supplier' : 'Customer');
            $ref = $payment->payment_number ?? ('PMT-'.$id);
            $voucherNarration = 'Receipt '.$ref.' - '.$name.($detail ? ' ['.$detail.']' : '');
            $contraNarration = 'Contra: '.$contra->name.($detail ? ' ('.$detail.')' : '');

            if ($type === 'payment') {
                // Payment out to supplier: Dr Payable, Cr Cash
                return $this->createVoucher([
                    'voucher_type' => 'Payment',
                    'voucher_date' => $payment->payment_date ?: now()->toDateString(),
                'narration' => $voucherNarration,
                'reference_type' => PaymentMaster::class,
                'reference_id' => $id,
                'reference_no' => (string) $ref,
                'org_id' => $payment->org_id ?? '',
                'created_by' => auth()->id(),
            ], [
                [
                    'account_id' => $payable->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'narration' => 'Payable settled',
                ],
                [
                    'account_id' => $contra->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'narration' => $contraNarration,
                ],
            ], false);
            }

            // Receipt in from customer: Dr Cash, Cr Receivable
            return $this->createVoucher([
                'voucher_type' => 'Receipt',
                'voucher_date' => $payment->payment_date ?: now()->toDateString(),
                'narration' => $voucherNarration,
                'reference_type' => PaymentMaster::class,
                'reference_id' => $id,
                'reference_no' => (string) $ref,
                'org_id' => $payment->org_id ?? '',
                'created_by' => auth()->id(),
            ], [
                [
                    'account_id' => $contra->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'narration' => $contraNarration,
                ],
                [
                    'account_id' => $receivable->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'narration' => 'Receivable settled',
                ],
            ], false);
        });
    }

    public function postVendorBill(\App\Models\VendorBill $bill): ?Voucher
    {
        return DB::transaction(function () use ($bill) {
            $existing = Voucher::where('reference_type', \App\Models\VendorBill::class)->where('reference_id', $bill->id)->first();
            if ($existing) return $existing;
            $amount = round((float)$bill->subtotal, 2);
            $tax = round((float)$bill->tax_amount, 2);
            $total = round((float)$bill->total, 2);
            if ($total <= 0) return null;

            $purchases = $this->account('5000', 'Purchases', 'expense');
            $taxReceivable = $this->account('1300', 'Input Tax Receivable', 'asset');
            $payable = $this->account('2000', 'Accounts Payable', 'liability');

            $entries = [
                ['account_id'=>$purchases->id,'debit'=>$amount,'credit'=>0,'narration'=>'Purchase/Bill expense'],
            ];
            if ($tax > 0) $entries[] = ['account_id'=>$taxReceivable->id,'debit'=>$tax,'credit'=>0,'narration'=>'Input tax'];
            $entries[] = ['account_id'=>$payable->id,'debit'=>0,'credit'=>$total,'narration'=>'Accounts payable'];

            return $this->createVoucher([
                'voucher_type' => 'Purchase',
                'voucher_date' => $bill->bill_date ?: now()->toDateString(),
                'narration' => 'Vendor bill '.$bill->bill_number.' - '.($bill->supplier_name ?? ''),
                'reference_type' => \App\Models\VendorBill::class,
                'reference_id' => $bill->id,
                'reference_no' => (string)$bill->bill_number,
                'org_id' => $bill->org_id ?? '',
                'created_by' => auth()->id(),
            ], $entries, false);
        });
    }

    public function postAccountNote(\App\Models\AccountNote $note): ?Voucher
    {
        return DB::transaction(function () use ($note) {
            $existing = Voucher::where('reference_type', \App\Models\AccountNote::class)->where('reference_id', $note->id)->first();
            if ($existing) return $existing;
            $amount = round((float)$note->amount, 2);
            $tax = round((float)$note->tax_amount, 2);
            $total = round((float)$note->total, 2);
            if ($total <= 0) return null;

            $ar = $this->account('1100', 'Accounts Receivable', 'asset');
            $ap = $this->account('2000', 'Accounts Payable', 'liability');
            $sales = $this->account('4000', 'Sales Revenue', 'income');
            $taxPayable = $this->account('2100', 'VAT Payable', 'liability');

            $isCredit = $note->note_type === 'credit';
            $party = $note->party_type === 'supplier' ? 'supplier' : 'customer';
            $entries = [];
            if ($party === 'customer') {
                if ($isCredit) {
                    // Credit note to customer: reduce revenue/AR
                    $entries[] = ['account_id'=>$sales->id,'debit'=>$amount,'credit'=>0,'narration'=>'Credit note adjustment'];
                    if ($tax > 0) $entries[] = ['account_id'=>$taxPayable->id,'debit'=>$tax,'credit'=>0,'narration'=>'Tax reversal'];
                    $entries[] = ['account_id'=>$ar->id,'debit'=>0,'credit'=>$total,'narration'=>'Accounts receivable reduced'];
                    $type = 'Journal';
                } else {
                    // Debit note to customer: increase AR/revenue
                    $entries[] = ['account_id'=>$ar->id,'debit'=>$total,'credit'=>0,'narration'=>'Accounts receivable increased'];
                    $entries[] = ['account_id'=>$sales->id,'debit'=>0,'credit'=>$amount,'narration'=>'Debit note adjustment'];
                    if ($tax > 0) $entries[] = ['account_id'=>$taxPayable->id,'debit'=>0,'credit'=>$tax,'narration'=>'Tax on debit note'];
                    $type = 'Journal';
                }
            } else {
                if ($isCredit) {
                    // Credit note from supplier: reduce payable/expense proxy via purchase reversal (use sales acct as contra not ideal; use payable+sales not right) -> use AP Dr, Purchases/Expense Cr not present; use 5000 Purchases if exists.
                    $purchases = $this->account('5000', 'Purchases', 'expense');
                    $entries[] = ['account_id'=>$ap->id,'debit'=>$total,'credit'=>0,'narration'=>'Accounts payable reduced'];
                    $entries[] = ['account_id'=>$purchases->id,'debit'=>0,'credit'=>$amount,'narration'=>'Supplier credit note'];
                    if ($tax > 0) $entries[] = ['account_id'=>$taxPayable->id,'debit'=>0,'credit'=>$tax,'narration'=>'Tax adjustment'];
                    $type = 'Journal';
                } else {
                    $purchases = $this->account('5000', 'Purchases', 'expense');
                    $entries[] = ['account_id'=>$purchases->id,'debit'=>$amount,'credit'=>0,'narration'=>'Supplier debit note'];
                    if ($tax > 0) $entries[] = ['account_id'=>$taxPayable->id,'debit'=>$tax,'credit'=>0,'narration'=>'Tax adjustment'];
                    $entries[] = ['account_id'=>$ap->id,'debit'=>0,'credit'=>$total,'narration'=>'Accounts payable increased'];
                    $type = 'Journal';
                }
            }

            return $this->createVoucher([
                'voucher_type' => $type,
                'voucher_date' => $note->note_date ?: now()->toDateString(),
                'narration' => ucfirst($note->note_type).' note #'.$note->id.' - '.($note->party_name ?? ''),
                'reference_type' => \App\Models\AccountNote::class,
                'reference_id' => $note->id,
                'reference_no' => (string)($note->reference_number ?: $note->id),
                'org_id' => $note->org_id ?? '',
                'created_by' => auth()->id(),
            ], $entries, false);
        });
    }

    public function createVoucher(array $data, array $entries, bool $writeAuditLog = true): Voucher
    {
        return DB::transaction(function () use ($data, $entries, $writeAuditLog) {
            $prepared = $this->prepareEntries($entries);
            $debitTotal = round(array_sum(array_column($prepared, 'debit')), 2);
            $creditTotal = round(array_sum(array_column($prepared, 'credit')), 2);

            if ($debitTotal <= 0 || abs($debitTotal - $creditTotal) > 0.009) {
                throw ValidationException::withMessages([
                    'entries' => 'Total debit and credit must be equal and greater than zero.',
                ]);
            }

            $voucher = Voucher::create([
                'voucher_number' => $this->nextVoucherNumber($data['voucher_type']),
                'voucher_type' => $data['voucher_type'],
                'voucher_date' => $data['voucher_date'] ?? now()->toDateString(),
                'narration' => $data['narration'] ?? '',
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'reference_no' => $data['reference_no'] ?? '',
                'total_amount' => $debitTotal,
                'status' => $data['status'] ?? 'posted',
                'audit_status' => 'pending',
                'created_by' => $data['created_by'] ?? auth()->id(),
                'org_id' => $data['org_id'] ?? '',
            ]);

            foreach ($prepared as $index => $entry) {
                $voucher->entries()->create([
                    'account_id' => $entry['account_id'],
                    'line_no' => $index + 1,
                    'debit' => $entry['debit'],
                    'credit' => $entry['credit'],
                    'narration' => $entry['narration'] ?? '',
                ]);
            }

            if ($writeAuditLog) {
                $this->log($voucher, 'created', 'Voucher '.$voucher->voucher_number.' created.');
            }

            return $voucher->load('entries.account');
        });
    }

    public function sendForAudit(Voucher $voucher, ?int $userId = null): Voucher
    {
        if ($voucher->audit_status === 'sent') {
            return $voucher;
        }

        $voucher->update([
            'audit_status' => 'sent',
            'audit_sent_at' => now(),
        ]);

        $this->log($voucher, 'sent_for_audit', 'Voucher '.$voucher->voucher_number.' sent for audit.', $userId);

        return $voucher->fresh('entries.account');
    }

    public function log($auditable, string $action, string $description, ?int $userId = null): void
    {
        AuditLog::create([
            'auditable_type' => $auditable::class,
            'auditable_id' => $auditable->getKey(),
            'action' => $action,
            'description' => $description,
            'user_id' => $userId ?? auth()->id(),
        ]);
    }

    private function prepareEntries(array $entries): array
    {
        $prepared = [];

        foreach ($entries as $entry) {
            $debit = round((float) ($entry['debit'] ?? 0), 2);
            $credit = round((float) ($entry['credit'] ?? 0), 2);

            if ($debit <= 0 && $credit <= 0) {
                continue;
            }

            $prepared[] = [
                'account_id' => (int) $entry['account_id'],
                'debit' => $debit,
                'credit' => $credit,
                'narration' => $entry['narration'] ?? '',
            ];
        }

        return $prepared;
    }

    private function nextVoucherNumber(string $type): string
    {
        $prefix = self::PREFIXES[$type] ?? 'VCH';
        $next = ((int) Voucher::max('id')) + 1;

        return $prefix.'-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    private function contraAccountFor(string $method): Account
    {
        return match ($method) {
            'UPI' => $this->account('1020', 'UPI / Digital Settlement', 'asset'),
            'Card' => $this->account('1030', 'Card Settlement', 'asset'),
            'Online Gateway' => $this->account('1040', 'Online Gateway Clearing', 'asset'),
            'Bank Transfer', 'Cheque' => $this->account('1010', 'Bank', 'asset'),
            default => $this->account('1000', 'Cash', 'asset'),
        };
    }

    private function account(string $code, string $name, string $type): Account
    {
        return Account::firstOrCreate(
            ['code' => $code],
            [
                'name' => $name,
                'type' => $type,
                'is_system' => true,
                'status' => 'active',
                'org_id' => '',
            ]
        );
    }
}
