@extends('layouts.app')
@section('title','Audit Trail - Super Admin')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><h3 class="page-title">Audit Trail</h3><p class="text-muted mb-0">Recent system/audit actions (super admin only).</p></div><div class="col-auto"><a href="{{ route('settings.config.backup') }}" class="btn btn-sm btn-outline-primary">Download Config Backup</a></div></div></div>
<div class="card card-table"><div class="card-body"><div class="table-responsive">
<table class="table table-sm table-hover"><thead class="thead-light"><tr><th>ID</th><th>Time</th><th>User</th><th>Action</th><th>Description</th><th>Auditable</th></tr></thead><tbody>
@forelse($logs as $l)
<tr><td>{{ $l->id }}</td><td>{{ $l->created_at }}</td><td>{{ $l->user->name ?? 'System' }}</td><td>{{ $l->action }}</td><td>{{ $l->description }}</td><td>{{ class_basename($l->auditable_type) }} #{{ $l->auditable_id }}</td></tr>
@empty
<tr><td colspan="6" class="text-center text-muted">No audit logs found.</td></tr>
@endforelse
</tbody></table></div></div></div>
@endsection
