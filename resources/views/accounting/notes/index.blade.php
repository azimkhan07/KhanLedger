@extends('layouts.app')
@section('title','Credit / Debit Notes - KhanLedger')
@push('styles')<link rel="stylesheet" href="{{ asset('assets/plugins/datatables/datatables.min.css') }}" />@endpush
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><h3 class="page-title">Credit / Debit Notes</h3></div><div class="col-auto"><a href="{{ route('accounting.notes.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Add Note</a></div></div></div>
<div class="card card-table"><div class="card-body"><div class="table-responsive">
<table class="table table-center table-hover datatable"><thead class="thead-light"><tr><th>#</th><th>Date</th><th>Type</th><th>Party</th><th>Invoice</th><th>Amount</th><th>Tax</th><th>Total</th><th>Reason</th></tr></thead><tbody>
@foreach($notes as $n)
<tr><td>{{ $loop->iteration }}</td><td>{{ optional($n->note_date)->format('Y-m-d') ?? $n->note_date }}</td><td><span class="badge {{ $n->note_type==='credit'?'bg-success-light':'bg-warning-light' }}">{{ ucfirst($n->note_type) }}</span></td><td>{{ $n->party_name }} <small class="text-muted">{{ $n->party_type }}</small></td><td>{{ $n->invoice_number ?: '-' }}</td><td>{{ number_format((float)$n->amount,2) }}</td><td>{{ number_format((float)$n->tax_amount,2) }}</td><td>{{ number_format((float)$n->total,2) }}</td><td>{{ $n->reason ?: '-' }}</td></tr>
@endforeach
</tbody></table></div></div></div>
@endsection
@push('scripts')<script src="{{ asset('assets/plugins/datatables/datatables.min.js') }}"></script><script>$(function(){ $('.datatable').DataTable({order:[[1,'desc']]}); });</script>@endpush
