<?php

namespace App\Http\Controllers;

use App\Models\AccountNote;
use App\Models\CustMaster;
use App\Models\InvoiceMaster;
use App\Models\SupplierMaster;
use App\Services\AccountingService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AccountNoteController extends Controller
{
    public function __construct(private NotificationService $notifier) {}

    public function index()
    {
        $notes = AccountNote::orderByDesc('id')->get();
        return view('accounting.notes.index', compact('notes'));
    }

    public function create()
    {
        $customers = CustMaster::orderBy('customer_name')->get();
        $suppliers = Schema::hasTable('supplier_master') ? SupplierMaster::orderBy('supplier_name')->get() : collect();
        $invoices = InvoiceMaster::orderByDesc('invoice_id')->limit(200)->get();
        $countries = \App\Support\CountryConfig::optionsFor(auth()->user());
        $selectedCountry = old('country_code', auth()->user()->preferences['country_code'] ?? 'OTHER');
        return view('accounting.notes.create', compact('customers','suppliers','invoices','countries','selectedCountry'));
    }

    public function store(Request $request, AccountingService $accounting)
    {
        $data = $request->validate([
            'note_type' => ['required','in:credit,debit'],
            'party_type' => ['required','in:customer,supplier'],
            'party_number' => ['nullable','string','max:100'],
            'party_name' => ['nullable','string','max:255'],
            'invoice_number' => ['nullable','string','max:100'],
            'reference_number' => ['nullable','string','max:100'],
            'note_date' => ['nullable','date'],
            'amount' => ['required','numeric','min:0.01'],
            'tax_amount' => ['nullable','numeric','min:0'],
            'reason' => ['nullable','string','max:255'],
            'note' => ['nullable','string','max:2000'],
            'country_code' => ['nullable','string','max:10'],
        ]);
        $data['amount'] = round((float)$data['amount'],2);
        $data['tax_amount'] = round((float)($data['tax_amount'] ?? 0),2);
        $data['total'] = round($data['amount'] + $data['tax_amount'],2);
        $data['status'] = 'posted';
        $data['org_id'] = auth()->user()->preferences['org_id'] ?? null;
        $data['created_by'] = auth()->id();
        $data['note_date'] = $data['note_date'] ?? now()->toDateString();

        $note = AccountNote::create($data);
        $accounting->postAccountNote($note);

        $label = $note->note_type === 'credit' ? 'Credit Note' : 'Debit Note';
        $this->notifier->notifyUsers('note.'.$note->note_type, $label.' Created', $label.' #'.$note->id.' for '.($note->party_name ?? 'party').' amount '.number_format((float)$note->total,2), [
            'url' => route('accounting.notes.index'), 'icon' => 'file-minus', 'ref_type' => AccountNote::class, 'ref_id' => $note->id,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => $label.' saved.', 'redirect' => route('accounting.notes.index')], 201);
        }
        return redirect()->route('accounting.notes.index')->with('success', $label.' saved.');
    }
}
