<?php

namespace App\Http\Controllers;

use App\Models\CustMaster;
use App\Models\InvoiceMaster;
use App\Models\PaymentMaster;
use App\Models\SalesOrderHeader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));

        $results = [
            'customers' => collect(),
            'invoices' => collect(),
            'sales_orders' => collect(),
            'payments' => collect(),
        ];

        if ($q !== '') {
            $like = '%'.$q.'%';

            $results['customers'] = ! Schema::hasTable('cust_master') ? collect() : CustMaster::query()
                ->where(function ($query) use ($like) {
                    $query->where('customer_name', 'like', $like)
                        ->orWhere('customer_number', 'like', $like)
                        ->orWhere('tax_reg_number', 'like', $like);
                })
                ->orderBy('customer_name')
                ->limit(20)
                ->get();

            $results['invoices'] = ! Schema::hasTable('invoice_master') ? collect() : InvoiceMaster::query()
                ->where(function ($query) use ($like) {
                    $query->where('invoice_number', 'like', $like)
                        ->orWhere('customer_name', 'like', $like)
                        ->orWhere('customer_number', 'like', $like)
                        ->orWhere('soc_no', 'like', $like);
                })
                ->orderByDesc('invoice_id')
                ->limit(20)
                ->get();

            $results['sales_orders'] = ! Schema::hasTable('sales_order_header') ? collect() : SalesOrderHeader::query()
                ->where(function ($query) use ($like) {
                    $query->where('soc_number', 'like', $like)
                        ->orWhere('customer_name', 'like', $like)
                        ->orWhere('customer_number', 'like', $like)
                        ->orWhere('customer_po', 'like', $like);
                })
                ->orderByDesc('soc_header_id')
                ->limit(20)
                ->get();

            $results['payments'] = ! Schema::hasTable('payment_master') ? collect() : PaymentMaster::query()
                ->where(function ($query) use ($like) {
                    $query->where('payment_number', 'like', $like)
                        ->orWhere('invoice_number', 'like', $like)
                        ->orWhere('supplier_name', 'like', $like);
                })
                ->orderByDesc('payment_id')
                ->limit(20)
                ->get();
        }

        $total = collect($results)->sum(fn ($items) => $items->count());

        return view('search.index', compact('q', 'results', 'total'));
    }
}
