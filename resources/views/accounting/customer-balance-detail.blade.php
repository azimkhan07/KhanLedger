@extends('layouts.app')

@section('title', 'Customer Payment Details - KhanLedger')

@section('content')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h3 class="page-title">{{ $customer }} — Date-wise Hisab</h3>
            <small class="text-muted">{{ $fy['short_label'] }} · {{ $fy['label'] }}</small>
        </div>
        <div class="col-auto">
            <a href="{{ route('accounting.customer-balances') }}" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-angle-double-left"></i> Back
            </a>
            <a href="{{ route('accounting.party-ledger', ['type' => 'customer', 'party' => $customer]) }}"
                class="btn btn-sm btn-outline-primary">Party Ledger</a>
        </div>
    </div>
</div>

<div class="row g-2 mb-3">
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Total Billed</div><h5 class="mb-0">{{ number_format($totals['billed'], 2) }}</h5></div></div></div>
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Total Collected</div><h5 class="mb-0 text-success">{{ number_format($totals['collected'], 2) }}</h5></div></div></div>
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Pending Balance</div><h5 class="mb-0 text-danger">{{ number_format($totals['pending'], 2) }}</h5></div></div></div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Date</th>
                        <th>Ref</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Method</th>
                        <th>UTR / Txn ID</th>
                        <th>Status</th>
                        <th class="text-end">Billed</th>
                        <th class="text-end">Collected</th>
                        <th class="text-end">Running Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $row)
                        <tr>
                            <td>{{ $row['date'] ?: '-' }}</td>
                            <td>{{ $row['ref'] }}</td>
                            <td>{{ $row['type'] }}</td>
                            <td>{{ $row['description'] }}</td>
                            <td>{{ $row['method'] }}</td>
                            <td>{{ $row['reference'] }}</td>
                            <td><span class="badge {{ in_array(strtolower((string) $row['status']), ['paid', 'completed'], true) ? 'bg-success-light' : 'bg-warning-light' }}">{{ $row['status'] }}</span></td>
                            <td class="text-end">{{ $row['billed'] > 0 ? number_format($row['billed'], 2) : '-' }}</td>
                            <td class="text-end text-success">{{ $row['collected'] > 0 ? number_format($row['collected'], 2) : '-' }}</td>
                            <td class="text-end">{{ number_format($row['balance'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="empty-state">No invoices or payments found for this customer.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
