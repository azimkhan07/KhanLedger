@php
    $debitTotal = (float) $voucher->entries->sum('debit');
    $creditTotal = (float) $voucher->entries->sum('credit');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $voucher->voucher_number }} - Voucher</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; color: #111827; margin: 0; padding: 24px; background: #f3f4f6; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 28px; border-radius: 8px; }
        .toolbar { max-width: 820px; margin: 0 auto 12px; text-align: right; }
        .toolbar button { padding: 8px 16px; border: 0; border-radius: 6px; background: #2563eb; color: #fff; cursor: pointer; }
        .top { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111827; padding-bottom: 12px; }
        .brand { font-size: 22px; font-weight: 700; }
        .muted { color: #6b7280; font-size: 12px; }
        .title { text-align: right; }
        .title h1 { margin: 0; font-size: 20px; text-transform: uppercase; letter-spacing: 1px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px; margin: 18px 0; font-size: 13px; }
        .meta div { display: flex; justify-content: space-between; border-bottom: 1px dashed #d1d5db; padding: 4px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { border: 1px solid #d1d5db; padding: 7px 9px; }
        th { background: #f9fafb; text-align: left; }
        .text-end { text-align: right; }
        tfoot td { font-weight: 700; background: #f9fafb; }
        .narration { margin-top: 16px; font-size: 13px; }
        .signatures { display: flex; justify-content: space-between; margin-top: 64px; font-size: 12px; }
        .signatures div { width: 30%; border-top: 1px solid #111827; padding-top: 6px; text-align: center; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .sheet { max-width: none; padding: 0; border-radius: 0; }
        }
        @if (!empty($pdf))
            body { background: #fff; padding: 0; }
            .sheet { max-width: none; padding: 0; border-radius: 0; }
        @endif
    </style>
</head>
<body>
    @if (empty($pdf))
        <div class="toolbar">
            <button onclick="window.print()">Print / Save PDF</button>
        </div>
    @endif

    <div class="sheet">
        <div class="top">
            <div>
                <div class="brand">{{ config('app.name', 'KhanLedger') }}</div>
                <div class="muted">Accounting Voucher</div>
            </div>
            <div class="title">
                <h1>{{ $voucher->voucher_type }} Voucher</h1>
                <div class="muted">{{ $voucher->voucher_number }}</div>
            </div>
        </div>

        <div class="meta">
            <div><span class="muted">Date</span><strong>{{ optional($voucher->voucher_date)->format('Y-m-d') }}</strong></div>
            <div><span class="muted">Reference</span><strong>{{ $voucher->reference_no ?: '-' }}</strong></div>
            <div><span class="muted">Created By</span><strong>{{ $voucher->creator?->name ?: '-' }}</strong></div>
            <div><span class="muted">Audit Status</span><strong>{{ $voucher->audit_status === 'sent' ? 'Sent for audit' : 'Pending' }}</strong></div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Account</th>
                    <th>Narration</th>
                    <th class="text-end">Debit</th>
                    <th class="text-end">Credit</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($voucher->entries as $entry)
                    <tr>
                        <td>{{ $entry->account?->code }} - {{ $entry->account?->name }}</td>
                        <td>{{ $entry->narration }}</td>
                        <td class="text-end">{{ $entry->debit > 0 ? number_format((float) $entry->debit, 2) : '-' }}</td>
                        <td class="text-end">{{ $entry->credit > 0 ? number_format((float) $entry->credit, 2) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" class="text-end">Total</td>
                    <td class="text-end">{{ number_format($debitTotal, 2) }}</td>
                    <td class="text-end">{{ number_format($creditTotal, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="narration">
            <strong>Narration:</strong> {{ $voucher->narration ?: '-' }}
        </div>

        <div class="signatures">
            <div>Prepared By</div>
            <div>Checked By</div>
            <div>Auditor</div>
        </div>
    </div>
</body>
</html>
