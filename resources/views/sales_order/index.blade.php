@extends('layouts.app')

@section('title', 'Sales Order List - KhanLedger')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables/datatables.min.css') }}" />
    <style>
        .status-select {
            min-width: 120px;
        }
    </style>
@endpush

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Sales Orders</h3>
            </div>
            <div class="col-auto">
                <a href="{{ route('sales-order.create') }}" class="btn btn-sm btn-primary me-1">
                    <i class="fas fa-plus"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="card card-table">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-center table-hover datatable">
                            <thead class="thead-light">
                                <tr>
                                    <th>#</th>
                                    <th>SOC No.</th>
                                    <th>Customer No.</th>
                                    <th>Customer Name</th>
                                    <th>Order Date</th>
                                    <th>Status</th>
                                    <th>Invoice</th>
                                    <th>Currency</th>
                                    <th>Total Amount</th>
                                    <th>Tax Amount</th>
                                    <th>Total</th>
                                    <th>Org ID</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $order->soc_number }}</td>
                                        <td>{{ $order->customer_number }}</td>
                                        <td>
                                            <a href="{{ route('sales-order.show', $order->soc_header_id) }}">
                                                {{ $order->customer_name }}
                                            </a>
                                        </td>
                                        <td>{{ $order->order_date }}</td>
                                        <td>
                                            @php
                                                $currentStatus = $order->status ?: 'Pending';
                                                $status = strtolower((string) $currentStatus);
                                                $isCancelled = in_array($status, ['cancelled', 'canceled'], true);
                                                $rowStatuses = $statuses;
                                                if (! $isCancelled && ! in_array($currentStatus, $rowStatuses, true)) {
                                                    $rowStatuses[] = $currentStatus;
                                                }
                                            @endphp
                                            @if ($isCancelled)
                                                <span class="badge badge-soft-danger">{{ $currentStatus }}</span>
                                            @else
                                                <select class="form-select form-select-sm status-select"
                                                    data-url="{{ route('api.sales-orders.status', $order->soc_header_id) }}"
                                                    data-previous="{{ $currentStatus }}">
                                                    @foreach ($rowStatuses as $rowStatus)
                                                        <option value="{{ $rowStatus }}"
                                                            @selected($currentStatus === $rowStatus)>{{ $rowStatus }}</option>
                                                    @endforeach
                                                </select>
                                            @endif
                                        </td>
                                        <td class="invoice-cell">
                                            @if ($order->invoice)
                                                <a href="{{ route('invoice.show', $order->invoice->invoice_id) }}"
                                                    class="btn btn-sm btn-outline-success">
                                                    {{ $order->invoice->invoice_number }}
                                                </a>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>{{ $order->currency }}</td>
                                        <td>{{ $order->total_amount }}</td>
                                        <td>{{ $order->tax_amount }}</td>
                                        <td>{{ $order->total }}</td>
                                        <td>{{ $order->org_id }}</td>
                                        <td class="table-actions">
                                            <a href="{{ route('sales-order.show', $order->soc_header_id) }}"
                                                class="btn btn-sm btn-outline-primary" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/plugins/datatables/datatables.min.js') }}"></script>
    <script>
        $(function() {
            $('.datatable').DataTable();

            $(document).on('change', '.status-select', function() {
                const $select = $(this);
                const previous = $select.data('previous');
                const status = $select.val();
                const $invoiceCell = $select.closest('tr').find('.invoice-cell');

                $select.prop('disabled', true);

                window.axios.post($select.data('url'), { status: status })
                    .then(function(response) {
                        $select.data('previous', status);
                        window.notify('success', response.data.message);

                        if (response.data.invoice) {
                            $invoiceCell.html(
                                `<a href="${response.data.invoice_url}" class="btn btn-sm btn-outline-success">${window.escapeHtml(response.data.invoice.invoice_number)}</a>`
                            );
                        }
                    })
                    .catch(function(error) {
                        $select.val(previous);
                        window.notify('error', window.formErrorMessage(error));
                    })
                    .finally(function() {
                        $select.prop('disabled', false);
                    });
            });
        });
    </script>
@endpush
