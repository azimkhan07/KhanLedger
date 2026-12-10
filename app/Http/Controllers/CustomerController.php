<?php

namespace App\Http\Controllers;

use App\Models\CustMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = CustMaster::orderBy('customer_id')->get();

        return view('customer.index', compact('customers'));
    }

    public function create()
    {
        $preferences = auth()->user()->preferences ?? [];
        $countries = \App\Support\CountryConfig::optionsFor(auth()->user());
        $selectedCountry = old('country_code', $preferences['country_code'] ?? 'OTHER');

        return view('customer.create', compact('preferences', 'countries', 'selectedCountry'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_number' => ['nullable', 'string', 'max:500'],
            'customer_name' => ['required', 'string', 'max:500'],
            'status' => ['nullable', 'string', 'max:500'],
            'class' => ['nullable', 'string', 'max:500'],
            'sales_person' => ['nullable', 'string', 'max:500'],
            'payment_term' => ['nullable', 'string', 'max:500'],
            'tax_rate' => ['nullable', 'string', 'max:500'],
            'tax_reg_number' => ['nullable', 'string', 'max:500'],
            'cr_number' => ['nullable', 'string', 'max:30'],
            'org_id' => ['nullable', 'string', 'max:30'],
            'country_code' => ['nullable', 'string', 'max:10'],
        ]);

        $now = now()->toDateString();

        DB::transaction(function () use ($data, $request, $now) {
            $customerId = DB::table('cust_master')->insertGetId([
                'customer_number' => $data['customer_number'] ?? '',
                'customer_name' => $data['customer_name'],
                'status' => $data['status'] ?? '',
                'class' => $data['class'] ?? '',
                'sales_person' => $data['sales_person'] ?? '',
                'payment_term' => $data['payment_term'] ?? '',
                'tax_rate' => $data['tax_rate'] ?? '',
                'tax_reg_number' => $data['tax_reg_number'] ?? '',
                'cr_number' => $data['cr_number'] ?? '',
                'org_id' => $data['org_id'] ?? '',
                'country_code' => $data['country_code'] ?? '',
                'creation date' => $now,
                'created by' => 'system',
                'updated date' => $now,
                'updated by' => 'system',
            ], 'customer_id');

            if (blank($data['customer_number'] ?? null)) {
                DB::table('cust_master')->where('customer_id', $customerId)->update([
                    'customer_number' => 'CUS-'.str_pad((string) $customerId, 5, '0', STR_PAD_LEFT),
                ]);
            }

            foreach ((array) $request->input('sites', []) as $site) {
                if (blank($site['name'] ?? null) && blank($site['address1'] ?? null)) {
                    continue;
                }

                DB::table('customer_site')->insert([
                    'customer_id' => $customerId,
                    'customer_side_number' => $site['number'] ?? '',
                    'customer_side_name' => $site['name'] ?? '',
                    'country' => $site['country'] ?? '',
                    'province' => $site['province'] ?? '',
                    'state' => $site['state'] ?? '',
                    'city' => $site['city'] ?? '',
                    'address1' => $site['address1'] ?? '',
                    'address2' => $site['address2'] ?? '',
                    'postal_code' => $site['postal_code'] ?? '',
                    'phone_number' => $site['phone_number'] ?? '',
                    'contact_person' => $site['contact_person'] ?? '',
                    'email_address' => $site['email_address'] ?? '',
                    'status' => $site['status'] ?? 'yes',
                    'org_id' => $site['org_id'] ?? ($data['org_id'] ?? ''),
                ]);
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Customer created successfully.',
                'redirect' => route('customer.index'),
            ], 201);
        }

        return redirect()
            ->route('customer.index')
            ->with('success', 'Customer created successfully.');
    }

    public function show(string $id)
    {
        $customer = CustMaster::with('sites')->findOrFail($id);

        return view('customer.show', compact('customer'));
    }
}
