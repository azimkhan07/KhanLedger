<?php

namespace App\Http\Controllers;

use App\Models\CustMaster;
use App\Models\InvoiceMaster;
use App\Models\PaymentMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerBalanceController extends Controller
{
    public function index(Request $request)
    {
        $fy = \App\Support\CountryConfig::financialYearBounds(auth()->user()->preferences['country_code'] ?? 'OTHER');
        $customers = CustMaster::orderBy('customer_name')->get(['customer_id', 'customer_number', 'customer_name']);

        $invoiceTotals = DB::table('invoice_line')
            ->join('invoice_master', 'invoice_master.invoice_id', '=', 'invoice_line.invoice_id')
            ->select('invoice_master.customer_number', 'invoice_master.customer_name',
                DB::raw('SUM(CAST(invoice_line.total AS DECIMAL(15,2))) as total'))
            ->groupBy('invoice_master.customer_number', 'invoice_master.customer_name')
            ->get();

        $paymentTotals = DB::table('payment_master')
            ->select('supplier_number', 'supplier_name',
                DB::raw('SUM(CAST(total AS DECIMAL(15,2))) as total'))
            ->where('payment_type', 'receipt')
            ->where(function ($query) {
                $query->whereNull('payment_status')
                    ->orWhereIn('payment_status', ['Completed', 'collected', 'Success', 'Paid']);
            })
            ->groupBy('supplier_number', 'supplier_name')
            ->get();

        $rows = [];
        $keys = [];

        $add = function (string $number, string $name, float $billed, float $collected) use (&$rows, &$keys) {
            $number = trim($number);
            $name = trim($name);
            $key = $number !== '' ? 'N:'.$number : 'M:'.$name;
            if (! isset($keys[$key])) {
                $keys[$key] = count($rows);
                $rows[] = [
                    'key' => $number !== '' ? $number : $name,
                    'number' => $number,
                    'name' => $name !== '' ? $name : ($number !== '' ? $number : 'Unnamed Customer'),
                    'billed' => 0.0,
                    'collected' => 0.0,
                    'pending' => 0.0,
                ];
            }
            $index = $keys[$key];
            $rows[$index]['billed'] = round($rows[$index]['billed'] + $billed, 2);
            $rows[$index]['collected'] = round($rows[$index]['collected'] + $collected, 2);
            $rows[$index]['pending'] = round(max(0, $rows[$index]['billed'] - $rows[$index]['collected']), 2);
        };

        foreach ($customers as $customer) {
            $add((string) $customer->customer_number, (string) $customer->customer_name, 0.0, 0.0);
        }
        foreach ($invoiceTotals as $inv) {
            $add((string) $inv->customer_number, (string) $inv->customer_name, (float) $inv->total, 0.0);
        }
        foreach ($paymentTotals as $pay) {
            $add((string) $pay->supplier_number, (string) $pay->supplier_name, 0.0, (float) $pay->total);
        }

        $rows = collect($rows)->filter(fn ($r) => $r['billed'] > 0 || $r['collected'] > 0)
            ->sortBy('name')
            ->values();

        $totals = [
            'billed' => round((float) $rows->sum('billed'), 2),
            'collected' => round((float) $rows->sum('collected'), 2),
            'pending' => round((float) $rows->sum('pending'), 2),
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $rows, 'totals' => $totals, 'fy' => $fy]);
        }

        return view('accounting.customer-balances', compact('rows', 'totals', 'fy'));
    }

    public function show(Request $request, string $customer)
    {
        $customer = urldecode($customer);
        $fy = \App\Support\CountryConfig::financialYearBounds(auth()->user()->preferences['country_code'] ?? 'OTHER');

        $invoices = InvoiceMaster::with('lines')
            ->where(function ($query) use ($customer) {
                $query->where('customer_number', $customer)->orWhere('customer_name', $customer);
            })
            ->get();

        $payments = PaymentMaster::where('payment_type', 'receipt')
            ->where(function ($query) use ($customer) {
                $query->where('supplier_number', $customer)->orWhere('supplier_name', $customer);
            })
            ->get();

        $invoiceNumbers = $invoices->pluck('invoice_number')->filter()->all();
        if ($invoiceNumbers !== []) {
            $payments = $payments->merge(
                PaymentMaster::where('payment_type', 'receipt')
                    ->whereIn('invoice_number', $invoiceNumbers)
                    ->get()
            )->unique('payment_id')->values();
        }

        $transactions = collect();
        foreach ($invoices as $invoice) {
            $transactions->push([
                'date' => (string) $invoice->invoice_date,
                'ref' => $invoice->invoice_number,
                'type' => 'Invoice',
                'description' => 'Sales invoice'.($invoice->soc_no ? ' (SOC '.$invoice->soc_no.')' : ''),
                'method' => '-',
                'reference' => '-',
                'status' => $invoice->paymentStatus(),
                'billed' => $invoice->computedTotal(),
                'collected' => 0.0,
            ]);
        }

        foreach ($payments as $payment) {
            $transactions->push([
                'date' => (string) $payment->payment_date,
                'ref' => $payment->payment_number,
                'type' => 'Payment',
                'description' => 'Payment against '.($payment->invoice_number ?: 'account'),
                'method' => (string) ($payment->payment_method ?: '-'),
                'reference' => $payment->referenceDetail() ?: '-',
                'status' => $payment->payment_status ?: 'Completed',
                'billed' => 0.0,
                'collected' => $payment->isCompleted() ? round((float) $payment->total, 2) : 0.0,
                'pending_amount' => $payment->isCompleted() ? 0.0 : round((float) $payment->total, 2),
            ]);
        }

        $transactions = $transactions->sortBy(fn ($r) => ($r['date'] ?? '').'|'.$r['ref'])->values();

        $running = 0.0;
        $transactions = $transactions->map(function ($row) use (&$running) {
            $running = round($running + $row['billed'] - $row['collected'], 2);
            $row['balance'] = $running;

            return $row;
        });

        $totals = [
            'billed' => round((float) $transactions->sum('billed'), 2),
            'collected' => round((float) $transactions->sum('collected'), 2),
            'pending' => round(max(0, $running), 2),
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $transactions, 'totals' => $totals, 'fy' => $fy]);
        }

        return view('accounting.customer-balance-detail', compact('customer', 'transactions', 'totals', 'fy'));
    }
}
