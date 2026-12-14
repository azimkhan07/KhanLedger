<?php

namespace App\Http\Controllers;

use App\Models\CustMaster;
use App\Models\Inventory;
use App\Models\InvoiceMaster;
use App\Models\PaymentMaster;
use App\Models\ReturnHeader;
use App\Models\SalesOrderHeader;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user && $user->isSuperAdmin()) {
            $stats = ['customers'=>0,'invoices'=>0,'sales_orders'=>0,'payments'=>0,'inventory_items'=>0,'low_stock'=>0,'returns'=>0,'defective_returns'=>0,'invoiced'=>0,'tax'=>0,'paid'=>0];
            $recentInvoices = collect();
            $recentCustomers = collect();
            $years = collect();
            $selectedYear = (int) now()->year;
            $revenueChart = ['labels'=>['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],'values'=>array_fill(0,12,0),'total'=>0.0,'year'=>$selectedYear];
            $system = [
                'app_name' => \App\Models\AppSetting::getValue('app_name', config('app.name')),
                'users' => Schema::hasTable('users') ? \App\Models\User::query()->where('role', 'shop_owner')->count() : 0,
                'staff' => Schema::hasTable('users') ? \App\Models\User::query()->where('role', 'staff')->count() : 0,
                'active_countries' => count(\App\Support\CountryConfig::active()),
                'log_exists' => file_exists(storage_path('logs/laravel.log')),
            ];
            return view('dashboard', compact('stats', 'recentInvoices', 'recentCustomers', 'years', 'selectedYear', 'revenueChart', 'system'));
        }

        $hasCustomers = Schema::hasTable('cust_master');
        $hasInvoices = Schema::hasTable('invoice_master');
        $hasInvoiceLines = Schema::hasTable('invoice_line');
        $hasSalesOrders = Schema::hasTable('sales_order_header');
        $hasPayments = Schema::hasTable('payment_master');
        $hasInventory = Schema::hasTable('inventories');
        $hasReturns = Schema::hasTable('returns');

        $stats = [
            'customers' => $hasCustomers ? CustMaster::count() : 0,
            'invoices' => $hasInvoices ? InvoiceMaster::count() : 0,
            'sales_orders' => $hasSalesOrders ? SalesOrderHeader::count() : 0,
            'payments' => $hasPayments ? PaymentMaster::count() : 0,
            'inventory_items' => $hasInventory ? Inventory::count() : 0,
            'low_stock' => $hasInventory
                ? Inventory::where('min_stock', '>', 0)->whereColumn('quantity', '<=', 'min_stock')->count()
                : 0,
            'returns' => $hasReturns ? ReturnHeader::count() : 0,
            'defective_returns' => $hasReturns ? ReturnHeader::where('status', 'defective')->count() : 0,
            'invoiced' => $hasInvoiceLines ? (float) DB::table('invoice_line')->sum('total') : 0,
            'tax' => $hasInvoiceLines ? (float) DB::table('invoice_line')->sum('vat_amount') : 0,
            'paid' => $hasPayments ? (float) DB::table('payment_master')->sum('total') : 0,
        ];

        $recentInvoices = $hasInvoices
            ? InvoiceMaster::orderByDesc('invoice_id')->take(6)->get()
            : collect();

        $recentCustomers = $hasCustomers
            ? CustMaster::orderByDesc('customer_id')->take(5)->get()
            : collect();

        $years = collect();
        $driver = DB::connection()->getDriverName();

        if ($hasInvoices) {
            $yearExpr = $driver === 'sqlite'
                ? "strftime('%Y', invoice_date)"
                : "YEAR(CAST(invoice_date AS DATE))";

            $years = InvoiceMaster::query()
                ->selectRaw("DISTINCT {$yearExpr} as year")
                ->whereNotNull('invoice_date')
                ->where('invoice_date', '!=', '')
                ->orderByDesc('year')
                ->pluck('year')
                ->filter()
                ->values();
        }

        $selectedYear = (int) $request->integer('year', (int) ($years->first() ?? now()->year));
        if ($years->isNotEmpty() && ! $years->contains($selectedYear)) {
            $selectedYear = (int) $years->first();
        }

        $revenueChart = [
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            'values' => array_fill(0, 12, 0),
            'total' => 0.0,
            'year' => $selectedYear,
        ];

        if ($hasInvoices && $hasInvoiceLines) {
            $monthExpr = $driver === 'sqlite'
                ? "CAST(strftime('%m', invoice_master.invoice_date) AS INTEGER)"
                : "MONTH(CAST(invoice_master.invoice_date AS DATE))";
            $yearWhereExpr = $driver === 'sqlite'
                ? "strftime('%Y', invoice_master.invoice_date)"
                : "YEAR(CAST(invoice_master.invoice_date AS DATE))";
            $totalExpr = $driver === 'sqlite'
                ? "SUM(CAST(invoice_line.total AS REAL))"
                : "SUM(CAST(invoice_line.total AS DECIMAL(15,2)))";

            $rows = DB::table('invoice_master')
                ->join('invoice_line', 'invoice_line.invoice_id', '=', 'invoice_master.invoice_id')
                ->selectRaw("{$monthExpr} as month, {$totalExpr} as total")
                ->whereRaw("{$yearWhereExpr} = ?", [(string) $selectedYear])
                ->groupBy('month')
                ->pluck('total', 'month');

            foreach ($rows as $month => $total) {
                $index = ((int) $month) - 1;
                if (isset($revenueChart['values'][$index])) {
                    $revenueChart['values'][$index] = round((float) $total, 2);
                }
            }

            $revenueChart['total'] = round(array_sum($revenueChart['values']), 2);
        }

        return view('dashboard', compact('stats', 'recentInvoices', 'recentCustomers', 'years', 'selectedYear', 'revenueChart'));
    }
}
