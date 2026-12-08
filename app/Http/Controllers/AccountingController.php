<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Voucher;
use App\Models\VoucherEntry;
use App\Services\AccountingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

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
        $from = $request->query('from');
        $to = $request->query('to');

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

        return view('accounting.ledger', compact('account', 'entries', 'running', 'opening', 'closing', 'from', 'to'));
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
        $from = $request->query('from');
        $to = $request->query('to');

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

        return view('accounting.day-book', compact('vouchers', 'totals', 'from', 'to'));
    }

    public function profitAndLoss(Request $request)
    {
        $from = $request->query('from');
        $to = $request->query('to');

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

        return view('accounting.profit-loss', compact('income', 'expenses', 'totalIncome', 'totalExpense', 'netProfit', 'from', 'to'));
    }

    public function balanceSheet(Request $request)
    {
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

        return view('accounting.balance-sheet', compact('assets', 'liabilities', 'equity', 'retainedEarnings', 'totalAssets', 'totalLiabilities', 'totalEquity', 'asOf'));
    }
}
