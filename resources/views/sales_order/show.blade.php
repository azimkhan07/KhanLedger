@extends('layouts.app')

@section('title', 'Sales Order Details - KhanLedger')

@php
    $isCancelled = $order->canceled_at || in_array(strtolower((string) $order->status), ['cancelled', 'canceled'], true);
@endphp

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Sales Order {{ $order->soc_number }}</h3>
            </div>
            <div class="col-auto">
                <a href="{{ route('sales-order.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fa fa-angle-double-left"></i>
                </a>
                @if (!$isCancelled && strcasecmp((string) $order->status, 'Pending') === 0)
                    <button type="button" class="btn btn-sm btn-success" id="confirm-order-button">
                        <i class="fas fa-check"></i> Confirm &amp; Generate Invoice
                    </button>
                @endif
                @if ($order->invoice)
                    <a href="{{ route('invoice.show', $order->invoice->invoice_id) }}" class="btn btn-sm btn-outline-success">
                        <i class="fas fa-filKhanLedger"></i> {{ $order->invoice->invoice_number }}
                    </a>
                @endif
                @if (!$isCancelled)
                    <button type="button" class="btn btn-sm btn-outline-danger" id="cancel-order-button">
                        <i class="fas fa-ban"></i> Cancel Order
                    </button>
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title">Order Details</h5>
                    <span id="order-status" class="badge {{ $isCancelled ? 'badge-soft-danger' : 'badge-soft-success' }}">
                        {{ $isCancelled ? 'Cancelled' : ($order->status ?: 'Pending') }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>SOC Number</label>
                                <input type="text" class="form-control form-control-sm" value="{{ $order->soc_number }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Order Date</label>
                                <input type="text" class="form-control form-control-sm" value="{{ $order->order_date }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Customer PO</label>
                                <input type="text" class="form-control form-control-sm" value="{{ $order->customer_po }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Customer</label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $order->customer_name }} ({{ $order->customer_number }})" readonly>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Customer Site</label>
                                <input type="text" class="form-control form-control-sm" value="{{ $order->customer_site_name }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Sale Person</label>
                                <input type="text" class="form-control form-control-sm" value="{{ $order->sale_person }}" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive mt-2">
                        <table class="table table-sm table-bordered">
                            <thead class="alert-secondary">
                                <tr>
                                    <th>Item</th>
                                    <th>Description</th>
                                    <th>Qty</th>
                                    <th>UOM</th>
                                    <th>Unit Price</th>
                                    <th>Tax</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($order->lines as $line)
                                    <tr>
                                        <td>{{ $line->item_code }}</td>
                                        <td>{{ $line->item_description }}</td>
                                        <td>{{ $line->quantity }}</td>
                                        <td>{{ $line->uom }}</td>
                                        <td>{{ $line->unit_price }}</td>
                                        <td>{{ $line->line_tax }}</td>
                                        <td>{{ $line->line_total }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center">No lines found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">Summary</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Amount</span>
                        <strong>{{ $order->total_amount }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Tax</span>
                        <strong>{{ $order->tax_amount }}</strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Grand Total</span>
                        <strong class="text-primary">{{ $order->total }}</strong>
                    </div>
                    @if ($order->canceled_at)
                        <hr>
                        <div class="small text-danger">
                            Cancelled at {{ $order->canceled_at->format('Y-m-d H:i') }}
                            @if ($order->cancel_reason)
                                <br>{{ $order->cancel_reason }}
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (!$isCancelled)
        <div class="modal fade" id="cancel-order-modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Cancel Sales Order</h5>
                        <button type="button" class="btn btn-sm-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">Stock for this order will be restored automatically.</p>
                        <div class="form-group mb-0">
                            <label>Reason</label>
                            <textarea class="form-control form-control-sm" id="cancel-reason" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-sm btn-danger" id="confirm-cancel-order">Cancel Order</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        $(function() {
            @if (!$isCancelled && strcasecmp((string) $order->status, 'Pending') === 0)
                $('#confirm-order-button').on('click', function() {
                    const $button = $(this);
                    $button.prop('disabled', true);

                    window.axios.post('{{ route('api.sales-orders.status', $order->soc_header_id) }}', { status: 'Confirmed' })
                        .then(function(response) {
                            window.notify('success', response.data.message);
                            if (response.data.invoice_url) {
                                window.location.href = response.data.invoice_url;
                            } else {
                                window.location.reload();
                            }
                        })
                        .catch(function(error) {
                            window.notify('error', window.formErrorMessage(error));
                            $button.prop('disabled', false);
                        });
                });
            @endif
            @if (!$isCancelled)
                const cancelModal = new bootstrap.Modal(document.getElementById('cancel-order-modal'));

                $('#cancel-order-button').on('click', function() {
                    cancelModal.show();
                });

                $('#confirm-cancel-order').on('click', function() {
                    const $button = $(this);
                    $button.prop('disabled', true);

                    window.axios.post('{{ route('api.sales-orders.cancel', $order->soc_header_id) }}', {
                        reason: $('#cancel-reason').val()
                    }).then(function(response) {
                        window.notify('success', response.data.message);
                        $('#order-status')
                            .removeClass('badge-soft-success')
                            .addClass('badge-soft-danger')
                            .text('Cancelled');
                        cancelModal.hide();
                        $('#cancel-order-button').remove();
                    }).catch(function(error) {
                        window.notify('error', window.formErrorMessage(error));
                    }).finally(function() {
                        $button.prop('disabled', false);
                    });
                });
            @endif
        });
    </script>
@endpush
