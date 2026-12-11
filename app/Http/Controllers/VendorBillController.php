<?php

namespace App\Http\Controllers;

use App\Models\SupplierMaster;
use App\Models\VendorBill;
use App\Services\AccountingService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class VendorBillController extends Controller
{
    public function __construct(private NotificationService $notifier) {}

    public function index()
    {
        $bills = Schema::hasTable('vendor_bills') ? VendorBill::orderByDesc('id')->get() : collect();
        return view('accounting.bills.index', compact('bills'));
    }

    public function create()
    {
        $suppliers = SupplierMaster::orderBy('supplier_name')->get();
        $countries = \App\Support\CountryConfig::optionsFor(auth()->user());
        $selectedCountry = old('country_code', auth()->user()->preferences['country_code'] ?? 'OTHER');
        return view('accounting.bills.create', compact('suppliers','countries','selectedCountry'));
    }

    public function store(Request $request, AccountingService $accounting)
    {
        $data = $request->validate([
            'bill_number' => ['required','string','max:100'],
            'supplier_id' => ['nullable','integer'],
            'supplier_number' => ['nullable','string','max:100'],
            'supplier_name' => ['required','string','max:255'],
            'bill_date' => ['nullable','date'],
            'due_date' => ['nullable','date'],
            'subtotal' => ['required','numeric','min:0'],
            'tax_amount' => ['nullable','numeric','min:0'],
            'reference_number' => ['nullable','string','max:100'],
            'note' => ['nullable','string','max:2000'],
            'country_code' => ['nullable','string','max:10'],
        ]);
        $data['subtotal'] = round((float)$data['subtotal'],2);
        $data['tax_amount'] = round((float)($data['tax_amount'] ?? 0),2);
        $data['total'] = round($data['subtotal'] + $data['tax_amount'],2);
        $data['status'] = 'posted';
        $data['org_id'] = auth()->user()->preferences['org_id'] ?? null;
        $data['created_by'] = auth()->id();
        $data['bill_date'] = $data['bill_date'] ?? now()->toDateString();
        $data['due_date'] = $data['due_date'] ?? $data['bill_date'];

        $bill = VendorBill::create($data);
        $accounting->postVendorBill($bill);
        $this->notifier->notifyUsers('bill.created', 'Vendor Bill Created', 'Bill '.$bill->bill_number.' - '.$bill->supplier_name.' ('.number_format((float)$bill->total,2).')', [
            'url' => route('accounting.bills.index'), 'icon' => 'file-text', 'ref_type' => VendorBill::class, 'ref_id' => $bill->id,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message'=>'Vendor bill saved.','redirect'=>route('accounting.bills.index')],201);
        }
        return redirect()->route('accounting.bills.index')->with('success','Vendor bill saved.');
    }
}
