<?php

namespace App\Http\Controllers;

use App\Models\SupplierMaster;
use App\Support\CountryConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = SupplierMaster::orderByDesc('supplier_id')->get();
        return view('supplier.index', compact('suppliers'));
    }

    public function create()
    {
        $preferences = auth()->user()->preferences ?? [];
        $countries = CountryConfig::optionsFor(auth()->user());
        $selectedCountry = old('country_code', $preferences['country_code'] ?? 'OTHER');
        return view('supplier.create', compact('preferences', 'countries', 'selectedCountry'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_number' => ['nullable','string','max:50'],
            'supplier_name' => ['required','string','max:500'],
            'status' => ['nullable','string','max:50'],
            'class' => ['nullable','string','max:50'],
            'payment_term' => ['nullable','string','max:500'],
            'tax_rate' => ['nullable','string','max:50'],
            'tax_reg_number' => ['nullable','string','max:50'],
            'cr_number' => ['nullable','string','max:50'],
            'org_id' => ['nullable','string','max:50'],
            'country_code' => ['nullable','string','max:10'],
        ]);

        $now = now()->toDateString();
        $payload = [
            'supplier_number' => $data['supplier_number'] ?? '',
            'supplier_name' => $data['supplier_name'],
            'status' => $data['status'] ?? 'Active',
            'class' => $data['class'] ?? '',
            'payment_term' => $data['payment_term'] ?? '',
            'tax_rate' => $data['tax_rate'] ?? '',
            'tax_reg_number' => $data['tax_reg_number'] ?? '',
            'cr_number' => $data['cr_number'] ?? '',
            'org_id' => $data['org_id'] ?? '',
            'creation_date' => $now,
            'created_by' => (string) (auth()->id() ?? 'system'),
            'updated_date' => $now,
            'updated_by' => (string) (auth()->id() ?? 'system'),
        ];
        $cols = Schema::getColumnListing('supplier_master');
        if (in_array('country_code', $cols, true)) $payload['country_code'] = $data['country_code'] ?? '';
        $id = DB::table('supplier_master')->insertGetId($payload);
        if (blank($payload['supplier_number'])) {
            DB::table('supplier_master')->where('supplier_id', $id)->update(['supplier_number' => 'SUP-'.str_pad((string)$id,5,'0',STR_PAD_LEFT)]);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Supplier created.', 'redirect' => route('supplier.index')], 201);
        }
        return redirect()->route('supplier.index')->with('success', 'Supplier created.');
    }

    public function show(string $id)
    {
        $supplier = SupplierMaster::findOrFail($id);
        return view('supplier.show', compact('supplier'));
    }
}
