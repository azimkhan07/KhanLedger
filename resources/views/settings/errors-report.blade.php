@extends('layouts.app')
@section('title', 'Fixed Errors Report - Super Admin')

@section('content')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h3 class="page-title">Fixed Errors Report</h3>
            <p class="text-muted mb-0">Automatically generated from errors marked as fixed. Export as PDF or Excel.</p>
        </div>
        <div class="col-auto">
            <a href="{{ route('settings.errors') }}" class="btn btn-sm btn-outline-secondary me-1">Back to Errors</a>
            @php($query = array_filter(request()->only(['from', 'to'])))
            <a href="{{ route('settings.errors.report.export', array_merge($query, ['format' => 'pdf'])) }}" class="btn btn-sm btn-danger me-1"><i data-feather="download"></i> Export PDF</a>
            <a href="{{ route('settings.errors.report.export', array_merge($query, ['format' => 'xls'])) }}" class="btn btn-sm btn-success"><i data-feather="download"></i> Export Excel</a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route('settings.errors.report') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">From (fixed date)</label>
                <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">To</label>
                <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
            </div>
            <div class="col-md-3">
                <button class="btn btn-sm btn-primary">Filter</button>
                <a href="{{ route('settings.errors.report') }}" class="btn btn-sm btn-light">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="text-muted small">Errors Fixed</div><div class="h4 mb-0 text-success">{{ $summary['fixed'] }}</div></div>
            <i data-feather="check-circle" class="text-success"></i>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="text-muted small">Total Occurrences Resolved</div><div class="h4 mb-0">{{ $summary['occurrences'] }}</div></div>
            <i data-feather="activity"></i>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="card-title mb-0">Fixed Errors Table</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr><th>#</th><th>Fixed At</th><th>Error</th><th>Location</th><th>Occurrences</th><th>Resolved By</th><th>Note</th></tr>
                </thead>
                <tbody>
                @forelse($errors as $error)
                    <tr>
                        <td>{{ $error->id }}</td>
                        <td class="small">{{ optional($error->resolved_at)->format('Y-m-d H:i') }}</td>
                        <td style="min-width:260px">
                            <div class="fw-semibold">{{ $error->class }}</div>
                            <div class="text-muted small" style="max-width:420px;white-space:normal;">{{ $error->shortMessage(180) }}</div>
                        </td>
                        <td class="small" style="min-width:180px">
                            <div class="text-break">{{ $error->file }}</div>
                            <div class="text-muted">line {{ $error->line }}</div>
                        </td>
                        <td><span class="badge bg-light text-dark">{{ $error->occurrences }}</span></td>
                        <td class="small">{{ $error->resolver->name ?? '—' }}</td>
                        <td class="small">{{ $error->resolution_note ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No fixed errors in this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
