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
            ->get();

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
            'org_id' => ['nullable', 'string', 'max:50'],
        ]);

        $account = Account::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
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

        $entries = VoucherEntry::with('voucher')
            ->where('voucher_entries.account_id', $account->id)
            ->join('vouchers', 'vouchers.id', '=', 'voucher_entries.voucher_id')
            ->orderBy('vouchers.voucher_date')
            ->orderBy('vouchers.id')
            ->select('voucher_entries.*')
            ->get();

        $running = 0;
        $entries->each(function ($entry) use (&$running) {
            $running += (float) $entry->debit - (float) $entry->credit;
            $entry->running_balance = round($running, 2);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $account,
                'entries' => $entries,
            ]);
        }

        return view('accounting.ledger', compact('account', 'entries', 'running'));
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
                $debit = (float) ($account->debit_total ?? 0);
                $credit = (float) ($account->credit_total ?? 0);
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
}
