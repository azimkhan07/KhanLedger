@extends('layouts.app')

@section('title', 'Customers - KhanLedger')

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
                <h3 class="page-title">Customers</h3>
            </div>
            <div class="col-auto">
                <a href="{{ route('customer.create') }}" class="btn btn-sm btn-primary me-1">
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
                                    <th>Cust No.</th>
                                    <th>Customer Name</th>
                                    <th>Status</th>
                                    <th>Class</th>
                                    <th>Sales Person</th>
                                    <th>Payment Term</th>
                                    <th>Tax Rate</th>
                                    <th>Tax / VAT ID</th>
                                    <th>Business Reg. No.</th>
                                    <th>ORG ID</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($customers as $customer)
                                    <tr class="show-details"
                                        data-url="{{ route('customer.show', $customer->customer_id) }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $customer->customer_number }}</td>
                                        <td>{{ $customer->customer_name }}</td>
                                        <td>{{ $customer->status }}</td>
                                        <td>{{ $customer->class }}</td>
                                        <td>{{ $customer->sales_person }}</td>
                                        <td>{{ $customer->payment_term }}</td>
                                        <td>{{ $customer->tax_rate }}</td>
                                        <td>{{ $customer->tax_reg_number }}</td>
                                        <td>{{ $customer->cr_number }}</td>
                                        <td>{{ $customer->org_id }}</td>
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
