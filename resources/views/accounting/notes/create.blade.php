@extends('layouts.app')
@section('title','Add Credit/Debit Note - KhanLedger')
@section('content')
<form method="POST" action="{{ route('accounting.notes.store') }}" data-ajax-form>@csrf
<div class="card"><div class="card-header"><h5 class="card-title text-primary">Add Credit / Debit Note <span style="float:right"><button class="btn btn-sm btn-primary" type="submit"><i data-feather="save"></i> Save</button></span></h5></div>
<div class="card-body">
@if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="row">
<div class="col-md-3"><div class="form-group"><label>Note Type</label><select name="note_type" id="note_type" class="form-control form-control-sm"><option value="credit">Credit Note</option><option value="debit" {{ old('note_type')==='debit'?'selected':'' }}>Debit Note</option></select></div></div>
<div class="col-md-3"><div class="form-group"><label>Party Type</label><select name="party_type" id="party_type" class="form-control form-control-sm"><option value="customer">Customer</option><option value="supplier" {{ old('party_type')==='supplier'?'selected':'' }}>Supplier</option></select></div></div>
<div class="col-md-3"><div class="form-group"><label>Date</label><input type="date" name="note_date" class="form-control form-control-sm" value="{{ old('note_date', date('Y-m-d')) }}"></div></div>
<div class="col-md-3"><div class="form-group"><label>Reference No.</label><input name="reference_number" class="form-control form-control-sm" value="{{ old('reference_number') }}"></div></div>
<div class="col-md-4 party-customer"><div class="form-group"><label>Party (Customer)</label><select id="customer_select" class="form-control form-control-sm"><option value="">Select customer</option>@foreach($customers as $c)<option value="{{ $c->customer_name }}" data-number="{{ $c->customer_number }}">{{ $c->customer_name }} ({{ $c->customer_number }})</option>@endforeach</select></div></div>
<div class="col-md-4 party-supplier"><div class="form-group"><label>Party (Supplier)</label><select id="supplier_select" class="form-control form-control-sm"><option value="">Select supplier</option>@foreach($suppliers as $s)<option value="{{ $s->supplier_name }}" data-number="{{ $s->supplier_number }}">{{ $s->supplier_name }} ({{ $s->supplier_number }})</option>@endforeach</select></div></div>
<div class="col-md-4"><div class="form-group"><label>Invoice No. (optional)</label><select name="invoice_number" class="form-control form-control-sm"><option value="">-</option>@foreach($invoices as $inv)<option value="{{ $inv->invoice_number }}" {{ old('invoice_number')===$inv->invoice_number?'selected':'' }}>{{ $inv->invoice_number }} - {{ $inv->customer_name }}</option>@endforeach</select></div></div>
<div class="col-md-3"><div class="form-group"><label>Party Number</label><input name="party_number" id="party_number" class="form-control form-control-sm" value="{{ old('party_number') }}"></div></div>
<div class="col-md-5"><div class="form-group"><label>Party Name</label><input name="party_name" id="party_name" class="form-control form-control-sm" value="{{ old('party_name') }}"></div></div>
<div class="col-md-2"><div class="form-group"><label>Amount</label><input name="amount" id="amount" type="number" step="0.01" min="0.01" class="form-control form-control-sm" value="{{ old('amount') }}" required></div></div>
<div class="col-md-2"><div class="form-group"><label>Tax Amount</label><input name="tax_amount" id="tax_amount" type="number" step="0.01" min="0" class="form-control form-control-sm" value="{{ old('tax_amount',0) }}"></div></div>
<div class="col-md-4"><div class="form-group"><label>Reason</label><input name="reason" class="form-control form-control-sm" value="{{ old('reason') }}" placeholder="Return / discount / adjustment"></div></div>
<div class="col-md-8"><div class="form-group"><label>Note</label><input name="note" class="form-control form-control-sm" value="{{ old('note') }}"></div></div>
</div>
<div class="small text-muted">Posting: Customer Credit Note = Dr Sales(+Tax) Cr AR. Customer Debit Note = Dr AR Cr Sales. Supplier notes post against Accounts Payable.</div>
</div></div></form>
@endsection
@push('scripts')
<script>$(function(){ function syncParty(){ const t=$('#party_type').val(); $('.party-customer').toggle(t==='customer'); $('.party-supplier').toggle(t==='supplier'); }
$('#party_type').on('change',syncParty); $('#customer_select').on('change',function(){ const o=$(this).find('option:selected'); $('#party_name').val(o.val()||''); $('#party_number').val(o.data('number')||''); }); $('#supplier_select').on('change',function(){ const o=$(this).find('option:selected'); $('#party_name').val(o.val()||''); $('#party_number').val(o.data('number')||''); }); syncParty(); });</script>
@endpush
