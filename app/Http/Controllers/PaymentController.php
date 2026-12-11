<?php

namespace App\Http\Controllers;

use App\Models\InvoiceMaster;
use App\Models\PaymentMaster;
use App\Models\SupplierMaster;
use App\Models\VendorBill;
use App\Services\AccountingService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PaymentController extends Controller
{
    public function __construct(private NotificationService $notifier) {}
    public function index(Request $request)
    {
        $payments = PaymentMaster::orderByDesc('payment_id')->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $payments]);
        }

        return view('payment.index', compact('payments'));
    }

    public function create()
    {
        $invoices = InvoiceMaster::withSum('lines as extended_total', 'extended_price')
            ->withSum('lines as vat_total', 'vat_amount')
            ->withSum('lines as grand_total', 'total')
            ->orderBy('invoice_number')
            ->get();
        $suppliers = SupplierMaster::orderBy('supplier_name')->get();
        $bills = Schema::hasTable('vendor_bills') ? VendorBill::orderByDesc('id')->limit(200)->get() : collect();
        $preferences = auth()->user()->preferences ?? [];
        $countries = \App\Support\CountryConfig::optionsFor(auth()->user());
        $selectedCountry = old('country_code', $preferences['country_code'] ?? 'OTHER');

        return view('payment.create', compact('invoices', 'suppliers', 'bills', 'preferences', 'countries', 'selectedCountry'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'payment_number' => ['required', 'string', 'max:500'],
            'payment_type' => ['nullable', 'in:receipt,payment'],
            'party_type' => ['nullable', 'in:customer,supplier'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payment_date' => ['nullable', 'string', 'max:500'],
            'due_date' => ['nullable', 'string', 'max:500'],
            'po_no' => ['nullable', 'string', 'max:50'],
            'supplier_number' => ['nullable', 'string', 'max:50'],
            'supplier_name' => ['nullable', 'string', 'max:500'],
            'payment_term' => ['nullable', 'string', 'max:50'],
            'vat_number' => ['nullable', 'string', 'max:50'],
            'tax_reg_number' => ['nullable', 'string', 'max:50'],
            'org_id' => ['nullable', 'string', 'max:50'],
            'country_code' => ['nullable', 'string', 'max:10'],
            'invoice_number' => ['nullable', 'string', 'max:50'],
            'extended_price' => ['nullable', 'string', 'max:50'],
            'vat_rate' => ['nullable', 'string', 'max:50'],
            'vat_amount' => ['nullable', 'string', 'max:50'],
            'total' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $payload = [
            'payment_number' => $data['payment_number'],
            'payment_date' => $data['payment_date'] ?? now()->toDateString(),
            'due_date' => $data['due_date'] ?? now()->toDateString(),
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
            'total' => $data['total'] ?? '',
        ];
        // optional columns (migration may not have run yet)
        $cols = \Illuminate\Support\Facades\Schema::getColumnListing('payment_master');
        foreach (['payment_type','party_type','payment_method','note'] as $c) {
            if (in_array($c, $cols, true) && array_key_exists($c, $data)) $payload[$c] = $data[$c];
        }

        $id = DB::table('payment_master')->insertGetId($payload);

        $payment = PaymentMaster::find($id);
        if ($payment) {
            app(AccountingService::class)->postPaymentVoucher($payment);
            $isReceipt = ($payment->payment_type ?? 'receipt') !== 'payment';
            $this->notifier->notifyUsers($isReceipt ? 'payment.received' : 'payment.paid', $isReceipt ? 'Payment Received' : 'Payment Made', ($isReceipt ? 'Receipt ' : 'Payment ').$payment->payment_number.' ('.($payment->total ?? 0).') - '.($payment->supplier_name ?? ''), [
                'url' => route('payment.index'), 'icon' => 'dollar-sign', 'ref_type' => PaymentMaster::class, 'ref_id' => $payment->payment_id,
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Payment '.$data['payment_number'].' saved successfully.',
                'redirect' => route('payment.index'),
            ], 201);
        }

        return redirect()
            ->route('payment.index')
            ->with('success', 'Payment saved successfully.');
    }
}
