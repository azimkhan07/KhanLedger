@extends('layouts.app')
@section('title', 'Party Ledger - KhanLedger')
@section('content')
<div class="page-header">
    <div class="row align-items-center"><div class="col"><h3 class="page-title">Party / Customer Ledger</h3></div></div>
</div>
<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label">Type</label>
            <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="customer" {{ $type==='customer'?'selected':'' }}>Customer</option>
                <option value="supplier" {{ $type==='supplier'?'selected':'' }}>Supplier</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Party</label>
            <select name="party" class="form-select form-select-sm">
                <option value="">Select...</option>
                @if($type==='supplier')
                    @foreach($suppliers as $s)
                        <option value="{{ $s }}" {{ $party===$s?'selected':'' }}>{{ $s }}</option>
                    @endforeach
                @else
                    @foreach($customers as $c)
                        <option value="{{ $c->customer_name }}" {{ $party===$c->customer_name?'selected':'' }}>{{ $c->customer_name }} {{ $c->customer_number ? '(' . $c->customer_number . ')' : '' }}</option>
                    @endforeach
                @endif
            </select>
        </div>
        <div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm"></div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">View</button></div>
    </form>
</div></div>
<div class="row g-2 mb-3">
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Opening</div><h5 class="mb-0">{{ number_format($opening,2) }}</h5></div></div></div>
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Closing</div><h5 class="mb-0 {{ $closing>=0?'text-danger':'text-success' }}">{{ number_format(abs($closing),2) }} {{ $closing>=0?'Dr (Receivable)':'Cr (Advance)' }}</h5></div></div></div>
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Entries</div><h5 class="mb-0">{{ $rows->count() }}</h5></div></div></div>
</div>
<div class="card"><div class="card-body"><div class="table-responsive">
    <table class="table table-sm table-hover mb-0">
        <thead class="thead-light"><tr><th>Date</th><th>Ref</th><th>Description</th><th class="text-end">Debit</th><th class="text-end">Credit</th><th class="text-end">Balance</th></tr></thead>
        <tbody>
            <tr class="table-light"><td>{{ $from ?: '-' }}</td><td></td><td><em>Opening balance</em></td><td class="text-end">-</td><td class="text-end">-</td><td class="text-end">{{ number_format($opening,2) }}</td></tr>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r['date'] }}</td>
                    <td>{{ $r['ref'] }}</td>
                    <td>{{ $r['description'] }}</td>
                    <td class="text-end">{{ $r['debit']>0?number_format($r['debit'],2):'-' }}</td>
                    <td class="text-end">{{ $r['credit']>0?number_format($r['credit'],2):'-' }}</td>
                    <td class="text-end">{{ number_format($r['balance'],2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-state">Select a party to view ledger.</td></tr>
            @endforelse
        </tbody>
    </table>
</div></div></div>
@endsection
