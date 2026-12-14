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
                                    <th>Tax Total</th>
                                    <th>Status</th><th>Actions</th>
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
                                        <td>{{ $invoice->tax_total }}</td>
                                        <td>@php $st=$invoice->approval_status ?? 'pending'; @endphp <span class="badge {{ $st==='approved'?'bg-success-light':($st==='rejected'?'bg-danger-light':'bg-warning-light') }}">{{ ucfirst($st) }}</span></td>
                                        <td class="table-actions">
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

            $(document).on('click', '.show-details', function() {
                window.location = $(this).data('url');
            });
        });
    </script>
@endpush
