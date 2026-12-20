@extends('layouts.app')

@section('title', 'Add Customer - KhanLedger')

@section('content')
    <form method="POST" action="{{ route('customer.store') }}" data-ajax-form>
        @csrf
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title text-primary">Add New Customer
                            <span style="float: right;">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i data-feather="user-plus"></i> Save
                                </button>
                            </span>
                        </h5>
                    </div>
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="row">
                            <div class="col-md-12">
                                <h6>Basic Info
                                    <span style="float: right;">{{ date('d-M-Y') }}</span>
                                </h6>
                                <hr>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Country <span class="text-danger">*</span></label>
                                    <select class="form-control form-control-sm" name="country_code" id="country_code">
                                        @foreach($countries as $code => $cfg)
                                            <option value="{{ $code }}" data-tax-id="{{ $cfg['tax_id_label'] }}" data-tax-no="{{ $cfg['tax_no_label'] }}" data-business-id="{{ $cfg['business_id_label'] }}" data-tax-rate="{{ $cfg['tax_rate_label'] }}" data-currency="{{ $cfg['currency'] }}" {{ $selectedCountry === $code ? 'selected' : '' }}>{{ $cfg['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Organization ID <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="org_id"
                                        value="{{ old('org_id', $preferences['org_id'] ?? '') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Customer Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="customer_number"
                                        value="{{ old('customer_number', $nextCustomerNumber) }}" readonly required />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Status <span class="text-danger">*</span></label>
                                    <select class="form-control form-control-sm" name="status">
                                        <option value="Active" {{ old('status') === 'Active' ? 'selected' : '' }}>Active
                                        </option>
                                        <option value="Deactive" {{ old('status') === 'Deactive' ? 'selected' : '' }}>
                                            Deactive</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Class <span class="text-danger">*</span></label>
                                    <select class="form-control form-control-sm" name="class">
                                        <option value="A" {{ old('class') === 'A' ? 'selected' : '' }}>A</option>
                                        <option value="B" {{ old('class') === 'B' ? 'selected' : '' }}>B</option>
                                        <option value="C" {{ old('class') === 'C' ? 'selected' : '' }}>C</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Customer Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="customer_name"
                                        value="{{ old('customer_name') }}" required />
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Sales Person Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="sales_person"
                                        value="{{ old('sales_person') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Payment Term <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="payment_term"
                                        value="{{ old('payment_term') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label id="lbl_tax_rate">Tax Rate % <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="tax_rate"
                                        value="{{ old('tax_rate') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label id="lbl_tax_reg">Tax Registration No. <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="tax_reg_number"
                                        value="{{ old('tax_reg_number') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label id="lbl_business_id">Business Registration No. <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="cr_number"
                                        value="{{ old('cr_number') }}" />
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <h6>Site Info
                                    <span style="float: right;">
                                        <button id="add-site-button" type="button"
                                            class="btn btn-sm btn-outline-primary"><i data-feather="plus"></i></button>
                                    </span>
                                </h6>
                                <hr>
                            </div>
                        </div>
                        <div id="site-container">
                            <div class="row" id="site0">
                                <div class="col-md-12">
                                    <h6>Site 1 Details</h6>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Site Number</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][number]" />
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Site Name</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][name]" />
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Country</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][country]" />
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Province</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][province]" />
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>State</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][state]" />
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>City</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][city]" />
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Postal Code</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][postal_code]" />
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Phone Number</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][phone_number]" />
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Address Line 1</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][address1]" />
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Address Line 2</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][address2]" />
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Contact Person</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][contact_person]" />
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>E-Mail Address</label>
                                        <input type="email" class="form-control form-control-sm"
                                            name="sites[0][email_address]" />
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Status</label>
                                        <input type="text" class="form-control form-control-sm"
                                            name="sites[0][status]" value="yes" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        $(function() {
            function applyCountryLabels() {
                const opt = $('#country_code').find('option:selected');
                $('#lbl_tax_reg').html((opt.data('tax-no') || 'Tax Registration No.') + ' <span class="text-danger">*</span>');
                $('#lbl_business_id').html((opt.data('business-id') || 'Business Registration No.') + ' <span class="text-danger">*</span>');
                $('#lbl_tax_rate').html((opt.data('tax-rate') || 'Tax Rate %') + ' <span class="text-danger">*</span>');
            }
            $('#country_code').on('change', applyCountryLabels);
            applyCountryLabels();

            let siteIndex = 1;

            $('#add-site-button').on('click', function() {
                const i = siteIndex++;
                const html = `
                    <div class="row" id="site${i}">
                        <div class="col-md-12">
                            <h6>Site ${i + 1} Details
                                <span style="float:right; cursor:pointer;" class="text-danger remove-site" data-target="#site${i}">Remove Site</span>
                            </h6>
                            <hr>
                        </div>
                        <div class="col-md-3"><div class="form-group"><label>Site Number</label><input type="text" class="form-control form-control-sm" name="sites[${i}][number]"></div></div>
                        <div class="col-md-3"><div class="form-group"><label>Site Name</label><input type="text" class="form-control form-control-sm" name="sites[${i}][name]"></div></div>
                        <div class="col-md-3"><div class="form-group"><label>Country</label><input type="text" class="form-control form-control-sm" name="sites[${i}][country]"></div></div>
                        <div class="col-md-3"><div class="form-group"><label>Province</label><input type="text" class="form-control form-control-sm" name="sites[${i}][province]"></div></div>
                        <div class="col-md-3"><div class="form-group"><label>State</label><input type="text" class="form-control form-control-sm" name="sites[${i}][state]"></div></div>
                        <div class="col-md-3"><div class="form-group"><label>City</label><input type="text" class="form-control form-control-sm" name="sites[${i}][city]"></div></div>
                        <div class="col-md-3"><div class="form-group"><label>Postal Code</label><input type="text" class="form-control form-control-sm" name="sites[${i}][postal_code]"></div></div>
                        <div class="col-md-3"><div class="form-group"><label>Phone Number</label><input type="text" class="form-control form-control-sm" name="sites[${i}][phone_number]"></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Address Line 1</label><input type="text" class="form-control form-control-sm" name="sites[${i}][address1]"></div></div>
                        <div class="col-md-6"><div class="form-group"><label>Address Line 2</label><input type="text" class="form-control form-control-sm" name="sites[${i}][address2]"></div></div>
                        <div class="col-md-4"><div class="form-group"><label>Contact Person</label><input type="text" class="form-control form-control-sm" name="sites[${i}][contact_person]"></div></div>
                        <div class="col-md-4"><div class="form-group"><label>E-Mail Address</label><input type="email" class="form-control form-control-sm" name="sites[${i}][email_address]"></div></div>
                        <div class="col-md-4"><div class="form-group"><label>Status</label><input type="text" class="form-control form-control-sm" name="sites[${i}][status]" value="yes"></div></div>
                    </div>`;
                $('#site-container').append(html);
            });

            $(document).on('click', '.remove-site', function() {
                $($(this).data('target')).remove();
            });
        });
    </script>
@endpush
