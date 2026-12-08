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
                <a href="{{ route('payment.create') }}" class="btn btn-primary me-1">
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
                                    <th>Payment No.</th>
                                    <th>Payment Date</th>
                                    <th>Due Date</th>
                                    <th>Invoice No.</th>
                                    <th>Supplier Name</th>
                                    <th>Payment Term</th>
                                    <th>VAT Amount</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($payments as $payment)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $payment->payment_number }}</td>
                                        <td>{{ $payment->payment_date }}</td>
                                        <td>{{ $payment->due_date }}</td>
                                        <td>{{ $payment->invoice_number }}</td>
                                        <td>{{ $payment->supplier_name }}</td>
                                        <td>{{ $payment->payment_term }}</td>
                                        <td>{{ $payment->vat_amount }}</td>
                                        <td>{{ $payment->total }}</td>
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
        });
    </script>
@endpush
