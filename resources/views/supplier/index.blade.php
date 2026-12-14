@extends('layouts.app')
@section('title','Suppliers - KhanLedger')
@push('styles')<link rel="stylesheet" href="{{ asset('assets/plugins/datatables/datatables.min.css') }}" />@endpush
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><h3 class="page-title">Suppliers</h3></div><div class="col-auto"><a href="{{ route('supplier.create') }}" class="btn btn-sm btn-primary me-1"><i class="fas fa-plus"></i></a></div></div></div>
<div class="card card-table"><div class="card-body"><div class="table-responsive">
<table class="table table-center table-hover datatable"><thead class="thead-light"><tr><th>#</th><th>Supplier No.</th><th>Name</th><th>Status</th><th>Payment Term</th><th>Tax Reg No.</th><th>Org</th></tr></thead><tbody>
@foreach($suppliers as $s)
<tr class="clickable-row" data-href="{{ route('supplier.show',$s->supplier_id) }}"><td>{{ $loop->iteration }}</td><td>{{ $s->supplier_number }}</td><td>{{ $s->supplier_name }}</td><td>{{ $s->status }}</td><td>{{ $s->payment_term }}</td><td>{{ $s->tax_reg_number }}</td><td>{{ $s->org_id }}</td></tr>
@endforeach
</tbody></table></div></div></div>
@endsection
@push('scripts')
<script src="{{ asset('assets/plugins/datatables/datatables.min.js') }}"></script>
<script>$(function(){ $('.datatable').DataTable(); $(document).on('click','.clickable-row',function(){ window.location=$(this).data('href'); }); });</script>
@endpush
