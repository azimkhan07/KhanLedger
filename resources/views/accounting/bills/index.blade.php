@extends('layouts.app')
@section('title','Vendor Bills - KhanLedger')
@push('styles')<link rel="stylesheet" href="{{ asset('assets/plugins/datatables/datatables.min.css') }}" />@endpush
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><h3 class="page-title">Vendor Bills (Purchases)</h3></div><div class="col-auto"><a href="{{ route('accounting.bills.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Add Bill</a></div></div></div>
<div class="card card-table"><div class="card-body"><div class="table-responsive">
<table class="table table-center table-hover datatable"><thead class="thead-light"><tr><th>#</th><th>Bill No.</th><th>Date</th><th>Supplier</th><th>Subtotal</th><th>Tax</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th><th>Action</th></tr></thead><tbody>
@foreach($bills as $b)
<tr><td>{{ $loop->iteration }}</td><td>{{ $b->bill_number }}</td><td>{{ optional($b->bill_date)->format('Y-m-d') ?? $b->bill_date }}</td><td>{{ $b->supplier_name }}</td><td>{{ number_format((float)$b->subtotal,2) }}</td><td>{{ number_format((float)$b->tax_amount,2) }}</td><td>{{ number_format((float)$b->total,2) }}</td><td>{{ number_format((float)($b->paid_amount ?? 0),2) }}</td><td>{{ number_format((float)($b->balance_amount ?? $b->total),2) }}</td><td>@php $ps=$b->payment_status ?? 'unpaid'; @endphp <span class="badge {{ $ps==='paid'?'bg-success-light':($ps==='partial'?'bg-warning-light':'bg-danger-light') }}">{{ ucfirst($ps) }}</span></td><td>@if(($b->payment_status ?? 'unpaid')!=='paid')<a class="btn btn-sm btn-outline-primary" href="{{ route('payment.create') }}?bill={{ urlencode($b->bill_number) }}">Pay</a>@else<span class="text-muted small">Paid</span>@endif</td></tr>
@endforeach
</tbody></table></div></div></div>
@endsection
@push('scripts')<script src="{{ asset('assets/plugins/datatables/datatables.min.js') }}"></script><script>$(function(){ $('.datatable').DataTable({order:[[1,'desc']]}); });</script>@endpush
