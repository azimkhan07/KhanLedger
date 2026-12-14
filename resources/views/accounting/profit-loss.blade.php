@extends('layouts.app')

@section('title', 'Profit & Loss - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col"><h3 class="page-title">Profit & Loss</h3></div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end mb-3">
                <div class="col-md-3"><label>From</label><input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label>To</label><input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
                <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Filter</button></div>
            </form>
            <div class="row">
                <div class="col-md-6">
                    <h6>Income</h6>
                    <table class="table table-sm"><thead><tr><th>Account</th><th class="text-end">Amount</th></tr></thead><tbody>
                        @forelse($income as $a)<tr><td>{{ $a->code }} - {{ $a->name }}</td><td class="text-end">{{ number_format($a->amount,2) }}</td></tr>
                        @empty<tr><td colspan="2" class="text-muted">No income entries.</td></tr>@endforelse
                    </tbody><tfoot><tr><th>Total Income</th><th class="text-end">{{ number_format($totalIncome,2) }}</th></tr></tfoot></table>
                </div>
                <div class="col-md-6">
                    <h6>Expenses</h6>
                    <table class="table table-sm"><thead><tr><th>Account</th><th class="text-end">Amount</th></tr></thead><tbody>
                        @forelse($expenses as $a)<tr><td>{{ $a->code }} - {{ $a->name }}</td><td class="text-end">{{ number_format($a->amount,2) }}</td></tr>
                        @empty<tr><td colspan="2" class="text-muted">No expense entries.</td></tr>@endforelse
                    </tbody><tfoot><tr><th>Total Expenses</th><th class="text-end">{{ number_format($totalExpense,2) }}</th></tr></tfoot></table>
                </div>
            </div>
            <div class="alert {{ $netProfit >= 0 ? 'alert-success' : 'alert-danger' }} mb-0">
                <strong>Net {{ $netProfit >= 0 ? 'Profit' : 'Loss' }}:</strong> {{ number_format(abs($netProfit),2) }}
            </div>
        </div>
    </div>
@endsection
