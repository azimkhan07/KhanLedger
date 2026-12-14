@extends('layouts.app')
@section('title','Supplier - KhanLedger')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><h3 class="page-title">Supplier Details</h3></div><div class="col-auto"><a href="{{ route('supplier.index') }}" class="btn btn-sm btn-outline-secondary">Back</a></div></div></div>
<div class="card"><div class="card-body">
<div class="row">
<div class="col-md-4"><strong>Number:</strong> {{ $supplier->supplier_number }}</div>
<div class="col-md-4"><strong>Name:</strong> {{ $supplier->supplier_name }}</div>
<div class="col-md-4"><strong>Status:</strong> {{ $supplier->status }}</div>
<div class="col-md-4 mt-2"><strong>Payment Term:</strong> {{ $supplier->payment_term }}</div>
<div class="col-md-4 mt-2"><strong>Tax Reg No:</strong> {{ $supplier->tax_reg_number }}</div>
<div class="col-md-4 mt-2"><strong>Business Reg No:</strong> {{ $supplier->cr_number }}</div>
</div>
</div></div>
@endsection
