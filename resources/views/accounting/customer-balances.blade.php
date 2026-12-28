@extends('layouts.app')

@section('title', 'Customer Balances - KhanLedger')

@section('content')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h3 class="page-title">Customer Balances</h3>
            <small class="text-muted">{{ $fy['short_label'] }} · {{ $fy['label'] }}</small>
        </div>
        <div class="col-auto">
            <a href="{{ route('accounting.customer-balances') }}" class="btn btn-sm btn-outline-secondary">Refresh</a>
        </div>
    </div>
</div>

<div class="row g-2 mb-3">
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Total Billed</div><h5 class="mb-0">{{ number_format($totals['billed'], 2) }}</h5></div></div></div>
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Total Collected (Completed)</div><h5 class="mb-0 text-success">{{ number_format($totals['collected'], 2) }}</h5></div></div></div>
    <div class="col-md-4"><div class="card mb-0"><div class="card-body py-2 px-3"><div class="text-muted small">Total Pending</div><h5 class="mb-0 text-danger">{{ number_format($totals['pending'], 2) }}</h5></div></div></div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Customer No.</th>
                        <th>Customer Name</th>
                        <th class="text-end">Total Billed</th>
                        <th class="text-end">Total Collected</th>
                        <th class="text-end">Pending</th>
                        <th>Status</th>
                        <th class="text-end">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row['number'] ?: '-' }}</td>
                            <td><a href="{{ route('accounting.customer-balances.show', ['customer' => $row['key']]) }}">{{ $row['name'] }}</a></td>
                            <td class="text-end">{{ number_format($row['billed'], 2) }}</td>
                            <td class="text-end text-success">{{ number_format($row['collected'], 2) }}</td>
                            <td class="text-end text-danger">{{ number_format($row['pending'], 2) }}</td>
                            <td>
                                <span class="badge {{ $row['pending'] <= 0 ? 'bg-success-light' : 'bg-warning-light' }}">
                                    {{ $row['pending'] <= 0 ? 'Completed' : 'Pending' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('accounting.customer-balances.show', ['customer' => $row['key']]) }}"
                                    class="btn btn-sm btn-outline-primary">Date-wise Hisab</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">No customer balances yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
