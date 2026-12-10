@extends('layouts.app')
@section('title','Add Supplier - KhanLedger')
@section('content')
<form method="POST" action="{{ route('supplier.store') }}" data-ajax-form>@csrf
<div class="card"><div class="card-header"><h5 class="card-title text-primary">Add Supplier <span style="float:right"><button type="submit" class="btn btn-sm btn-primary"><i data-feather="save"></i> Save</button></span></h5></div>
<div class="card-body">
@if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="row">
<div class="col-md-3"><div class="form-group"><label>Country</label><select class="form-control form-control-sm" name="country_code" id="country_code">@foreach($countries as $code=>$cfg)<option value="{{ $code }}" data-tax-id="{{ $cfg['tax_id_label'] }}" data-tax-no="{{ $cfg['tax_no_label'] }}" data-business-id="{{ $cfg['business_id_label'] }}" data-tax-rate="{{ $cfg['tax_rate_label'] }}" {{ $selectedCountry===$code?'selected':'' }}>{{ $cfg['name'] }}</option>@endforeach</select></div></div>
<div class="col-md-3"><div class="form-group"><label>Supplier Number</label><input class="form-control form-control-sm" name="supplier_number" value="{{ old('supplier_number') }}"></div></div>
<div class="col-md-3"><div class="form-group"><label>Status</label><select class="form-control form-control-sm" name="status"><option>Active</option><option>Inactive</option></select></div></div>
<div class="col-md-3"><div class="form-group"><label>Organization ID</label><input class="form-control form-control-sm" name="org_id" value="{{ old('org_id', $preferences['org_id'] ?? '') }}"></div></div>
<div class="col-md-6"><div class="form-group"><label>Supplier Name <span class="text-danger">*</span></label><input class="form-control form-control-sm" name="supplier_name" value="{{ old('supplier_name') }}" required></div></div>
<div class="col-md-3"><div class="form-group"><label>Payment Term</label><input class="form-control form-control-sm" name="payment_term" value="{{ old('payment_term', $preferences['payment_term'] ?? '') }}"></div></div>
<div class="col-md-3"><div class="form-group"><label id="lbl_tax_rate">Tax Rate %</label><input class="form-control form-control-sm" name="tax_rate" value="{{ old('tax_rate') }}"></div></div>
<div class="col-md-3"><div class="form-group"><label id="lbl_tax_reg">Tax Registration No.</label><input class="form-control form-control-sm" name="tax_reg_number" value="{{ old('tax_reg_number') }}"></div></div>
<div class="col-md-3"><div class="form-group"><label id="lbl_business_id">Business Reg. No.</label><input class="form-control form-control-sm" name="cr_number" value="{{ old('cr_number') }}"></div></div>
</div></div></div></form>
@endsection
@push('scripts')
<script>$(function(){ function apply(){ const o=$('#country_code').find('option:selected'); $('#lbl_tax_reg').text(o.data('tax-no')||'Tax Registration No.'); $('#lbl_business_id').text(o.data('business-id')||'Business Reg. No.'); $('#lbl_tax_rate').text(o.data('tax-rate')||'Tax Rate %'); } $('#country_code').on('change',apply); apply(); });</script>
@endpush
