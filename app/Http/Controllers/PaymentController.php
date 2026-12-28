<?php

namespace App\Http\Controllers;

use App\Models\InvoiceMaster;
use App\Models\PaymentMaster;
use App\Models\SupplierMaster;
use App\Models\VendorBill;
use App\Services\NotificationService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments, private NotificationService $notifier)
    {
    }

    public function index(Request $request)
    {
        $payments = PaymentMaster::orderByDesc('payment_id')->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $payments]);
        }

        return view('payment.index', compact('payments'));
    }

    public function create(Request $request)
    {
        $invoices = InvoiceMaster::withSum('lines as extended_total', 'extended_price')
            ->withSum('lines as vat_total', 'vat_amount')
            ->withSum('lines as grand_total', 'total')
            ->orderByDesc('invoice_id')
            ->get();
        $suppliers = SupplierMaster::orderBy('supplier_name')->get();
        $bills = Schema::hasTable('vendor_bills') ? VendorBill::orderByDesc('id')->limit(200)->get() : collect();
        $preferences = auth()->user()->preferences ?? [];
        $countries = \App\Support\CountryConfig::optionsFor(auth()->user());
        $selectedCountry = old('country_code', $preferences['country_code'] ?? 'OTHER');
        $preselectedInvoice = trim((string) $request->query('invoice', ''));
        $paidByInvoice = \Illuminate\Support\Facades\DB::table('payment_master')
            ->select('invoice_number', \Illuminate\Support\Facades\DB::raw('SUM(CAST(total AS DECIMAL(15,2))) as paid'))
            ->where('payment_type', 'receipt')
            ->where(function ($query) {
                $query->whereNull('payment_status')
                    ->orWhereIn('payment_status', ['Completed', 'collected', 'Success', 'Paid']);
            })
            ->groupBy('invoice_number')
            ->pluck('paid', 'invoice_number');

        return view('payment.create', compact(
            'invoices', 'suppliers', 'bills', 'preferences', 'countries', 'selectedCountry', 'preselectedInvoice', 'paidByInvoice'
        ))->with([
            'methods' => PaymentService::METHODS,
            'gatewayMethods' => PaymentService::GATEWAY_METHODS,
            'creditMethods' => PaymentService::CREDIT_METHODS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'payment_number' => ['nullable', 'string', 'max:500'],
            'payment_type' => ['nullable', 'in:receipt,payment'],
            'party_type' => ['nullable', 'in:customer,supplier'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payment_status' => ['nullable', 'in:Completed,Pending,Failed'],
            'gateway_status' => ['nullable', 'in:Success,Pending,Failed'],
            'utr_number' => ['nullable', 'string', 'max:100'],
            'transaction_id' => ['nullable', 'string', 'max:100'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'payment_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'po_no' => ['nullable', 'string', 'max:50'],
            'supplier_number' => ['nullable', 'string', 'max:50'],
            'supplier_name' => ['nullable', 'string', 'max:500'],
            'payment_term' => ['nullable', 'string', 'max:50'],
            'vat_number' => ['nullable', 'string', 'max:50'],
            'tax_reg_number' => ['nullable', 'string', 'max:50'],
            'org_id' => ['nullable', 'string', 'max:50'],
            'country_code' => ['nullable', 'string', 'max:10'],
            'invoice_number' => ['nullable', 'string', 'max:50'],
            'extended_price' => ['nullable', 'numeric'],
            'vat_rate' => ['nullable', 'numeric'],
            'vat_amount' => ['nullable', 'numeric'],
            'total' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['payment_method'] = in_array($data['payment_method'] ?? null, PaymentService::METHODS, true)
            ? $data['payment_method']
            : 'Cash';

        $payment = $this->payments->create($data, auth()->id());
        $isReceipt = $payment->isReceipt();
        $this->notifier->notifyUsers(
            $isReceipt ? 'payment.received' : 'payment.paid',
            $isReceipt ? 'Payment Received' : 'Payment Made',
            ($isReceipt ? 'Receipt ' : 'Payment ').$payment->payment_number.' ('.$payment->total.')'
                .($payment->invoice_number ? ' for '.$payment->invoice_number : '')
                .' - '.$payment->payment_status,
            [
                'url' => route('payment.index'), 'icon' => 'dollar-sign',
                'ref_type' => PaymentMaster::class, 'ref_id' => $payment->payment_id,
            ]
        );

        $invoice = $payment->invoice_number
            ? InvoiceMaster::where('invoice_number', $payment->invoice_number)->first()
            : null;

        $message = 'Payment '.$payment->payment_number.' saved ('.$payment->payment_status.').';
        if ($invoice && $payment->isCompleted()) {
            $message .= ' Invoice '.$invoice->invoice_number.' is now '.$invoice->paymentStatus().'.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'payment' => $payment,
                'invoice_status' => $invoice?->paymentStatus(),
                'redirect' => route('payment.index'),
            ], 201);
        }

        return redirect()->route('payment.index')->with('success', $message);
    }

    public function complete(Request $request, string $id)
    {
        $payment = $this->payments->complete((int) $id);
        $invoice = $payment->invoice_number
            ? InvoiceMaster::where('invoice_number', $payment->invoice_number)->first()
            : null;

        if ($payment->isReceipt()) {
            $this->notifier->notifyUsers('payment.received', 'Payment Completed', 'Receipt '.$payment->payment_number.' marked Completed.', [
                'url' => route('payment.index'), 'icon' => 'dollar-sign',
                'ref_type' => PaymentMaster::class, 'ref_id' => $payment->payment_id,
            ]);
        }

        $message = 'Payment '.$payment->payment_number.' completed.'
            .($invoice ? ' Invoice '.$invoice->invoice_number.' is now '.$invoice->paymentStatus().'.' : '');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'payment' => $payment,
                'invoice_status' => $invoice?->paymentStatus(),
            ]);
        }

        return back()->with('success', $message);
    }
}
