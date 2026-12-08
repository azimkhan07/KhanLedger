<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerApiController extends Controller
{
    public function index(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        $customers = CustMaster::query()
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('customer_name', 'like', '%'.$query.'%')
                        ->orWhere('customer_number', 'like', '%'.$query.'%');
                });
            })
            ->orderBy('customer_name')
            ->limit(20)
            ->get(['customer_id', 'customer_number', 'customer_name', 'sales_person', 'org_id']);

        return response()->json([
            'data' => $customers->map(fn ($customer) => [
                'id' => $customer->customer_id,
                'number' => $customer->customer_number,
                'name' => $customer->customer_name,
                'sales_person' => $customer->sales_person,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:500'],
            'customer_number' => ['nullable', 'string', 'max:500'],
            'sales_person' => ['nullable', 'string', 'max:500'],
            'org_id' => ['nullable', 'string', 'max:30'],
        ]);

        $preferences = auth()->user()->preferences ?? [];
        $now = now()->toDateString();
        $orgId = $data['org_id'] ?? ($preferences['org_id'] ?? '');

        $customer = DB::transaction(function () use ($data, $preferences, $now, $orgId) {
            $customerId = DB::table('cust_master')->insertGetId([
                'customer_number' => $data['customer_number'] ?? '',
                'customer_name' => $data['customer_name'],
                'status' => 'Active',
                'class' => '',
                'sales_person' => $data['sales_person'] ?? ($preferences['sale_person'] ?? ''),
                'payment_term' => '',
                'tax_rate' => '',
                'tax_reg_number' => '',
                'cr_number' => '',
                'org_id' => $orgId,
                'creation date' => $now,
                'created by' => (string) auth()->id(),
                'updated date' => $now,
                'updated by' => (string) auth()->id(),
            ], 'customer_id');

            $number = filled($data['customer_number'] ?? null)
                ? $data['customer_number']
                : 'CUS-'.str_pad((string) $customerId, 5, '0', STR_PAD_LEFT);
            DB::table('cust_master')->where('customer_id', $customerId)->update([
                'customer_number' => $number,
            ]);

            return CustMaster::findOrFail($customerId);
        });

        return response()->json([
            'message' => 'Customer '.$customer->customer_name.' added.',
            'data' => [
                'id' => $customer->customer_id,
                'number' => $customer->customer_number,
                'name' => $customer->customer_name,
                'sales_person' => $customer->sales_person,
            ],
        ], 201);
    }
}
