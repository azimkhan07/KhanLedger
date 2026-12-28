@extends('layouts.app')

@section('title', 'Invoice List - KhanLedger')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/plugins/datatables/datatables.min.css') }}" />
    <style>
        #myTable tbody tr td {
            cursor: pointer;
        }
    </style>
@endpush

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Invoices</h3>
            </div>
            <div class="col-auto">
                <a href="{{ route('invoice.create') }}" class="btn btn-sm btn-primary me-1">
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
                        <table class="table table-center table-sm table-hover datatable" id="myTable">
                            <thead class="thead-light">
                                <tr>
                                    <th>#</th>
                                    <th>Inv. No.</th>
                                    <th>Inv. Date</th>
                                    <th>Customer No.</th>
                                    <th>Customer Name</th>
                                    <th>Grand Total</th>
                                    <th>Paid</th>
                                    <th>Balance</th>
                                    <th>Payment Status</th><th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoices as $invoice)
                                    <tr class="show-details"
                                        data-url="{{ route('invoice.show', $invoice->invoice_id) }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $invoice->invoice_number }}</td>
                                        <td>{{ $invoice->invoice_date }}</td>
                                        <td>{{ $invoice->customer_number }}</td>
                                        <td>{{ $invoice->customer_name }}</td>
                                        @php
                                            $grand = (float) ($invoice->grand_total ?? 0);
                                            $paid = (float) ($paidByInvoice[$invoice->invoice_number] ?? 0);
                                            $balance = max(0, round($grand - $paid, 2));
                                            $payStatus = $grand <= 0 || $paid <= 0 ? 'Unpaid' : ($paid + 0.009 >= $grand ? 'Paid' : 'Partial');
                                        @endphp
                                        <td>{{ number_format($grand, 2) }}</td>
                                        <td>{{ number_format($paid, 2) }}</td>
                                        <td>{{ number_format($balance, 2) }}</td>
                                        <td>
                                            <span class="badge {{ $payStatus === 'Paid' ? 'bg-success-light' : ($payStatus === 'Partial' ? 'bg-warning-light' : 'bg-danger-light') }}">{{ $payStatus }}</span>
                                            @if (!empty($invoice->approval_status))
                                                <br><small class="text-muted">Approval: {{ ucfirst($invoice->approval_status) }}</small>
                                            @endif
                                        </td>
                                        <td class="table-actions">
                                            <a href="{{ route('payment.create', ['invoice' => $invoice->invoice_number]) }}"
                                                class="btn btn-sm btn-outline-success" title="Collect Payment">
                                                <i class="fas fa-credit-card"></i> Pay
                                            </a>
                                            <a href="{{ route('invoice.print.a4', $invoice->invoice_id) }}" target="_blank"
                                                class="btn btn-sm btn-outline-primary" title="Print A4">
                                                A4
                                            </a>
                                            <a href="{{ route('invoice.print.thermal', $invoice->invoice_id) }}"
                                                target="_blank" class="btn btn-sm btn-outline-secondary" title="Print 80mm">
                                                80mm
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
            $('#myTable').DataTable();

            $(document).on('click', '.show-details', function(event) {
                if ($(event.target).closest('a, button').length) {
                    return;
                }
                window.location = $(this).data('url');
            });
        });
    </script>
@endpush
