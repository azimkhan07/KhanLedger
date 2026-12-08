@extends('layouts.app')

@section('title', 'Trial Balance - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Trial Balance</h3>
            </div>
            <div class="col-auto">
                <a href="{{ route('accounting.accounts') }}" class="btn btn-sm btn-outline-secondary">Accounts</a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Code</th>
                            <th>Account</th>
                            <th class="text-end">Debit Total</th>
                            <th class="text-end">Credit Total</th>
                            <th class="text-end">Balance Dr</th>
                            <th class="text-end">Balance Cr</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($accounts as $account)
                            <tr>
                                <td>{{ $account->code }}</td>
                                <td>{{ $account->name }}</td>
                                <td class="text-end">{{ number_format((float) $account->debit_total, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $account->credit_total, 2) }}</td>
                                <td class="text-end">{{ $account->balance_debit > 0 ? number_format((float) $account->balance_debit, 2) : '-' }}</td>
                                <td class="text-end">{{ $account->balance_credit > 0 ? number_format((float) $account->balance_credit, 2) : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state">No accounts found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="fw-semibold">
                            <td colspan="2" class="text-end">Total</td>
                            <td class="text-end">{{ number_format((float) $totals['debit'], 2) }}</td>
                            <td class="text-end">{{ number_format((float) $totals['credit'], 2) }}</td>
                            <td class="text-end">{{ number_format((float) $totals['balance_debit'], 2) }}</td>
                            <td class="text-end">{{ number_format((float) $totals['balance_credit'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection