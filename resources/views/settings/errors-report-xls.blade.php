<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Fixed Errors Report</title>
    <style>
        table { border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 4px 6px; }
        th { background: #e5e7eb; }
        .title { font-size: 16px; font-weight: bold; }
    </style>
</head>
<body>
    <table>
        <tr><td colspan="7" class="title">{{ config('app.name', 'KhanLedger') }} - Fixed Errors Report</td></tr>
        <tr><td colspan="3">Errors Fixed</td><td colspan="4">{{ $summary['fixed'] }}</td></tr>
        <tr><td colspan="3">Occurrences Resolved</td><td colspan="4">{{ $summary['occurrences'] }}</td></tr>
        <tr><td colspan="3">Period</td><td colspan="4">{{ optional($summary['from'])->format('Y-m-d') ?? 'All' }} to {{ optional($summary['to'])->format('Y-m-d') ?? 'All' }}</td></tr>
        <tr><td colspan="7">Generated: {{ now()->format('Y-m-d H:i:s') }}</td></tr>
    </table>
    <br>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Fixed At</th>
                <th>Error Class</th>
                <th>Message</th>
                <th>Location</th>
                <th>Occurrences</th>
                <th>Resolved By</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($errors as $error)
                <tr>
                    <td>{{ $error->id }}</td>
                    <td>{{ optional($error->resolved_at)->format('Y-m-d H:i') }}</td>
                    <td>{{ $error->class }}</td>
                    <td>{{ $error->shortMessage(300) }}</td>
                    <td>{{ $error->file }}:{{ $error->line }}</td>
                    <td>{{ $error->occurrences }}</td>
                    <td>{{ $error->resolver->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7">No fixed errors in this period.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
