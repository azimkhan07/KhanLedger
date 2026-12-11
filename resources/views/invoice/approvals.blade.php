@extends('layouts.app')
@section('title','Invoice Approvals - KhanLedger')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><h3 class="page-title">Invoice Approvals (Basic)</h3><p class="text-muted mb-0">Simple approval status for invoices.</p></div></div></div>
<div class="card card-table"><div class="card-body"><div class="table-responsive">
<table class="table table-hover table-sm mb-0"><thead class="thead-light"><tr><th>ID</th><th>Invoice No</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th>Action</th></tr></thead><tbody>
@foreach($invoices as $inv)
@php $status = $inv->approval_status ?? 'pending'; @endphp
<tr>
<td>{{ $inv->invoice_id }}</td><td>{{ $inv->invoice_number }}</td><td>{{ $inv->customer_name }}</td><td>{{ $inv->invoice_date }}</td>
<td>{{ number_format((float)($inv->grand_total ?? 0),2) }}</td>
<td><span class="badge {{ $status==='approved'?'bg-success-light':($status==='rejected'?'bg-danger-light':'bg-warning-light') }}">{{ ucfirst($status) }}</span></td>
<td>
<form method="POST" action="{{ route('invoice.approval', $inv->invoice_id) }}" class="d-inline">@csrf<input type="hidden" name="status" value="approved"><button class="btn btn-sm btn-outline-success">Approve</button></form>
<form method="POST" action="{{ route('invoice.approval', $inv->invoice_id) }}" class="d-inline">@csrf<input type="hidden" name="status" value="rejected"><button class="btn btn-sm btn-outline-danger">Reject</button></form>
</td>
</tr>
@endforeach
</tbody></table></div></div></div>
@endsection
