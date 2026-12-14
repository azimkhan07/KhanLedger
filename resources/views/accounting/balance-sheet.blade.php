@extends('layouts.app')

@section('title', 'Balance Sheet - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col"><h3 class="page-title">Balance Sheet</h3></div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end mb-3">
                <div class="col-md-3"><label>As of</label><input type="date" name="as_of" value="{{ $asOf }}" class="form-control form-control-sm"></div>
                <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Filter</button></div>
            </form>
            <div class="row">
                <div class="col-md-6">
                    <h6>Assets</h6>
                    <table class="table table-sm"><thead><tr><th>Account</th><th class="text-end">Amount</th></tr></thead><tbody>
                        @forelse($assets as $a)<tr><td>{{ $a->code }} - {{ $a->name }}</td><td class="text-end">{{ number_format($a->amount,2) }}</td></tr>
                        @empty<tr><td colspan="2" class="text-muted">No asset balances.</td></tr>@endforelse
                    </tbody><tfoot><tr><th>Total Assets</th><th class="text-end">{{ number_format($totalAssets,2) }}</th></tr></tfoot></table>
                </div>
                <div class="col-md-6">
                    <h6>Liabilities</h6>
                    <table class="table table-sm mb-3"><thead><tr><th>Account</th><th class="text-end">Amount</th></tr></thead><tbody>
                        @forelse($liabilities as $a)<tr><td>{{ $a->code }} - {{ $a->name }}</td><td class="text-end">{{ number_format($a->amount,2) }}</td></tr>
                        @empty<tr><td colspan="2" class="text-muted">No liability balances.</td></tr>@endforelse
                    </tbody><tfoot><tr><th>Total Liabilities</th><th class="text-end">{{ number_format($totalLiabilities,2) }}</th></tr></tfoot></table>

                    <h6>Equity</h6>
                    <table class="table table-sm"><thead><tr><th>Account</th><th class="text-end">Amount</th></tr></thead><tbody>
                        @forelse($equity as $a)<tr><td>{{ $a->code }} - {{ $a->name }}</td><td class="text-end">{{ number_format($a->amount,2) }}</td></tr>
                        @empty @endforelse
                        <tr><td>Retained Earnings (Current P&L)</td><td class="text-end">{{ number_format($retainedEarnings,2) }}</td></tr>
                    </tbody><tfoot><tr><th>Total Equity</th><th class="text-end">{{ number_format($totalEquity,2) }}</th></tr></tfoot></table>
                </div>
            </div>
            <div class="alert {{ abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.01 ? 'alert-success' : 'alert-warning' }} mb-0">
                <strong>Assets:</strong> {{ number_format($totalAssets,2) }} &nbsp; | &nbsp;
                <strong>Liabilities + Equity:</strong> {{ number_format($totalLiabilities + $totalEquity,2) }}
            </div>
        </div>
    </div>
@endsection
