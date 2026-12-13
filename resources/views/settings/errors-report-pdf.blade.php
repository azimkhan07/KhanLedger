<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Fixed Errors Report</title>
    <style>
        @page { margin: 22px; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #111827; margin: 0; font-size: 10px; }
        .top { border-bottom: 2px solid #111827; padding-bottom: 10px; margin-bottom: 12px; }
        .brand { font-size: 18px; font-weight: 700; }
        .muted { color: #6b7280; }
        h1 { margin: 2px 0 0; font-size: 15px; text-transform: uppercase; letter-spacing: 1px; }
        .meta { display: flex; justify-content: space-between; margin: 10px 0 14px; }
        .meta div { width: 32%; border: 1px solid #d1d5db; padding: 8px; background: #f9fafb; }
        .meta strong { display: block; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 5px 6px; vertical-align: top; }
        th { background: #e5e7eb; text-align: left; font-size: 9px; text-transform: uppercase; }
        .footer { margin-top: 14px; color: #6b7280; font-size: 9px; text-align: right; }
    </style>
</head>
<body>
    <div class="top">
        <div class="brand">{{ config('app.name', 'KhanLedger') }}</div>
        <h1>Fixed Errors Report</h1>
    </div>

    <div class="meta">
        <div>
            <span class="muted">Errors Fixed</span>
            <strong>{{ $summary['fixed'] }}</strong>
        </div>
        <div>
            <span class="muted">Occurrences Resolved</span>
            <strong>{{ $summary['occurrences'] }}</strong>
        </div>
        <div>
            <span class="muted">Period</span>
            <strong>{{ optional($summary['from'])->format('Y-m-d') ?? 'All' }} &rarr; {{ optional($summary['to'])->format('Y-m-d') ?? 'All' }}</strong>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Fixed At</th>
                <th>Error</th>
                <th>Location</th>
                <th>Occurrences</th>
                <th>Resolved By</th>
                <th>Note</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($errors as $error)
                <tr>
                    <td>{{ $error->id }}</td>
                    <td>{{ optional($error->resolved_at)->format('Y-m-d H:i') }}</td>
                    <td>
                        <strong>{{ $error->class }}</strong><br>
                        {{ $error->shortMessage(160) }}
                    </td>
                    <td>{{ $error->file }}<br>line {{ $error->line }}</td>
                    <td>{{ $error->occurrences }}</td>
                    <td>{{ $error->resolver->name ?? '-' }}</td>
                    <td>{{ $error->resolution_note ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:18px;">No fixed errors in this period.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        {{ config('app.name', 'KhanLedger') }} · Generated {{ now()->format('Y-m-d H:i:s') }}
    </div>
</body>
</html>
