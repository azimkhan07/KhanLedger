@extends('layouts.app')
@section('title', 'Tax Report - KhanLedger')
@section('content')
<div class="page-header">
    <div class="row align-items-center"><div class="col"><h3 class="page-title">Tax Report</h3><small class="text-muted">Country-wise / rate-wise summary from sales invoices</small></div></div>
</div>
<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label">From</label><input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
        <div class="col-md-3"><label class="form-label">To</label><input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">Filter</button> <a href="{{ route('accounting.tax-report') }}" class="btn btn-sm btn-outline-secondary">Reset</a></div>
    </form>
</div></div>
<div class="row g-2 mb-3">
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Taxable Amount</div><h5 class="mb-0">{{ number_format($totals['taxable'],2) }}</h5></div></div></div>
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Tax Amount</div><h5 class="mb-0 text-primary">{{ number_format($totals['tax'],2) }}</h5></div></div></div>
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Gross Amount</div><h5 class="mb-0">{{ number_format($totals['gross'],2) }}</h5></div></div></div>
</div>
<div class="card"><div class="card-body"><div class="table-responsive">
    <table class="table table-sm table-hover mb-0">
        <thead class="thead-light"><tr><th>Country</th><th>Tax Type/Label</th><th>Rate %</th><th class="text-end">Invoices</th><th class="text-end">Taxable</th><th class="text-end">Tax</th><th class="text-end">Gross</th></tr></thead>
        <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r->country_name }} <small class="text-muted">({{ $r->country_code }})</small></td>
                    <td>{{ $r->tax_label }}</td>
                    <td>{{ number_format((float)$r->tax_rate,2) }}</td>
                    <td class="text-end">{{ $r->invoices }}</td>
                    <td class="text-end">{{ number_format((float)$r->taxable_amount,2) }}</td>
                    <td class="text-end">{{ number_format((float)$r->tax_amount,2) }}</td>
                    <td class="text-end">{{ number_format((float)$r->gross_amount,2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-state">No tax data found for selected period.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr class="fw-semibold"><td colspan="4" class="text-end">Total</td><td class="text-end">{{ number_format($totals['taxable'],2) }}</td><td class="text-end">{{ number_format($totals['tax'],2) }}</td><td class="text-end">{{ number_format($totals['gross'],2) }}</td></tr></tfoot>
    </table>
</div></div></div>
@endsection
