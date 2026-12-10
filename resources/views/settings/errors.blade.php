@extends('layouts.app')
@section('title','System Errors - Super Admin')
@section('content')
<div class="page-header"><div class="row align-items-center"><div class="col"><h3 class="page-title">System Errors / Bug Log</h3><p class="text-muted mb-0">Visible only to super admin. Use this for support/debug when clients report issues.</p></div>
<div class="col-auto"><form method="POST" action="{{ route('settings.errors.clear') }}">@csrf<button class="btn btn-sm btn-outline-danger" onclick="return confirm('Clear log?')">Clear Log</button></form></div></div></div>
<div class="card"><div class="card-body">
    <div class="small text-muted mb-2">Log: {{ $logPath }} {{ $exists ? '' : '(not found)' }}</div>
    <pre style="max-height:65vh;overflow:auto;background:#111;color:#ddd;padding:12px;border-radius:6px;font-size:12px;white-space:pre-wrap;">@forelse($lines as $line){{ $line }}
@empty No errors/log lines found.
@endforelse</pre>
</div></div>
@endsection
