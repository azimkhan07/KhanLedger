@extends('layouts.app')
@section('title', 'System Errors - Super Admin')

@section('content')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h3 class="page-title">System Errors / Bug Tracker</h3>
            <p class="text-muted mb-0">Runtime errors (fatal, internal server error, exceptions) are captured automatically. Mark an issue as fixed to notify shop owners and update the fixed-errors report.</p>
        </div>
        <div class="col-auto">
            <a href="{{ route('settings.errors.report') }}" class="btn btn-sm btn-success me-1"><i data-feather="file-text"></i> Fixed Errors Report</a>
            <form method="POST" action="{{ route('settings.errors.clear') }}" class="d-inline">
                @csrf
                <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Clear the raw laravel.log file?')">Clear Log</button>
            </form>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-4">
        <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="text-muted small">Open Errors</div><div class="h4 mb-0 text-danger">{{ $counts['open'] }}</div></div>
            <i data-feather="alert-triangle" class="text-danger"></i>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="text-muted small">Fixed Errors</div><div class="h4 mb-0 text-success">{{ $counts['fixed'] }}</div></div>
            <i data-feather="check-circle" class="text-success"></i>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="text-muted small">Total Captured</div><div class="h4 mb-0">{{ $counts['total'] }}</div></div>
            <i data-feather="activity"></i>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
        <h5 class="card-title mb-0">Captured Errors</h5>
        <div class="btn btn-sm-group btn-group-sm">
            @foreach(['open' => 'Open', 'fixed' => 'Fixed', 'all' => 'All'] as $key => $label)
                <a href="{{ route('settings.errors', ['status' => $key]) }}" class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline-primary' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr><th>#</th><th>Status</th><th>Error</th><th>Location</th><th>Request</th><th>Hits</th><th>Last Seen</th><th>Action</th></tr>
                </thead>
                <tbody>
                @forelse($errorLogs as $error)
                    <tr>
                        <td>{{ $error->id }}</td>
                        <td>
                            @if($error->isFixed())
                                <span class="badge bg-success">Fixed</span>
                            @else
                                <span class="badge bg-danger">Open</span>
                            @endif
                        </td>
                        <td style="min-width:260px">
                            <div class="fw-semibold">{{ $error->class }}</div>
                            <div class="text-muted small" style="max-width:420px;white-space:normal;">{{ $error->shortMessage(180) }}</div>
                            @if($error->resolution_note)
                                <div class="small text-success mt-1"><i class="fa fa-check"></i> {{ $error->resolution_note }}</div>
                            @endif
                        </td>
                        <td class="small" style="min-width:180px">
                            <div class="text-break">{{ $error->file }}</div>
                            <div class="text-muted">line {{ $error->line }}</div>
                        </td>
                        <td class="small" style="min-width:160px">
                            <div>{{ $error->method }}</div>
                            <div class="text-break text-muted">{{ $error->url }}</div>
                        </td>
                        <td><span class="badge bg-light text-dark">{{ $error->occurrences }}</span></td>
                        <td class="small">{{ optional($error->updated_at)->diffForHumans() }}</td>
                        <td style="min-width:220px">
                            @if($error->isFixed())
                                <div class="small text-muted mb-1">Fixed {{ optional($error->resolved_at)->format('Y-m-d H:i') }}</div>
                                <form method="POST" action="{{ route('settings.errors.reopen', $error) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-warning">Reopen</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('settings.errors.fix', $error) }}">
                                    @csrf
                                    <input type="text" name="resolution_note" class="form-control form-control-sm mb-1" placeholder="Fix note (optional)">
                                    <button class="btn btn-sm btn-success">Mark as Fixed</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No errors captured for this filter.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($errorLogs->hasPages())
        <div class="card-footer pb-0">{{ $errorLogs->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

<div class="card">
    <div class="card-header"><h5 class="card-title mb-0">Raw Laravel Log</h5></div>
    <div class="card-body">
        <div class="small text-muted mb-2">Log: {{ $logPath }} {{ $exists ? '' : '(not found)' }}</div>
        <details>
            <summary class="mb-2 text-primary" style="cursor:pointer;">Show last log lines</summary>
            <pre style="max-height:50vh;overflow:auto;background:#111;color:#ddd;padding:12px;border-radius:6px;font-size:12px;white-space:pre-wrap;">@forelse($lines as $line){{ $line }}
@empty No log lines found.
@endforelse</pre>
        </details>
    </div>
</div>
@endsection
