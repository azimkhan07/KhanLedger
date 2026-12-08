@extends('layouts.app')

@section('title', 'Ledger - KhanLedger')

@php
    $debitTotal = (float) $entries->sum('debit');
    $creditTotal = (float) $entries->sum('credit');
    $opening = (float) ($opening ?? $account->openingSigned());
    $closing = (float) ($closing ?? ($opening + $debitTotal - $creditTotal));
@endphp

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">{{ $account->name }}</h3>
                <small class="text-muted">{{ $account->code }} · {{ \App\Models\Account::TYPES[$account->type] ?? $account->type }}</small>
            </div>
            <div class="col-auto">
                <a href="{{ route('accounting.accounts') }}" class="btn btn-sm btn-outline-secondary">Back to Accounts</a>
            </div>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card mb-0"><div class="card-body py-2 px-3">
                <div class="text-muted small">Opening</div>
                <h5 class="mb-0">{{ number_format(abs($opening), 2) }} {{ $opening >= 0 ? 'Dr' : 'Cr' }}</h5>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mb-0"><div class="card-body py-2 px-3">
                <div class="text-muted small">Debit</div>
                <h5 class="mb-0">{{ number_format($debitTotal, 2) }}</h5>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mb-0"><div class="card-body py-2 px-3">
                <div class="text-muted small">Credit</div>
                <h5 class="mb-0">{{ number_format($creditTotal, 2) }}</h5>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mb-0"><div class="card-body py-2 px-3">
                <div class="text-muted small">Closing Balance</div>
                <h5 class="mb-0 text-primary">{{ number_format(abs($closing), 2) }} {{ $closing >= 0 ? 'Dr' : 'Cr' }}</h5>
            </div></div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Date</th>
                            <th>Voucher</th>
                            <th>Type</th>
                            <th>Narration</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Credit</th>
                            <th class="text-end">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($entries as $entry)
                            <tr>
                                <td>{{ optional($entry->voucher?->voucher_date)->format('Y-m-d') }}</td>
                                <td>
                                    <a href="{{ route('accounting.vouchers.show', $entry->voucher_id) }}">
                                        {{ $entry->voucher?->voucher_number }}
                                    </a>
                                </td>
                                <td>{{ $entry->voucher?->voucher_type }}</td>
                                <td>{{ $entry->narration ?: $entry->voucher?->narration }}</td>
                                <td class="text-end">{{ $entry->debit > 0 ? number_format((float) $entry->debit, 2) : '-' }}</td>
                                <td class="text-end">{{ $entry->credit > 0 ? number_format((float) $entry->credit, 2) : '-' }}</td>
                                <td class="text-end">
                                    {{ number_format(abs((float) $entry->running_balance), 2) }}
                                    {{ $entry->running_balance >= 0 ? 'Dr' : 'Cr' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty-state">No ledger entries found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
