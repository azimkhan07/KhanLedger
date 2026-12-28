<?php

namespace App\Http\Controllers;

use App\Models\BankDetail;
use App\Models\CustMaster;
use App\Models\InvoiceMaster;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function __construct(private AccountingService $accounting, private NotificationService $notifier)
    {
    }

    public function index(Request $request)
    {
        $invoices = InvoiceMaster::withSum('lines as tax_total', 'vat_amount')
            ->withSum('lines as grand_total', 'total')
            ->orderByDesc('invoice_id')
            ->get();

        $paidByInvoice = DB::table('payment_master')
            ->select('invoice_number', DB::raw('SUM(CAST(total AS DECIMAL(15,2))) as paid'))
            ->where('payment_type', 'receipt')
            ->where(function ($query) {
                $query->whereNull('payment_status')
                    ->orWhereIn('payment_status', ['Completed', 'collected', 'Success', 'Paid']);
            })
            ->groupBy('invoice_number')
            ->pluck('paid', 'invoice_number');

        if ($request->expectsJson()) {
            return response()->json(['data' => $invoices, 'paid_by_invoice' => $paidByInvoice]);
        }

        return view('invoice.index', compact('invoices', 'paidByInvoice'));
    }

    public function approvals()
    {
        $invoices = InvoiceMaster::withSum('lines as grand_total', 'total')->orderByDesc('invoice_id')->limit(200)->get();
        return view('invoice.approvals', compact('invoices'));
    }

    public function updateApproval(Request $request, string $id)
    {
        $data = $request->validate(['status' => ['required','in:pending,approved,rejected']]);
        $invoice = InvoiceMaster::findOrFail($id);
        // approval_status column may not exist yet; store in DB when present
        if (\Illuminate\Support\Facades\Schema::hasColumn('invoice_master','approval_status')) {
            DB::table('invoice_master')->where('invoice_id', $invoice->invoice_id)->update(['approval_status' => $data['status']]);
        }
        $this->accounting->log($invoice, 'approval_'.$data['status'], 'Invoice '.$invoice->invoice_number.' marked '.$data['status'].'.', auth()->id());
        return back()->with('success', 'Invoice approval updated.');
    }

    public function create()
    {
        $customers = CustMaster::orderBy('customer_name')->get();
        $banks = BankDetail::orderBy('bank_name')->get();
        $preferences = auth()->user()->preferences ?? [];
        $countries = \App\Support\CountryConfig::optionsFor(auth()->user());
        $selectedCountry = old('country_code', $preferences['country_code'] ?? 'OTHER');
        $salesOrders = \App\Models\SalesOrderHeader::with('lines')->orderByDesc('soc_header_id')->limit(200)->get();

        return view('invoice.create', compact('customers', 'banks', 'preferences', 'countries', 'selectedCountry', 'salesOrders'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'invoice_number' => ['required', 'string', 'max:500'],
            'invoice_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'soc_no' => ['nullable', 'string', 'max:500'],
            'customer_number' => ['nullable', 'string', 'max:500'],
            'customer_name' => ['nullable', 'string', 'max:500'],
            'payment_term' => ['nullable', 'string', 'max:500'],
            'vat_number' => ['nullable', 'string', 'max:500'],
            'tax_reg_number' => ['nullable', 'string', 'max:500'],
            'org_id' => ['nullable', 'string', 'max:500'],
            'country_code' => ['nullable', 'string', 'max:10'],
            'bank_name' => ['nullable', 'string', 'max:500'],
            'account_number' => ['nullable', 'string', 'max:500'],
            'iban' => ['nullable', 'string', 'max:500'],
            'swift_code' => ['nullable', 'string', 'max:500'],
        ]);

        $invoice = DB::transaction(function () use ($data, $request) {
            $invoiceId = DB::table('invoice_master')->insertGetId([
                'invoice_number' => $data['invoice_number'],
                'invoice_date' => $data['invoice_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? now()->toDateString(),
                'soc_no' => $data['soc_no'] ?? '',
                'customer_number' => $data['customer_number'] ?? '',
                'customer_name' => $data['customer_name'] ?? '',
                'payment_term' => $data['payment_term'] ?? '',
                'vat_number' => $data['vat_number'] ?? '',
                'tax_reg_number' => $data['tax_reg_number'] ?? '',
                'org_id' => $data['org_id'] ?? '',
                'country_code' => $data['country_code'] ?? '',
                'bank_name' => $data['bank_name'] ?? '',
                'account_number' => $data['account_number'] ?? '',
                'iban' => $data['iban'] ?? '',
                'swift_code' => $data['swift_code'] ?? '',
            ], 'invoice_id');

            foreach ((array) $request->input('lines', []) as $index => $line) {
                if (blank($line['item_description'] ?? null) && blank($line['item_code'] ?? null)) {
                    continue;
                }

                DB::table('invoice_line')->insert([
                    'invoice_id' => $invoiceId,
                    'line_number' => $line['line_number'] ?? ($index + 1),
                    'item_code' => $line['item_code'] ?? '',
                    'item_description' => $line['item_description'] ?? '',
                    'quantity' => $line['quantity'] ?? '',
                    'unit_price' => $line['unit_price'] ?? '',
                    'extended_price' => $line['extended_price'] ?? '',
                    'vat_rate' => $line['vat_rate'] ?? '',
                    'vat_amount' => $line['vat_amount'] ?? '',
                    'total' => $line['total'] ?? '',
                    'org_id' => $data['org_id'] ?? '',
                ]);
            }

            return InvoiceMaster::with('lines')->findOrFail($invoiceId);
        });

        $this->accounting->postSalesInvoice($invoice);
        $this->notifier->notifyUsers('invoice.created', 'Invoice Created', 'Invoice '.$invoice->invoice_number.' created for '.($invoice->customer_name ?? 'customer').'.', [
            'url' => route('invoice.show', $invoice->invoice_id), 'icon' => 'file-text', 'ref_type' => InvoiceMaster::class, 'ref_id' => $invoice->invoice_id,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Invoice '.$data['invoice_number'].' created successfully.',
                'redirect' => route('invoice.index'),
            ], 201);
        }

        return redirect()
            ->route('invoice.index')
            ->with('success', 'Invoice created successfully.');
    }

    public function show(Request $request, string $id)
    {
        $invoice = InvoiceMaster::with('lines', 'payments')->findOrFail($id);
        $voucher = Voucher::where('reference_type', InvoiceMaster::class)
            ->where('reference_id', $invoice->invoice_id)
            ->first();

        if ($request->expectsJson()) {
            return response()->json(['data' => $invoice, 'voucher' => $voucher]);
        }

        return view('invoice.show', compact('invoice', 'voucher'));
    }

    public function qr(string $id)
    {
        $invoice = InvoiceMaster::findOrFail($id);

        return response($invoice->qrSvg(180), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function printA4(string $id)
    {
        $invoice = InvoiceMaster::with('lines')->findOrFail($id);

        return view('invoice.print.a4', compact('invoice'));
    }

    public function printThermal(string $id)
    {
        $invoice = InvoiceMaster::with('lines')->findOrFail($id);

        return view('invoice.print.thermal', compact('invoice'));
    }
}
