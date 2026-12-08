@php
    $grandDebit = (float) $vouchers->sum(fn ($voucher) => $voucher->entries->sum('debit'));
    $grandCredit = (float) $vouchers->sum(fn ($voucher) => $voucher->entries->sum('credit'));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Accounting Audit Report</title>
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
        tfoot td { font-weight: 700; background: #f3f4f6; }
        .text-end { text-align: right; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 3px; font-size: 8px; font-weight: 700; }
        .sent { background: #d1fae5; color: #065f46; }
        .pending { background: #fef3c7; color: #92400e; }
        .footer { margin-top: 14px; color: #6b7280; font-size: 9px; text-align: right; }
    </style>
</head>
<body>
    <div class="top">
        <div class="brand">{{ config('app.name', 'KhanLedger') }}</div>
        <h1>Accounting Audit Report</h1>
    </div>

    <div class="meta">
        <div>
            <span class="muted">Generated At</span>
            <strong>{{ $generatedAt->format('Y-m-d H:i') }}</strong>
        </div>
        <div>
            <span class="muted">Total Vouchers</span>
            <strong>{{ $vouchers->count() }}</strong>
        </div>
        <div>
            <span class="muted">Total Debit / Credit</span>
            <strong>{{ number_format($grandDebit, 2) }} / {{ number_format($grandCredit, 2) }}</strong>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Voucher No.</th>
                <th>Type</th>
                <th>Reference</th>
                <th>Account</th>
                <th class="text-end">Debit</th>
                <th class="text-end">Credit</th>
                <th>Narration</th>
                <th>Audit</th>
                <th>Sent At</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($vouchers as $voucher)
                @foreach ($voucher->entries as $entry)
                    <tr>
                        <td>{{ optional($voucher->voucher_date)->format('Y-m-d') }}</td>
                        <td>{{ $voucher->voucher_number }}</td>
                        <td>{{ $voucher->voucher_type }}</td>
                        <td>{{ $voucher->reference_no ?: '-' }}</td>
                        <td>{{ $entry->account?->code }} - {{ $entry->account?->name }}</td>
                        <td class="text-end">{{ $entry->debit > 0 ? number_format((float) $entry->debit, 2) : '-' }}</td>
                        <td class="text-end">{{ $entry->credit > 0 ? number_format((float) $entry->credit, 2) : '-' }}</td>
                        <td>{{ $entry->narration ?: $voucher->narration }}</td>
                        <td>
                            <span class="badge {{ $voucher->audit_status === 'sent' ? 'sent' : 'pending' }}">
                                {{ $voucher->audit_status === 'sent' ? 'Sent' : 'Pending' }}
                            </span>
                        </td>
                        <td>{{ optional($voucher->audit_sent_at)->format('Y-m-d H:i') ?: '-' }}</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="10" style="text-align: center; padding: 18px;">No vouchers found.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-end">Total</td>
                <td class="text-end">{{ number_format($grandDebit, 2) }}</td>
                <td class="text-end">{{ number_format($grandCredit, 2) }}</td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        {{ config('app.name', 'KhanLedger') }} · Generated {{ $generatedAt->format('Y-m-d H:i:s') }}
    </div>
</body>
</html>
