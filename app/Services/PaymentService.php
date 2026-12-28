<?php

namespace App\Services;

use App\Models\PaymentMaster;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaymentService
{
    public const METHODS = [
        'Cash',
        'Cash on Delivery (COD)',
        'UPI',
        'Card',
        'Bank Transfer',
        'Cheque',
        'Online Gateway',
        'Book / Khata',
        'Monthly',
    ];

    public const GATEWAY_METHODS = ['UPI', 'Card', 'Online Gateway'];

    public const CREDIT_METHODS = ['Book / Khata', 'Monthly'];

    public function __construct(private AccountingService $accounting)
    {
    }

    public function create(array $data, ?int $userId = null): PaymentMaster
    {
        $data = array_merge([
            'payment_number' => '',
            'payment_type' => 'receipt',
            'payment_method' => 'Cash',
            'payment_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'total' => 0,
        ], $data);

        return DB::transaction(function () use ($data) {
            $method = (string) ($data['payment_method'] ?? 'Cash');
            $type = strtolower((string) ($data['payment_type'] ?? 'receipt')) === 'payment' ? 'payment' : 'receipt';
            $gatewayStatus = $data['gateway_status'] ?? null;
            $status = $this->resolveStatus($method, $type, $gatewayStatus, $data['payment_status'] ?? null);

            $payload = [
                'payment_number' => ($data['payment_number'] ?? '') ?: 'PENDING',
                'payment_type' => $type,
                'party_type' => $data['party_type'] ?? ($type === 'payment' ? 'supplier' : 'customer'),
                'payment_method' => $method,
                'payment_status' => $status,
                'payment_date' => $data['payment_date'] ?: now()->toDateString(),
                'due_date' => $data['due_date'] ?: now()->toDateString(),
                'po_no' => $data['po_no'] ?? '',
                'supplier_number' => $data['supplier_number'] ?? '',
                'supplier_name' => $data['supplier_name'] ?? '',
                'payment_term' => $data['payment_term'] ?? '',
                'vat_number' => $data['vat_number'] ?? '',
                'tax_reg_number' => $data['tax_reg_number'] ?? '',
                'org_id' => $data['org_id'] ?? '',
                'country_code' => $data['country_code'] ?? '',
                'invoice_number' => $data['invoice_number'] ?? '',
                'extended_price' => $data['extended_price'] ?? '',
                'vat_rate' => $data['vat_rate'] ?? '',
                'vat_amount' => $data['vat_amount'] ?? '',
                'total' => $data['total'] ?? 0,
                'note' => $data['note'] ?? '',
                'gateway_status' => $gatewayStatus,
                'utr_number' => $data['utr_number'] ?? null,
                'transaction_id' => $data['transaction_id'] ?? null,
                'reference_no' => $data['reference_no'] ?? null,
            ];

            $columns = Schema::getColumnListing('payment_master');
            $payload = array_intersect_key($payload, array_flip($columns));

            $id = DB::table('payment_master')->insertGetId($payload);
            $prefix = $type === 'payment' ? 'PMT' : 'RCP';
            DB::table('payment_master')->where('payment_id', $id)->update([
                'payment_number' => $prefix.date('dmY', strtotime((string) ($payload['payment_date'] ?? now()->toDateString()))).$id,
            ]);

            $payment = PaymentMaster::findOrFail($id);
            $this->postVoucher($payment);

            return $payment->fresh();
        });
    }

    public function complete(int $id): PaymentMaster
    {
        return DB::transaction(function () use ($id) {
            $payment = PaymentMaster::whereKey($id)->lockForUpdate()->firstOrFail();

            if (! $payment->isCompleted()) {
                $update = ['payment_status' => 'Completed'];
                if (in_array((string) $payment->payment_method, self::GATEWAY_METHODS, true)) {
                    $update['gateway_status'] = 'Success';
                }
                $payment->update($update);
                $payment = $payment->fresh();
                $this->postVoucher($payment);
            }

            return $payment;
        });
    }

    public function resolveStatus(string $method, string $type, ?string $gatewayStatus, ?string $explicitStatus): string
    {
        if (filled($explicitStatus) && in_array($explicitStatus, ['Completed', 'Pending', 'Failed'], true)) {
            return $explicitStatus;
        }

        if ($type === 'payment') {
            return 'Completed';
        }

        if (in_array($method, self::CREDIT_METHODS, true)) {
            return 'Pending';
        }

        if (in_array($method, self::GATEWAY_METHODS, true)) {
            return strtolower((string) $gatewayStatus) === 'failed'
                ? 'Failed'
                : (strtolower((string) $gatewayStatus) === 'pending' ? 'Pending' : 'Completed');
        }

        return 'Completed';
    }

    private function postVoucher(PaymentMaster $payment): void
    {
        if (! $payment->isCompleted()) {
            return;
        }

        app(AccountingService::class)->postPaymentVoucher($payment);
    }
}
