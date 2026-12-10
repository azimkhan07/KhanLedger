@extends('layouts.app')
@section('title', 'Cash / Bank Book - KhanLedger')
@section('content')
<div class="page-header">
    <div class="row align-items-center"><div class="col"><h3 class="page-title">Cash / Bank Book</h3></div></div>
</div>
<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">From</label><input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
        <div class="col-md-3"><label class="form-label">To</label><input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">Filter</button> <a href="{{ route('accounting.cash-book') }}" class="btn btn-sm btn-outline-secondary">Reset</a></div>
    </form>
    <div class="small text-muted mt-2">Accounts: {{ $accounts->map(fn($a)=>$a->code.' '.$a->name)->join(', ') ?: 'No cash/bank accounts found (create account with name containing Cash/Bank or code 1000).' }}</div>
</div></div>
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Opening</div><h5 class="mb-0">{{ number_format($totals['opening'],2) }}</h5></div></div></div>
    <div class="col-6 col-lg-3"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Receipts (Dr)</div><h5 class="mb-0 text-success">{{ number_format($totals['debit'],2) }}</h5></div></div></div>
    <div class="col-6 col-lg-3"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Payments (Cr)</div><h5 class="mb-0 text-danger">{{ number_format($totals['credit'],2) }}</h5></div></div></div>
    <div class="col-6 col-lg-3"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Closing</div><h5 class="mb-0 text-primary">{{ number_format($totals['closing'],2) }}</h5></div></div></div>
</div>
<div class="card"><div class="card-body"><div class="table-responsive">
    <table class="table table-sm table-hover mb-0">
        <thead class="thead-light"><tr><th>Date</th><th>Voucher</th><th>Account</th><th>Narration</th><th class="text-end">Receipt (Dr)</th><th class="text-end">Payment (Cr)</th><th class="text-end">Balance</th></tr></thead>
        <tbody>
            <tr class="table-light"><td>{{ $from ?: '-' }}</td><td>-</td><td>-</td><td><em>Opening balance</em></td><td class="text-end">-</td><td class="text-end">-</td><td class="text-end">{{ number_format($totals['opening'],2) }}</td></tr>
            @forelse($entries as $e)
                <tr>
                    <td>{{ optional($e->voucher?->voucher_date)->format('Y-m-d') }}</td>
                    <td><a href="{{ route('accounting.vouchers.show', $e->voucher_id) }}">{{ $e->voucher?->voucher_number }}</a></td>
                    <td>{{ $e->account?->name }}</td>
                    <td>{{ $e->narration ?: $e->voucher?->narration }}</td>
                    <td class="text-end">{{ $e->debit>0?number_format((float)$e->debit,2):'-' }}</td>
                    <td class="text-end">{{ $e->credit>0?number_format((float)$e->credit,2):'-' }}</td>
                    <td class="text-end">{{ number_format((float)$e->running_balance,2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-state">No cash/bank entries found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div></div></div>
@endsection
