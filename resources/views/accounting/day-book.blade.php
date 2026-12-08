@extends('layouts.app')

@section('title', 'Day Book - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Day Book</h3>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">From</label>
                    <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label">To</label>
                    <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm">
                </div>
                <div class="col-auto">
                    <button class="btn btn-sm btn-primary">Filter</button>
                    <a href="{{ route('accounting.day-book') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Date</th>
                            <th>Voucher</th>
                            <th>Type</th>
                            <th>Account</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Credit</th>
                            <th>Narration</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vouchers as $voucher)
                            @foreach ($voucher->entries as $entry)
                                <tr>
                                    <td>{{ optional($voucher->voucher_date)->format('Y-m-d') }}</td>
                                    <td><a href="{{ route('accounting.vouchers.show', $voucher->id) }}">{{ $voucher->voucher_number }}</a></td>
                                    <td>{{ $voucher->voucher_type }}</td>
                                    <td>{{ $entry->account?->code }} - {{ $entry->account?->name }}</td>
                                    <td class="text-end">{{ $entry->debit > 0 ? number_format((float) $entry->debit, 2) : '-' }}</td>
                                    <td class="text-end">{{ $entry->credit > 0 ? number_format((float) $entry->credit, 2) : '-' }}</td>
                                    <td>{{ $entry->narration ?: $voucher->narration }}</td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="7" class="empty-state">No entries found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="fw-semibold">
                            <td colspan="4" class="text-end">Total</td>
                            <td class="text-end">{{ number_format((float) $totals['debit'], 2) }}</td>
                            <td class="text-end">{{ number_format((float) $totals['credit'], 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection