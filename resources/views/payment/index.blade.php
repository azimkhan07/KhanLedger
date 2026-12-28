@extends('layouts.app')

@section('title', 'Payments - KhanLedger')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables/datatables.min.css') }}" />
@endpush

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Payments</h3>
            </div>
            <div class="col-auto">
                <a href="{{ route('payment.create') }}" class="btn btn-sm btn-primary me-1">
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
                                    <th>Type</th>
                                    <th>Payment No.</th>
                                    <th>Date</th>
                                    <th>Method</th>
                                    <th>Invoice / Ref</th>
                                    <th>Party</th>
                                    <th>UTR / Txn ID</th>
                                    <th>Gateway</th>
                                    <th>Status</th>
                                    <th class="text-end">Amount</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($payments as $payment)
                                    @php $isReceipt = $payment->isReceipt(); @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td><span class="badge {{ $isReceipt ? 'bg-success-light' : 'bg-warning-light' }}">{{ $isReceipt ? 'Receipt In' : 'Payment Out' }}</span></td>
                                        <td>{{ $payment->payment_number }}</td>
                                        <td>{{ $payment->payment_date }}</td>
                                        <td>{{ $payment->payment_method ?: '-' }}</td>
                                        <td>{{ $payment->invoice_number ?: ($payment->po_no ?: '-') }}</td>
                                        <td>{{ $payment->supplier_name ?: '-' }}@if(!empty($payment->supplier_number)) <small class="text-muted">({{ $payment->supplier_number }})</small>@endif</td>
                                        <td>{{ $payment->referenceDetail() ?: '-' }}</td>
                                        <td>{{ $payment->gateway_status ?: '-' }}</td>
                                        <td>
                                            <span class="badge {{ $payment->isCompleted() ? 'bg-success-light' : 'bg-warning-light' }}">{{ $payment->payment_status ?: 'Completed' }}</span>
                                        </td>
                                        <td class="text-end">{{ number_format((float) $payment->total, 2) }}</td>
                                        <td>
                                            @if (!$payment->isCompleted())
                                                <button type="button" class="btn btn-sm btn-outline-success complete-payment"
                                                    data-url="{{ route('api.payments.complete', $payment->payment_id) }}">
                                                    Complete
                                                </button>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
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

            $(document).on('click', '.complete-payment', function() {
                const $button = $(this);
                $button.prop('disabled', true);

                window.axios.post($button.data('url'), {})
                    .then(function(response) {
                        window.notify('success', response.data.message);
                        window.location.reload();
                    })
                    .catch(function(error) {
                        window.notify('error', window.formErrorMessage(error));
                        $button.prop('disabled', false);
                    });
            });
        });
    </script>
@endpush
