@extends('layouts.app')

@section('title', $customer->customer_name . ' - KhanLedger')

@push('styles')
    <style>
        label {
            font-weight: 200 !important;
        }

        .table thead tr th,
        .table tbody tr td {
            border: 1px solid #77777750;
        }
    </style>
@endpush

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Customer Details</h3>
            </div>
            <div class="col-auto">
                <a href="{{ route('customer.index') }}" class="btn btn-sm btn-outline-secondary me-1">
                    <i class="fa fa-angle-double-left"></i>
                </a>
                <a href="{{ route('customer.create') }}" class="btn btn-sm btn-primary me-1">
                    <i class="fas fa-plus"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <h6 class="text-primary">Customer Details</h6>
                            <hr>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Customer Number </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->customer_number }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Customer ID </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->customer_id }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Status </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->status }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Class </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->class }}" readonly />
                            </div>
                        </div>
                    </div>
                    <div class="row" style="margin-top: -10px;">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Customer Name </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->customer_name }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Sales Person Name </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->sales_person }}" readonly />
                            </div>
                        </div>
                    </div>
                    <div class="row" style="margin-top: -10px;">
                        @php($cc = \App\Support\CountryConfig::get($customer->country_code ?? ''))
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>{{ $cc['business_id_label'] }}</label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->cr_number }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Payment Term </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->payment_term }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>{{ $cc['tax_rate_label'] }}</label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->tax_rate }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>{{ $cc['tax_no_label'] }}</label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->tax_reg_number }}" readonly />
                            </div>
                        </div>
                    </div>
                    <div class="row" style="margin-top: -10px;">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Creation Date </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->getAttribute('creation date') }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Created By </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->getAttribute('created by') }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Updated Date </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->getAttribute('updated date') }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Organization ID </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $customer->org_id }}" readonly />
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <h6 class="text-primary">Site Details</h6>
                            <hr>
                        </div>
                        <div class="col-md-12">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-hover">
                                    <thead>
                                        <tr class="alert-secondary">
                                            <th>#</th>
                                            <th>Site Number</th>
                                            <th>Site Name</th>
                                            <th>Country</th>
                                            <th>Province</th>
                                            <th>State</th>
                                            <th>City</th>
                                            <th>Address 1</th>
                                            <th>Address 2</th>
                                            <th>Postal Code</th>
                                            <th>Phone</th>
                                            <th>Contact Person</th>
                                            <th>Email</th>
                                            <th>Status</th>
                                            <th>Org ID</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($customer->sites as $site)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $site->customer_side_number }}</td>
                                                <td>{{ $site->customer_side_name }}</td>
                                                <td>{{ $site->country }}</td>
                                                <td>{{ $site->province }}</td>
                                                <td>{{ $site->state }}</td>
                                                <td>{{ $site->city }}</td>
                                                <td>{{ $site->address1 }}</td>
                                                <td>{{ $site->address2 }}</td>
                                                <td>{{ $site->postal_code }}</td>
                                                <td>{{ $site->phone_number }}</td>
                                                <td>{{ $site->contact_person }}</td>
                                                <td>{{ $site->email_address }}</td>
                                                <td>{{ $site->status }}</td>
                                                <td>{{ $site->org_id }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="15" class="text-center">No sites found.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
