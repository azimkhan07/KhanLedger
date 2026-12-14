@extends('layouts.app')

@section('title', 'Vouchers - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Vouchers</h3>
            </div>
            <div class="col-auto">
                <div class="btn btn-sm-group me-1">
                    <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-download"></i> Audit Download
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="{{ route('accounting.audit.download', ['format' => 'csv']) }}">
                                <i class="fas fa-file-csv me-1"></i> CSV
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('accounting.audit.download', ['format' => 'pdf']) }}">
                                <i class="fas fa-file-pdf me-1"></i> PDF
                            </a>
                        </li>
                    </ul>
                </div>
                <a href="{{ route('accounting.accounts') }}" class="btn btn-sm btn-outline-secondary me-1">Accounts</a>
                <a href="{{ route('accounting.vouchers.create') }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i> New Voucher
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('accounting.vouchers') }}" class="d-flex gap-2 mb-3">
                <input type="search" name="q" value="{{ $query }}" class="form-control form-control-sm"
                    placeholder="Search voucher number, type, reference or narration..." style="max-width: 340px;">
                <button type="submit" class="btn btn-sm btn-outline-primary">Search</button>
                @if ($query !== '')
                    <a href="{{ route('accounting.vouchers') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Date</th>
                            <th>Voucher No.</th>
                            <th>Type</th>
                            <th>Reference</th>
                            <th>Narration</th>
                            <th class="text-end">Amount</th>
                            <th>Audit</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vouchers as $voucher)
                            <tr>
                                <td>{{ optional($voucher->voucher_date)->format('Y-m-d') }}</td>
                                <td>
                                    <a href="{{ route('accounting.vouchers.show', $voucher->id) }}">
                                        {{ $voucher->voucher_number }}
                                    </a>
                                </td>
                                <td><span class="badge badge-soft-info">{{ $voucher->voucher_type }}</span></td>
                                <td>{{ $voucher->reference_no ?: '-' }}</td>
                                <td class="text-truncate" style="max-width: 260px;">{{ $voucher->narration }}</td>
                                <td class="text-end">{{ number_format((float) $voucher->total_amount, 2) }}</td>
                                <td class="audit-cell">
                                    @if ($voucher->audit_status === 'sent')
                                        <span class="badge badge-soft-success">Sent</span>
                                    @else
                                        <span class="badge badge-soft-warning">Pending</span>
                                    @endif
                                </td>
                                <td class="table-actions text-nowrap">
                                    <a href="{{ route('accounting.vouchers.print', $voucher->id) }}" target="_blank"
                                        class="btn btn-sm btn-outline-secondary" title="Print">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    <div class="btn btn-sm-group" role="group" aria-label="Download voucher">
                                        <a href="{{ route('accounting.vouchers.download', ['id' => $voucher->id, 'format' => 'csv']) }}"
                                            class="btn btn-sm btn-outline-primary" title="Download CSV">
                                            <i class="fas fa-file-csv"></i> CSV
                                        </a>
                                        <a href="{{ route('accounting.vouchers.download', ['id' => $voucher->id, 'format' => 'pdf']) }}"
                                            class="btn btn-sm btn-outline-danger" title="Download PDF">
                                            <i class="fas fa-file-pdf"></i> PDF
                                        </a>
                                    </div>
                                    @if ($voucher->audit_status !== 'sent')
                                        <button type="button" class="btn btn-sm btn-outline-warning send-audit"
                                            data-url="{{ route('accounting.vouchers.audit', $voucher->id) }}">
                                            Audit
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="empty-state">No vouchers found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            $(document).on('click', '.send-audit', function() {
                const $button = $(this);
                const $cell = $button.closest('tr').find('.audit-cell');

                $button.prop('disabled', true);

                window.axios.post($button.data('url'))
                    .then(function(response) {
                        window.notify('success', response.data.message);
                        $cell.html('<span class="badge badge-soft-success">Sent</span>');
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
