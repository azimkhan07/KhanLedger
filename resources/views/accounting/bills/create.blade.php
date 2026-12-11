@extends('layouts.app')
@section('title','Add Vendor Bill - KhanLedger')
@section('content')
<form method="POST" action="{{ route('accounting.bills.store') }}" data-ajax-form>@csrf
<div class="card"><div class="card-header"><h5 class="card-title text-primary">Add Vendor Bill <span style="float:right"><button class="btn btn-sm btn-primary" type="submit"><i data-feather="save"></i> Save</button></span></h5></div>
<div class="card-body">
@if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="row">
<div class="col-md-3"><div class="form-group"><label>Bill Number <span class="text-danger">*</span></label><input name="bill_number" class="form-control form-control-sm" value="{{ old('bill_number') }}" required></div></div>
<div class="col-md-3"><div class="form-group"><label>Bill Date</label><input type="date" name="bill_date" class="form-control form-control-sm" value="{{ old('bill_date', date('Y-m-d')) }}"></div></div>
<div class="col-md-3"><div class="form-group"><label>Due Date</label><input type="date" name="due_date" class="form-control form-control-sm" value="{{ old('due_date', date('Y-m-d')) }}"></div></div>
<div class="col-md-3"><div class="form-group"><label>Reference No.</label><input name="reference_number" class="form-control form-control-sm" value="{{ old('reference_number') }}"></div></div>
<div class="col-md-4"><div class="form-group"><label>Supplier <span class="text-danger">*</span></label><select id="supplier_select" class="form-control form-control-sm"><option value="">Select supplier</option>@foreach($suppliers as $s)<option value="{{ $s->supplier_id }}" data-name="{{ $s->supplier_name }}" data-number="{{ $s->supplier_number }}">{{ $s->supplier_name }} ({{ $s->supplier_number }})</option>@endforeach</select></div></div>
<div class="col-md-2"><div class="form-group"><label>Supplier No.</label><input name="supplier_number" id="supplier_number" class="form-control form-control-sm" value="{{ old('supplier_number') }}"></div></div>
<div class="col-md-4"><div class="form-group"><label>Supplier Name</label><input name="supplier_name" id="supplier_name" class="form-control form-control-sm" value="{{ old('supplier_name') }}" required></div></div>
<input type="hidden" name="supplier_id" id="supplier_id" value="{{ old('supplier_id') }}">
<div class="col-md-2"><div class="form-group"><label>Country</label><select name="country_code" class="form-control form-control-sm">@foreach($countries as $code=>$cfg)<option value="{{ $code }}" {{ $selectedCountry===$code?'selected':'' }}>{{ $cfg['name'] }}</option>@endforeach</select></div></div>
<div class="col-md-3"><div class="form-group"><label>Subtotal</label><input type="number" step="0.01" min="0" name="subtotal" id="subtotal" class="form-control form-control-sm" value="{{ old('subtotal',0) }}" required></div></div>
<div class="col-md-3"><div class="form-group"><label>Tax Amount</label><input type="number" step="0.01" min="0" name="tax_amount" id="tax_amount" class="form-control form-control-sm" value="{{ old('tax_amount',0) }}"></div></div>
<div class="col-md-3"><div class="form-group"><label>Total</label><input type="number" step="0.01" min="0" id="total" class="form-control form-control-sm" value="{{ old('total',0) }}" readonly></div></div>
<div class="col-md-12"><div class="form-group"><label>Note</label><input name="note" class="form-control form-control-sm" value="{{ old('note') }}"></div></div>
</div>
<div class="small text-muted">Posting: Dr Purchases/Expense + Dr Input Tax (if any), Cr Accounts Payable.</div>
</div></div></form>
@endsection
@push('scripts')
<script>$(function(){ function calc(){ const s=parseFloat($('#subtotal').val())||0; const t=parseFloat($('#tax_amount').val())||0; $('#total').val((s+t).toFixed(2)); }
$('#subtotal,#tax_amount').on('input',calc); $('#supplier_select').on('change',function(){ const o=$(this).find('option:selected'); $('#supplier_id').val(o.val()||''); $('#supplier_name').val(o.data('name')||''); $('#supplier_number').val(o.data('number')||''); }); calc(); });</script>
@endpush
