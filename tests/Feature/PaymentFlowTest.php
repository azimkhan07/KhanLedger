<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\InvoiceMaster;
use App\Models\PaymentMaster;
use App\Models\SalesOrderHeader;
use App\Models\User;
use App\Models\Voucher;
use App\Support\CountryConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private function actingUser(): User
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($user);

        return $user;
    }

    private function createConfirmedOrder(array $overrides = []): InvoiceMaster
    {
        $this->actingUser();

        $orderResponse = $this->postJson(route('api.sales-orders.store'), array_merge([
            'soc_number' => 'ONTEST',
            'customer_id' => 0,
            'customer_number' => 'CN-1001',
            'customer_name' => 'Test Customer',
            'order_date' => '2026-12-28',
            'status' => 'Confirmed',
            'total_amount' => '1000.00',
            'tax_amount' => '150.00',
            'total' => '1150.00',
            'lines' => [
                [
                    'item_code' => 'ITEM-1',
                    'item_description' => 'Test Item',
                    'quantity' => '10',
                    'unit_price' => '100.00',
                    'line_price' => '1000.00',
                    'line_tax' => '150.00',
                    'line_total' => '1150.00',
                ],
            ],
        ], $overrides))->assertCreated();

        $orderId = $orderResponse->json('order.soc_header_id');
        $this->assertSame('Pending', SalesOrderHeader::findOrFail($orderId)->status);

        $this->postJson(route('api.sales-orders.status', $orderId), ['status' => 'Confirmed'])
            ->assertOk()
            ->assertJsonPath('invoice.invoice_number', 'INV-'.SalesOrderHeader::findOrFail($orderId)->soc_number);

        return InvoiceMaster::where('soc_no', SalesOrderHeader::findOrFail($orderId)->soc_number)->firstOrFail();
    }

    public function test_order_is_always_pending_then_confirmed_creates_invoice_with_qr(): void
    {
        $invoice = $this->createConfirmedOrder();

        $this->assertSame('Unpaid', $invoice->paymentStatus());
        $this->assertEquals(1150.00, $invoice->computedTotal());
        $this->assertStringContainsString('<svg', $invoice->qrSvg());
        $this->get(route('invoice.qr', $invoice->invoice_id))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
        $this->get(route('invoice.show', $invoice->invoice_id))->assertOk()->assertSee('Scan to view / pay');
        $this->get(route('invoice.index'))->assertOk()->assertSee('Payment Status');
    }

    public function test_upi_payment_with_utr_settles_invoice_and_posts_contra_voucher(): void
    {
        $invoice = $this->createConfirmedOrder();

        $response = $this->postJson(route('api.payments.store'), [
            'payment_type' => 'receipt',
            'payment_method' => 'UPI',
            'gateway_status' => 'Success',
            'utr_number' => 'UTR4242424242',
            'invoice_number' => $invoice->invoice_number,
            'supplier_number' => $invoice->customer_number,
            'supplier_name' => $invoice->customer_name,
            'total' => 1150,
            'payment_date' => '2026-12-28',
        ])->assertCreated();

        $payment = PaymentMaster::findOrFail($response->json('payment.payment_id'));
        $this->assertSame('Completed', $payment->payment_status);
        $this->assertSame('UTR4242424242', $payment->utr_number);
        $this->assertSame('Paid', $invoice->fresh()->paymentStatus());
        $this->assertEquals(0, $invoice->fresh()->balanceDue());

        $voucher = Voucher::where('reference_type', PaymentMaster::class)
            ->where('reference_id', $payment->payment_id)->firstOrFail();
        $this->assertSame('Receipt', $voucher->voucher_type);
        $this->assertStringContainsString('UTR4242424242', $voucher->narration);
        $upiAccount = Account::where('code', '1020')->firstOrFail();
        $receivable = Account::where('code', '1100')->firstOrFail();
        $this->assertTrue($voucher->entries->contains(fn ($e) => $e->account_id === $upiAccount->id && (float) $e->debit === 1150.0));
        $this->assertTrue($voucher->entries->contains(fn ($e) => $e->account_id === $receivable->id && (float) $e->credit === 1150.0));
    }

    public function test_card_gateway_pending_keeps_invoice_open_until_completed(): void
    {
        $invoice = $this->createConfirmedOrder();

        $response = $this->postJson(route('api.payments.store'), [
            'payment_type' => 'receipt',
            'payment_method' => 'Card',
            'gateway_status' => 'Pending',
            'transaction_id' => 'TXN998877',
            'invoice_number' => $invoice->invoice_number,
            'supplier_name' => $invoice->customer_name,
            'total' => 1150,
        ])->assertCreated();

        $payment = PaymentMaster::findOrFail($response->json('payment.payment_id'));
        $this->assertSame('Pending', $payment->payment_status);
        $this->assertSame('Unpaid', $invoice->fresh()->paymentStatus());
        $this->assertNull(Voucher::where('reference_type', PaymentMaster::class)->where('reference_id', $payment->payment_id)->first());

        $this->postJson(route('api.payments.complete', $payment->payment_id))
            ->assertOk()
            ->assertJsonPath('invoice_status', 'Paid');

        $voucher = Voucher::where('reference_type', PaymentMaster::class)
            ->where('reference_id', $payment->payment_id)->firstOrFail();
        $cardAccount = Account::where('code', '1030')->firstOrFail();
        $this->assertTrue($voucher->entries->contains(fn ($e) => $e->account_id === $cardAccount->id && (float) $e->debit === 1150.0));
        $this->assertSame('Success', $payment->fresh()->gateway_status);
    }

    public function test_cash_payment_needs_only_amount_and_khata_stays_pending(): void
    {
        $invoice = $this->createConfirmedOrder();

        $cash = $this->postJson(route('api.payments.store'), [
            'payment_type' => 'receipt',
            'payment_method' => 'Cash',
            'invoice_number' => $invoice->invoice_number,
            'supplier_name' => $invoice->customer_name,
            'total' => 500,
        ])->assertCreated();

        $cashPayment = PaymentMaster::findOrFail($cash->json('payment.payment_id'));
        $this->assertSame('Completed', $cashPayment->payment_status);
        $this->assertNull($cashPayment->utr_number);
        $this->assertSame('Partial', $invoice->fresh()->paymentStatus());

        $khata = $this->postJson(route('api.payments.store'), [
            'payment_type' => 'receipt',
            'payment_method' => 'Book / Khata',
            'invoice_number' => $invoice->invoice_number,
            'supplier_name' => $invoice->customer_name,
            'total' => 650,
        ])->assertCreated();

        $this->assertSame('Pending', PaymentMaster::findOrFail($khata->json('payment.payment_id'))->payment_status);
        $this->assertSame('Partial', $invoice->fresh()->paymentStatus());
        $this->assertEquals(650, $invoice->fresh()->balanceDue());

        $cashVoucher = Voucher::where('reference_type', PaymentMaster::class)
            ->where('reference_id', $cash->json('payment.payment_id'))->firstOrFail();
        $cashAccount = Account::where('code', '1000')->firstOrFail();
        $this->assertTrue($cashVoucher->entries->contains(fn ($e) => $e->account_id === $cashAccount->id && (float) $e->debit === 500.0));
        $this->assertNull(Voucher::where('reference_type', PaymentMaster::class)
            ->where('reference_id', $khata->json('payment.payment_id'))->first());
    }

    public function test_customer_balance_summary_and_date_wise_details(): void
    {
        $invoice = $this->createConfirmedOrder();
        $this->postJson(route('api.payments.store'), [
            'payment_type' => 'receipt',
            'payment_method' => 'Cash',
            'invoice_number' => $invoice->invoice_number,
            'supplier_number' => $invoice->customer_number,
            'supplier_name' => $invoice->customer_name,
            'total' => 500,
            'payment_date' => '2026-12-29',
        ])->assertCreated();

        $this->get(route('accounting.customer-balances'))
            ->assertOk()
            ->assertSee('CN-1001')
            ->assertSee('Test Customer');

        $this->get(route('accounting.customer-balances.show', ['customer' => 'CN-1001']))
            ->assertOk()
            ->assertSee('Date-wise Hisab')
            ->assertSee('2026-12-29')
            ->assertSee('650.00');
    }

    public function test_country_financial_year_drives_accounting_report_defaults(): void
    {
        $user = $this->actingUser();
        $user->update(['preferences' => ['country_code' => 'IN']]);

        $bounds = CountryConfig::financialYearBounds('IN', \Carbon\Carbon::parse('2026-12-28'));
        $this->assertSame('2026-04-01', $bounds['from']);
        $this->assertSame('2027-03-31', $bounds['to']);

        $sa = CountryConfig::financialYearBounds('SA', \Carbon\Carbon::parse('2026-12-28'));
        $this->assertSame('2026-01-01', $sa['from']);
        $this->assertSame('2026-12-31', $sa['to']);

        $this->get(route('accounting.day-book'))
            ->assertOk()
            ->assertSee('FY 2026-27');
        $this->get(route('accounting.tax-report'))->assertOk();
        $this->get(route('accounting.party-ledger'))->assertOk();
        $this->get(route('accounting.cash-book'))->assertOk();
        $this->get(route('accounting.profit-loss'))->assertOk();
        $this->get(route('accounting.balance-sheet'))->assertOk();
    }
}
