<?php

namespace App\Services;

use App\Models\BankDetail;
use App\Models\CustMaster;
use App\Models\InvoiceMaster;
use App\Models\SalesOrderHeader;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(private AccountingService $accounting)
    {
    }

    public function createFromSalesOrder(SalesOrderHeader $order): InvoiceMaster
    {
        return DB::transaction(function () use ($order) {
            $existing = InvoiceMaster::with('lines')
                ->where('soc_no', (string) $order->soc_number)
                ->first();

            if ($existing) {
                $this->accounting->postSalesInvoice($existing);

                return $existing;
            }

            $customer = $order->customer_id ? CustMaster::find($order->customer_id) : null;
            $bank = $order->org_id
                ? BankDetail::where('org_id', $order->org_id)->first()
                : BankDetail::query()->first();

            $invoiceId = DB::table('invoice_master')->insertGetId([
                'invoice_number' => 'INV-'.$order->soc_number,
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'soc_no' => (string) $order->soc_number,
                'customer_number' => $order->customer_number ?? '',
                'customer_name' => $order->customer_name ?? '',
                'payment_term' => $customer->payment_term ?? '',
                'vat_number' => $customer->tax_reg_number ?? '',
                'tax_reg_number' => $customer->tax_reg_number ?? '',
                'org_id' => $order->org_id ?? '',
                'country_code' => $order->country_code ?? ($customer->country_code ?? ''),
                'bank_name' => $bank->bank_name ?? '',
                'account_number' => $bank->account_number ?? '',
                'iban' => $bank->iban ?? '',
                'swift_code' => $bank->swift_code ?? '',
            ], 'invoice_id');

            foreach ($order->lines as $index => $line) {
                $extendedPrice = (float) ($line->line_price ?: ((float) $line->quantity * (float) $line->unit_price));
                $vatAmount = (float) $line->line_tax;
                $vatRate = $extendedPrice > 0 ? round(($vatAmount / $extendedPrice) * 100, 2) : 0;

                DB::table('invoice_line')->insert([
                    'invoice_id' => $invoiceId,
                    'line_number' => $index + 1,
                    'item_code' => $line->item_code ?? '',
                    'item_description' => $line->item_description ?? '',
                    'quantity' => $line->quantity ?? '',
                    'unit_price' => $line->unit_price ?? '',
                    'extended_price' => number_format($extendedPrice, 2, '.', ''),
                    'vat_rate' => number_format($vatRate, 2, '.', ''),
                    'vat_amount' => number_format($vatAmount, 2, '.', ''),
                    'total' => number_format($extendedPrice + $vatAmount, 2, '.', ''),
                    'org_id' => $order->org_id ?? '',
                ]);
            }

            $invoice = InvoiceMaster::with('lines')->findOrFail($invoiceId);
            $this->accounting->postSalesInvoice($invoice);

            return $invoice->fresh('lines');
        });
    }
}
