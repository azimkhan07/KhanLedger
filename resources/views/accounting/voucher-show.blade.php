@extends('layouts.app')

@section('title', 'Voucher - KhanLedger')

@php
    $debitTotal = (float) $voucher->entries->sum('debit');
    $creditTotal = (float) $voucher->entries->sum('credit');
@endphp

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">{{ $voucher->voucher_number }}</h3>
                <small class="text-muted">{{ $voucher->voucher_type }} · {{ optional($voucher->voucher_date)->format('Y-m-d') }}</small>
            </div>
            <div class="col-auto">
                <a href="{{ route('accounting.vouchers') }}" class="btn btn-sm btn-outline-secondary me-1">Back</a>
                <a href="{{ route('accounting.vouchers.print', $voucher->id) }}" target="_blank"
                    class="btn btn-sm btn-outline-secondary me-1">
                    <i class="fas fa-print"></i> Print
                </a>
                <div class="btn btn-sm-group me-1">
                    <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-download"></i> Download
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item"
                                href="{{ route('accounting.vouchers.download', ['id' => $voucher->id, 'format' => 'csv']) }}">
                                <i class="fas fa-file-csv me-1"></i> CSV
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item"
                                href="{{ route('accounting.vouchers.download', ['id' => $voucher->id, 'format' => 'pdf']) }}">
                                <i class="fas fa-file-pdf me-1"></i> PDF
                            </a>
                        </li>
                    </ul>
                </div>
                @if ($voucher->audit_status !== 'sent')
                    <button type="button" class="btn btn-sm btn-warning" id="send-audit"
                        data-url="{{ route('accounting.vouchers.audit', $voucher->id) }}">
                        <i class="fas fa-paper-plane"></i> Send for Audit
                    </button>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Voucher Entries</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Account</th>
                                    <th>Narration</th>
                                    <th class="text-end">Debit</th>
                                    <th class="text-end">Credit</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($voucher->entries as $entry)
                                    <tr>
                                        <td>
                                            <strong>{{ $entry->account?->code }}</strong>
                                            <div class="small text-muted">{{ $entry->account?->name }}</div>
                                        </td>
                                        <td>{{ $entry->narration }}</td>
                                        <td class="text-end">{{ $entry->debit > 0 ? number_format((float) $entry->debit, 2) : '-' }}</td>
                                        <td class="text-end">{{ $entry->credit > 0 ? number_format((float) $entry->credit, 2) : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="fw-semibold">
                                    <td colspan="2" class="text-end">Total</td>
                                    <td class="text-end">{{ number_format($debitTotal, 2) }}</td>
                                    <td class="text-end">{{ number_format($creditTotal, 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Summary</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-muted">Reference</span>
                        <strong>{{ $voucher->reference_no ?: '-' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-muted">Amount</span>
                        <strong>{{ number_format((float) $voucher->total_amount, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-muted">Audit Status</span>
                        <span class="badge {{ $voucher->audit_status === 'sent' ? 'badge-soft-success' : 'badge-soft-warning' }}"
                            id="audit-status">
                            {{ $voucher->audit_status === 'sent' ? 'Sent' : 'Pending' }}
                        </span>
                    </div>
                    @if ($voucher->audit_sent_at)
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted">Sent At</span>
                            <strong>{{ $voucher->audit_sent_at->format('Y-m-d H:i') }}</strong>
                        </div>
                    @endif
                    <hr>
                    <div class="small text-muted">{{ $voucher->narration }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            $('#send-audit').on('click', function() {
                const $button = $(this);
                $button.prop('disabled', true);

                window.axios.post($button.data('url'))
                    .then(function(response) {
                        window.notify('success', response.data.message);
                        $('#audit-status')
                            .removeClass('badge-soft-warning')
                            .addClass('badge-soft-success')
                            .text('Sent');
                        $button.remove();
                    })
                    .catch(function(error) {
                        window.notify('error', window.formErrorMessage(error));
                    })
                    .finally(function() {
                        $button.prop('disabled', false);
                    });
            });
        });
    </script>
@endpush
