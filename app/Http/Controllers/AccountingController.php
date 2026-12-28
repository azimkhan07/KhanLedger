<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\CustMaster;
use App\Models\InvoiceMaster;
use App\Models\PaymentMaster;
use App\Models\Voucher;
use App\Models\VoucherEntry;
use App\Services\AccountingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountingController extends Controller
{
    public function __construct(private AccountingService $accounting)
    {
    }

    public function accounts(Request $request)
    {
        $accounts = Account::withSum('entries as debit_total', 'debit')
            ->withSum('entries as credit_total', 'credit')
            ->orderBy('code')
            ->get()
            ->map(function ($a) {
                $open = (float) ($a->opening_balance ?? 0);
                $isDr = strtoupper((string) ($a->opening_balance_type ?? 'Dr')) === 'Dr';
                $a->debit_total = (float) ($a->debit_total ?? 0) + ($isDr ? $open : 0);
                $a->credit_total = (float) ($a->credit_total ?? 0) + (! $isDr ? $open : 0);
                return $a;
            });

        if ($request->expectsJson()) {
            return response()->json(['data' => $accounts]);
        }

        return view('accounting.accounts', compact('accounts'));
    }

    public function storeAccount(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:accounts,code'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:asset,liability,equity,income,expense'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'opening_balance_type' => ['nullable', 'in:Dr,Cr'],
            'org_id' => ['nullable', 'string', 'max:50'],
        ]);

        $account = Account::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
            'opening_balance' => $data['opening_balance'] ?? 0,
            'opening_balance_type' => $data['opening_balance_type'] ?? 'Dr',
            'is_system' => false,
            'status' => 'active',
            'org_id' => $data['org_id'] ?? '',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Account '.$account->code.' created.',
                'data' => $account,
            ], 201);
        }

        return back()->with('success', 'Account created.');
    }

    public function ledger(Request $request, string $id)
    {
        $account = Account::findOrFail($id);
        $range = \App\Support\CountryConfig::reportRange(
            auth()->user()->preferences['country_code'] ?? 'OTHER',
            $request->query('from'),
            $request->query('to')
        );
        $from = $range['from'];
        $to = $range['to'];
        $fy = $range['fy'];

        $base = VoucherEntry::with('voucher')
            ->where('voucher_entries.account_id', $account->id)
            ->join('vouchers', 'vouchers.id', '=', 'voucher_entries.voucher_id');

        $opening = (float) $account->openingSigned();
        if ($from) {
            $before = (clone $base)->whereDate('vouchers.voucher_date', '<', $from)->select('voucher_entries.*')->get();
            $opening += (float) $before->sum('debit') - (float) $before->sum('credit');
        }

        $entries = (clone $base)
            ->when($from, fn ($q) => $q->whereDate('vouchers.voucher_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('vouchers.voucher_date', '<=', $to))
            ->orderBy('vouchers.voucher_date')
            ->orderBy('vouchers.id')
            ->select('voucher_entries.*')
            ->get();

        $running = $opening;
        $entries->each(function ($entry) use (&$running) {
            $running += (float) $entry->debit - (float) $entry->credit;
            $entry->running_balance = round($running, 2);
        });

        $closing = round($running, 2);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $account,
                'entries' => $entries,
                'opening' => $opening,
                'closing' => $closing,
            ]);
        }

        return view('accounting.ledger', compact('account', 'entries', 'running', 'opening', 'closing', 'from', 'to', 'fy'));
    }

    public function vouchers(Request $request)
    {
        $query = trim((string) $request->query('q', ''));

        $vouchers = Voucher::with('creator')
            ->withCount('entries')
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('voucher_number', 'like', '%'.$query.'%')
                        ->orWhere('voucher_type', 'like', '%'.$query.'%')
                        ->orWhere('reference_no', 'like', '%'.$query.'%')
                        ->orWhere('narration', 'like', '%'.$query.'%');
                });
            })
            ->orderByDesc('voucher_date')
            ->orderByDesc('id')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['data' => $vouchers]);
        }

        return view('accounting.vouchers', compact('vouchers', 'query'));
    }

    public function createVoucher()
    {
        $accounts = Account::where('status', 'active')->orderBy('code')->get();
        $types = ['Sales', 'Purchase', 'Receipt', 'Payment', 'Contra', 'Journal'];

        return view('accounting.voucher-create', compact('accounts', 'types'));
    }

    public function storeVoucher(Request $request)
    {
        $data = $request->validate([
            'voucher_type' => ['required', 'in:Sales,Purchase,Receipt,Payment,Contra,Journal'],
            'voucher_date' => ['required', 'date'],
            'narration' => ['nullable', 'string', 'max:1000'],
            'org_id' => ['nullable', 'string', 'max:50'],
            'entries' => ['required', 'array', 'min:2'],
            'entries.*.account_id' => ['required', 'integer', 'exists:accounts,id'],
            'entries.*.debit' => ['nullable', 'numeric', 'min:0'],
            'entries.*.credit' => ['nullable', 'numeric', 'min:0'],
            'entries.*.narration' => ['nullable', 'string', 'max:1000'],
        ]);

        $voucher = $this->accounting->createVoucher([
            'voucher_type' => $data['voucher_type'],
            'voucher_date' => $data['voucher_date'],
            'narration' => $data['narration'] ?? '',
            'org_id' => $data['org_id'] ?? '',
            'created_by' => auth()->id(),
        ], $data['entries']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Voucher '.$voucher->voucher_number.' posted.',
                'data' => $voucher,
                'redirect' => route('accounting.vouchers.show', $voucher->id),
            ], 201);
        }

        return redirect()
            ->route('accounting.vouchers.show', $voucher->id)
            ->with('success', 'Voucher posted.');
    }

    public function showVoucher(Request $request, string $id)
    {
        $voucher = Voucher::with(['entries.account', 'creator'])->findOrFail($id);

        if ($request->expectsJson()) {
            return response()->json(['data' => $voucher]);
        }

        return view('accounting.voucher-show', compact('voucher'));
    }

    public function printVoucher(string $id)
    {
        $voucher = Voucher::with(['entries.account', 'creator'])->findOrFail($id);

        return view('accounting.voucher-print', compact('voucher'));
    }

    public function downloadVoucher(Request $request, string $id)
    {
        $voucher = Voucher::with(['entries.account', 'creator'])->findOrFail($id);

        if (strtolower((string) $request->query('format', 'csv')) === 'pdf') {
            return Pdf::loadView('accounting.voucher-print', [
                'voucher' => $voucher,
                'pdf' => true,
            ])->setPaper('a4')->download($voucher->voucher_number.'.pdf');
        }

        return response()->streamDownload(function () use ($voucher) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Voucher Number', $voucher->voucher_number]);
            fputcsv($handle, ['Voucher Type', $voucher->voucher_type]);
            fputcsv($handle, ['Date', optional($voucher->voucher_date)->format('Y-m-d')]);
            fputcsv($handle, ['Reference', $voucher->reference_no]);
            fputcsv($handle, ['Narration', $voucher->narration]);
            fputcsv($handle, []);
            fputcsv($handle, ['Account Code', 'Account Name', 'Debit', 'Credit', 'Narration']);

            foreach ($voucher->entries as $entry) {
                fputcsv($handle, [
                    $entry->account?->code,
                    $entry->account?->name,
                    number_format((float) $entry->debit, 2, '.', ''),
                    number_format((float) $entry->credit, 2, '.', ''),
                    $entry->narration,
                ]);
            }

            fclose($handle);
        }, $voucher->voucher_number.'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function auditVoucher(Request $request, string $id)
    {
        $voucher = Voucher::findOrFail($id);

        $this->accounting->sendForAudit($voucher, auth()->id());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Voucher '.$voucher->voucher_number.' sent for audit.',
                'data' => $voucher->fresh(),
            ]);
        }

        return back()->with('success', 'Voucher sent for audit.');
    }

    public function downloadAudit(Request $request)
    {
        $vouchers = Voucher::with(['entries.account', 'creator'])
            ->orderBy('voucher_date')
            ->orderBy('id')
            ->get();

        if (strtolower((string) $request->query('format', 'csv')) === 'pdf') {
            return Pdf::loadView('accounting.audit-pdf', [
                'vouchers' => $vouchers,
                'generatedAt' => now(),
            ])->setPaper('a4', 'landscape')->download('audit-vouchers-'.now()->format('Ymd-His').'.pdf');
        }

        return response()->streamDownload(function () use ($vouchers) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Voucher Number',
                'Type',
                'Date',
                'Reference',
                'Account Code',
                'Account Name',
                'Debit',
                'Credit',
                'Narration',
                'Audit Status',
                'Audit Sent At',
            ]);

            foreach ($vouchers as $voucher) {
                foreach ($voucher->entries as $entry) {
                    fputcsv($handle, [
                        $voucher->voucher_number,
                        $voucher->voucher_type,
                        optional($voucher->voucher_date)->format('Y-m-d'),
                        $voucher->reference_no,
                        $entry->account?->code,
                        $entry->account?->name,
                        number_format((float) $entry->debit, 2, '.', ''),
                        number_format((float) $entry->credit, 2, '.', ''),
                        $entry->narration ?: $voucher->narration,
                        $voucher->audit_status,
                        optional($voucher->audit_sent_at)->format('Y-m-d H:i'),
                    ]);
                }
            }

            fclose($handle);
        }, 'audit-vouchers-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function trialBalance(Request $request)
    {
        $accounts = Account::withSum('entries as debit_total', 'debit')
            ->withSum('entries as credit_total', 'credit')
            ->orderBy('code')
            ->get()
            ->map(function ($account) {
                $debit = (float) ($account->debit_total ?? 0) + ((strtoupper((string)($account->opening_balance_type ?? 'Dr')) === 'Dr') ? (float)($account->opening_balance ?? 0) : 0);
                $credit = (float) ($account->credit_total ?? 0) + ((strtoupper((string)($account->opening_balance_type ?? 'Dr')) === 'Cr') ? (float)($account->opening_balance ?? 0) : 0);
                $balance = round($debit - $credit, 2);

                $account->debit_total = $debit;
                $account->credit_total = $credit;
                $account->balance_debit = $balance > 0 ? $balance : 0.0;
                $account->balance_credit = $balance < 0 ? abs($balance) : 0.0;

                return $account;
            });

        $totals = [
            'debit' => round((float) $accounts->sum('debit_total'), 2),
            'credit' => round((float) $accounts->sum('credit_total'), 2),
            'balance_debit' => round((float) $accounts->sum('balance_debit'), 2),
            'balance_credit' => round((float) $accounts->sum('balance_credit'), 2),
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $accounts, 'totals' => $totals]);
        }

        return view('accounting.trial-balance', compact('accounts', 'totals'));
    }

    public function dayBook(Request $request)
    {
        $range = \App\Support\CountryConfig::reportRange(
            auth()->user()->preferences['country_code'] ?? 'OTHER',
            $request->query('from'),
            $request->query('to')
        );
        $from = $range['from'];
        $to = $range['to'];
        $fy = $range['fy'];

        $vouchers = Voucher::with('entries.account')
            ->when($from, fn ($query) => $query->whereDate('voucher_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('voucher_date', '<=', $to))
            ->orderBy('voucher_date')
            ->orderBy('id')
            ->get();

        $totals = [
            'debit' => round((float) $vouchers->sum(fn ($voucher) => $voucher->entries->sum('debit')), 2),
            'credit' => round((float) $vouchers->sum(fn ($voucher) => $voucher->entries->sum('credit')), 2),
        ];

        if ($request->expectsJson()) {
            return response()->json(['data' => $vouchers, 'totals' => $totals]);
        }

        return view('accounting.day-book', compact('vouchers', 'totals', 'from', 'to', 'fy'));
    }

    public function profitAndLoss(Request $request)
    {
        $range = \App\Support\CountryConfig::reportRange(
            auth()->user()->preferences['country_code'] ?? 'OTHER',
            $request->query('from'),
            $request->query('to')
        );
        $from = $range['from'];
        $to = $range['to'];
        $fy = $range['fy'];

        $accounts = Account::whereIn('type', ['income', 'expense'])
            ->withSum(['entries as debit_total' => function ($q) use ($from, $to) {
                $q->whereHas('voucher', function ($vq) use ($from, $to) {
                    $vq->when($from, fn ($x) => $x->whereDate('voucher_date', '>=', $from))
                       ->when($to, fn ($x) => $x->whereDate('voucher_date', '<=', $to));
                });
            }], 'debit')
            ->withSum(['entries as credit_total' => function ($q) use ($from, $to) {
                $q->whereHas('voucher', function ($vq) use ($from, $to) {
                    $vq->when($from, fn ($x) => $x->whereDate('voucher_date', '>=', $from))
                       ->when($to, fn ($x) => $x->whereDate('voucher_date', '<=', $to));
                });
            }], 'credit')
            ->orderBy('code')
            ->get();

        $income = $accounts->where('type', 'income')->map(function ($a) {
            $a->amount = round((float) $a->credit_total - (float) $a->debit_total, 2);
            return $a;
        });
        $expenses = $accounts->where('type', 'expense')->map(function ($a) {
            $a->amount = round((float) $a->debit_total - (float) $a->credit_total, 2);
            return $a;
        });

        $totalIncome = round((float) $income->sum('amount'), 2);
        $totalExpense = round((float) $expenses->sum('amount'), 2);
        $netProfit = round($totalIncome - $totalExpense, 2);

        if ($request->expectsJson()) {
            return response()->json(compact('income', 'expenses', 'totalIncome', 'totalExpense', 'netProfit'));
        }

        return view('accounting.profit-loss', compact('income', 'expenses', 'totalIncome', 'totalExpense', 'netProfit', 'from', 'to', 'fy'));
    }

    public function balanceSheet(Request $request)
    {
        $fy = \App\Support\CountryConfig::financialYearBounds(auth()->user()->preferences['country_code'] ?? 'OTHER');
        $asOf = $request->query('as_of');

        $accounts = Account::whereIn('type', ['asset', 'liability', 'equity', 'income', 'expense'])
            ->withSum(['entries as debit_total' => function ($q) use ($asOf) {
                $q->whereHas('voucher', fn ($vq) => $vq->when($asOf, fn ($x) => $x->whereDate('voucher_date', '<=', $asOf)));
            }], 'debit')
            ->withSum(['entries as credit_total' => function ($q) use ($asOf) {
                $q->whereHas('voucher', fn ($vq) => $vq->when($asOf, fn ($x) => $x->whereDate('voucher_date', '<=', $asOf)));
            }], 'credit')
            ->orderBy('code')
            ->get();

        $mapBalance = function ($a, $normalDebit) {
            $debit = (float) $a->debit_total + ((strtoupper((string)($a->opening_balance_type ?? 'Dr')) === 'Dr') ? (float)($a->opening_balance ?? 0) : 0);
            $credit = (float) $a->credit_total + ((strtoupper((string)($a->opening_balance_type ?? 'Dr')) === 'Cr') ? (float)($a->opening_balance ?? 0) : 0);
            $a->amount = round($normalDebit ? ($debit - $credit) : ($credit - $debit), 2);
            return $a;
        };

        $assets = $accounts->where('type', 'asset')->map(fn ($a) => $mapBalance($a, true));
        $liabilities = $accounts->where('type', 'liability')->map(fn ($a) => $mapBalance($a, false));
        $equity = $accounts->where('type', 'equity')->map(fn ($a) => $mapBalance($a, false));

        $incomeTotal = round((float) $accounts->where('type', 'income')->sum(fn ($a) => (float) $a->credit_total - (float) $a->debit_total), 2);
        $expenseTotal = round((float) $accounts->where('type', 'expense')->sum(fn ($a) => (float) $a->debit_total - (float) $a->credit_total), 2);
        $retainedEarnings = round($incomeTotal - $expenseTotal, 2);

        $totalAssets = round((float) $assets->sum('amount'), 2);
        $totalLiabilities = round((float) $liabilities->sum('amount'), 2);
        $totalEquity = round((float) $equity->sum('amount') + $retainedEarnings, 2);

        if ($request->expectsJson()) {
            return response()->json(compact('assets', 'liabilities', 'equity', 'retainedEarnings', 'totalAssets', 'totalLiabilities', 'totalEquity'));
        }

        return view('accounting.balance-sheet', compact('assets', 'liabilities', 'equity', 'retainedEarnings', 'totalAssets', 'totalLiabilities', 'totalEquity', 'asOf', 'fy'));
    }

    public function partyLedger(Request $request)
    {
        $type = $request->query('type', 'customer');
        $party = $request->query('party');
        $range = \App\Support\CountryConfig::reportRange(
            auth()->user()->preferences['country_code'] ?? 'OTHER',
            $request->query('from'),
            $request->query('to')
        );
        $from = $range['from'];
        $to = $range['to'];
        $fy = $range['fy'];

        $customers = CustMaster::orderBy('customer_name')->get(['customer_id', 'customer_name', 'customer_number']);
        $suppliers = PaymentMaster::query()
            ->select('supplier_name')
            ->whereNotNull('supplier_name')
            ->where('supplier_name', '!=', '')
            ->distinct()
            ->orderBy('supplier_name')
            ->pluck('supplier_name');

        $rows = collect();
        $opening = 0.0;
        $closing = 0.0;

        if ($type === 'supplier') {
            $paymentQuery = PaymentMaster::query()->when($party, fn ($q) => $q->where('supplier_name', $party));
            $billQuery = \App\Models\VendorBill::query()->when($party, fn ($q) => $q->where('supplier_name', $party));

            if ($party && $from) {
                $beforePay = (clone $paymentQuery)->whereDate('payment_date', '<', $from)->get();
                $beforeBills = (clone $billQuery)->whereDate('bill_date', '<', $from)->get();
                $opening = round((float) $beforeBills->sum('total') - (float) $beforePay->sum('total'), 2);
            }

            $payments = (clone $paymentQuery)->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))->get();
            $bills = (clone $billQuery)->when($from, fn ($q) => $q->whereDate('bill_date', '>=', $from))->when($to, fn ($q) => $q->whereDate('bill_date', '<=', $to))->get();
            $tx = collect();
            foreach ($bills as $b) {
                $tx->push(['date'=>optional($b->bill_date)->format('Y-m-d') ?? $b->bill_date,'ref'=>$b->bill_number ?: ('BILL-'.$b->id),'description'=>'Vendor bill','debit'=>0.0,'credit'=>round((float)($b->total ?? 0),2)]);
            }
            foreach ($payments as $p) {
                $tx->push(['date'=>$p->payment_date,'ref'=>$p->payment_number ?: ('PMT-'.$p->payment_id),'description'=>'Payment out'.($p->po_no ? ' for '.$p->po_no : ($p->invoice_number ? ' for '.$p->invoice_number : '')),'debit'=>round((float)($p->total ?? 0),2),'credit'=>0.0]);
            }
            $tx = $tx->sortBy(fn ($r) => ($r['date'] ?? '').'|'.($r['ref'] ?? ''))->values();
            $running = $opening;
            foreach ($tx as $r) { $running = round($running + $r['credit'] - $r['debit'], 2); $r['balance'] = $running; $rows->push($r); }
            $closing = round($running, 2);
        } else {
            $customer = $customers->firstWhere('customer_name', $party) ?: $customers->firstWhere('customer_number', $party);
            $customerName = $customer->customer_name ?? $party;
            $invoiceQuery = InvoiceMaster::query()->when($party, function ($q) use ($party, $customer) {
                $q->where('customer_name', $party);
                if ($customer && $customer->customer_number) $q->orWhere('customer_number', $customer->customer_number);
            });
            $invoiceIds = (clone $invoiceQuery)->pluck('invoice_id');
            $invoiceNumbers = (clone $invoiceQuery)->pluck('invoice_number')->filter();

            $paymentQuery = PaymentMaster::query()->where(function ($q) use ($party, $invoiceNumbers) {
                if ($party) $q->where('supplier_name', $party);
                if ($invoiceNumbers->isNotEmpty()) {
                    $party ? $q->orWhereIn('invoice_number', $invoiceNumbers) : $q->whereIn('invoice_number', $invoiceNumbers);
                }
            });

            $invoiceTotals = DB::table('invoice_line')
                ->select('invoice_id', DB::raw('SUM(CAST(total AS DECIMAL(15,2))) as total'))
                ->groupBy('invoice_id');

            $invoicesAll = (clone $invoiceQuery)->leftJoinSub($invoiceTotals, 'tot', fn ($j) => $j->on('tot.invoice_id', '=', 'invoice_master.invoice_id'))
                ->select('invoice_master.*', DB::raw('COALESCE(tot.total,0) as grand_total'))->get();
            $paymentsAll = (clone $paymentQuery)->get();

            if ($party && $from) {
                $invBefore = $invoicesAll->filter(fn ($i) => $i->invoice_date && $i->invoice_date < $from)->sum(fn ($i) => (float) $i->grand_total);
                $payBefore = $paymentsAll->filter(fn ($p) => $p->payment_date && $p->payment_date < $from)->sum(fn ($p) => (float) $p->total);
                $opening = round($invBefore - $payBefore, 2);
            }

            $tx = collect();
            foreach ($invoicesAll as $inv) {
                if ($from && $inv->invoice_date && $inv->invoice_date < $from) continue;
                if ($to && $inv->invoice_date && $inv->invoice_date > $to) continue;
                $tx->push([
                    'date' => $inv->invoice_date,
                    'ref' => $inv->invoice_number ?: ('INV-'.$inv->invoice_id),
                    'description' => 'Sales invoice',
                    'debit' => round((float) $inv->grand_total, 2),
                    'credit' => 0.0,
                ]);
            }
            foreach ($paymentsAll as $p) {
                if ($from && $p->payment_date && $p->payment_date < $from) continue;
                if ($to && $p->payment_date && $p->payment_date > $to) continue;
                $tx->push([
                    'date' => $p->payment_date,
                    'ref' => $p->payment_number ?: ('PMT-'.$p->payment_id),
                    'description' => 'Receipt'.($p->invoice_number ? ' for '.$p->invoice_number : ''),
                    'debit' => 0.0,
                    'credit' => round((float) ($p->total ?? 0), 2),
                ]);
            }
            $tx = $tx->sortBy(fn ($r) => ($r['date'] ?? '').'|'.($r['ref'] ?? ''))->values();
            $running = $opening;
            foreach ($tx as $r) {
                $running = round($running + $r['debit'] - $r['credit'], 2);
                $r['balance'] = $running;
                $rows->push($r);
            }
            $closing = round($running, 2);
            $party = $customerName ?: $party;
        }

        return view('accounting.party-ledger', compact('type', 'party', 'from', 'to', 'customers', 'suppliers', 'rows', 'opening', 'closing', 'fy'));
    }

    public function cashBook(Request $request)
    {
        $range = \App\Support\CountryConfig::reportRange(
            auth()->user()->preferences['country_code'] ?? 'OTHER',
            $request->query('from'),
            $request->query('to')
        );
        $from = $range['from'];
        $to = $range['to'];
        $fy = $range['fy'];

        $accounts = Account::where('status', 'active')
            ->where(function ($q) {
                $q->where('type', 'asset')
                  ->where(function ($q2) {
                      $q2->where('name', 'like', '%cash%')
                         ->orWhere('name', 'like', '%bank%')
                         ->orWhere('code', '1000');
                  });
            })
            ->orderBy('code')->get();

        $accountIds = $accounts->pluck('id');

        $opening = 0.0;
        foreach ($accounts as $a) {
            $open = (float) $a->openingSigned();
            if ($from) {
                $before = VoucherEntry::where('account_id', $a->id)
                    ->whereHas('voucher', fn ($vq) => $vq->whereDate('voucher_date', '<', $from))
                    ->selectRaw('COALESCE(SUM(debit),0) as d, COALESCE(SUM(credit),0) as c')->first();
                $open += (float) ($before->d ?? 0) - (float) ($before->c ?? 0);
            }
            $opening += $open;
        }

        $entries = VoucherEntry::with(['voucher', 'account'])
            ->whereIn('account_id', $accountIds)
            ->whereHas('voucher', function ($vq) use ($from, $to) {
                $vq->when($from, fn ($x) => $x->whereDate('voucher_date', '>=', $from))
                   ->when($to, fn ($x) => $x->whereDate('voucher_date', '<=', $to));
            })
            ->join('vouchers', 'vouchers.id', '=', 'voucher_entries.voucher_id')
            ->orderBy('vouchers.voucher_date')->orderBy('vouchers.id')
            ->select('voucher_entries.*')->get();

        $running = round($opening, 2);
        $entries->each(function ($e) use (&$running) {
            $running = round($running + (float) $e->debit - (float) $e->credit, 2);
            $e->running_balance = $running;
        });

        $totals = [
            'debit' => round((float) $entries->sum('debit'), 2),
            'credit' => round((float) $entries->sum('credit'), 2),
            'closing' => round($running, 2),
            'opening' => round($opening, 2),
        ];

        return view('accounting.cash-book', compact('accounts', 'entries', 'totals', 'from', 'to', 'fy'));
    }

    public function taxReport(Request $request)
    {
        $range = \App\Support\CountryConfig::reportRange(
            auth()->user()->preferences['country_code'] ?? 'OTHER',
            $request->query('from'),
            $request->query('to')
        );
        $from = $range['from'];
        $to = $range['to'];
        $fy = $range['fy'];

        $rows = DB::table('invoice_line')
            ->join('invoice_master', 'invoice_master.invoice_id', '=', 'invoice_line.invoice_id')
            ->when($from, fn ($q) => $q->whereDate('invoice_master.invoice_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('invoice_master.invoice_date', '<=', $to))
            ->selectRaw("COALESCE(NULLIF(invoice_master.country_code,''),'OTHER') as country_code")
            ->selectRaw("COALESCE(NULLIF(invoice_line.vat_rate,''),'0') as tax_rate")
            ->selectRaw("COUNT(DISTINCT invoice_master.invoice_id) as invoices")
            ->selectRaw("SUM(CAST(invoice_line.extended_price AS DECIMAL(15,2))) as taxable_amount")
            ->selectRaw("SUM(CAST(invoice_line.vat_amount AS DECIMAL(15,2))) as tax_amount")
            ->selectRaw("SUM(CAST(invoice_line.total AS DECIMAL(15,2))) as gross_amount")
            ->groupBy('country_code', 'tax_rate')
            ->orderBy('country_code')
            ->orderBy('tax_rate')
            ->get()
            ->map(function ($r) {
                $r->country_name = \App\Support\CountryConfig::get($r->country_code)['name'] ?? $r->country_code;
                $r->tax_label = \App\Support\CountryConfig::label($r->country_code, 'tax_rate_label');
                return $r;
            });

        $totals = [
            'taxable' => round((float) $rows->sum('taxable_amount'), 2),
            'tax' => round((float) $rows->sum('tax_amount'), 2),
            'gross' => round((float) $rows->sum('gross_amount'), 2),
        ];

        return view('accounting.tax-report', compact('rows', 'totals', 'from', 'to', 'fy'));
    }
}
