@php
    $extendedTotal = $invoice->lines->sum(fn ($line) => (float) $line->extended_price);
    $vatTotal = $invoice->lines->sum(fn ($line) => (float) $line->vat_amount);
    $grandTotal = $invoice->lines->sum(fn ($line) => (float) $line->total);
    $money = fn ($value) => number_format((float) $value, 2);
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }} - Thermal 80mm</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background: #eef1f4;
            color: #000;
            font-family: "Courier New", monospace;
            font-size: 11px;
            margin: 0;
            padding: 12px;
        }

        .toolbar {
            margin: 0 auto 10px;
            max-width: 80mm;
            text-align: right;
        }

        .toolbar button,
        .toolbar a {
            background: #0d6efd;
            border: 0;
            border-radius: 4px;
            color: #fff;
            cursor: pointer;
            display: inline-block;
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin-left: 4px;
            padding: 6px 10px;
            text-decoration: none;
        }

        .toolbar a {
            background: #6c757d;
        }

        .receipt {
            background: #fff;
            margin: 0 auto;
            max-width: 80mm;
            padding: 4mm 3mm;
            width: 80mm;
        }

        .center {
            text-align: center;
        }

        .brand {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .muted {
            color: #444;
            font-size: 10px;
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        td {
            padding: 2px 0;
            vertical-align: top;
        }

        .num {
            text-align: right;
            white-space: nowrap;
        }

        .item-name {
            font-weight: bold;
        }

        .item-meta {
            color: #333;
            font-size: 10px;
        }

        .grand {
            border-top: 1px solid #000;
            font-size: 13px;
            font-weight: bold;
        }

        .footer {
            font-size: 10px;
            margin-top: 8px;
            text-align: center;
        }

        @page {
            margin: 0;
            size: 80mm auto;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .toolbar {
                display: none;
            }

            .receipt {
                margin: 0;
                max-width: none;
                padding: 2mm;
                width: 80mm;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar">
        <a href="{{ route('invoice.show', $invoice->invoice_id) }}">Back</a>
        <button type="button" onclick="window.print()">Print 80mm</button>
    </div>

    <div class="receipt">
        <div class="center">
            <div class="brand">KhanLedger</div>
            <div class="muted">Digital Invoicing Software</div>
            <div class="muted">{{ $invoice->org_id ?: '' }}</div>
        </div>

        <div class="divider"></div>

        <table>
            <tr>
                <td>Invoice</td>
                <td class="num">{{ $invoice->invoice_number }}</td>
            </tr>
            <tr>
                <td>Date</td>
                <td class="num">{{ $invoice->invoice_date }}</td>
            </tr>
            <tr>
                <td>Customer</td>
                <td class="num">{{ $invoice->customer_name }}</td>
            </tr>
            <tr>
                <td>Customer No</td>
                <td class="num">{{ $invoice->customer_number }}</td>
            </tr>
            @if ($invoice->soc_no)
                <tr>
                    <td>SOC</td>
                    <td class="num">{{ $invoice->soc_no }}</td>
                </tr>
            @endif
        </table>

        <div class="divider"></div>

        <table>
            @forelse ($invoice->lines as $line)
                <tr>
                    <td colspan="2" class="item-name">{{ $line->item_description ?: $line->item_code }}</td>
                </tr>
                <tr>
                    <td class="item-meta">{{ $line->quantity }} x {{ $money($line->unit_price) }}</td>
                    <td class="num">{{ $money($line->total) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="center">No invoice lines found.</td>
                </tr>
            @endforelse
        </table>

        <div class="divider"></div>

        <table>
            <tr>
                <td>Subtotal</td>
                <td class="num">{{ $money($extendedTotal) }}</td>
            </tr>
            <tr>
                <td>Tax</td>
                <td class="num">{{ $money($vatTotal) }}</td>
            </tr>
            <tr class="grand">
                <td>Total</td>
                <td class="num">{{ $money($grandTotal) }}</td>
            </tr>
        </table>

        <div class="divider"></div>

        <div class="center" style="margin:8px 0;">
            {!! $invoice->qrSvg(100) !!}
            <div class="muted">Scan to pay</div>
        </div>

        <div class="center muted">
            Payment: {{ $invoice->payment_term ?: 'As agreed' }} | Status: {{ $invoice->paymentStatus() }}<br>
            Balance due: {{ $money($invoice->balanceDue()) }}<br>
            Thank you for your business.
        </div>

        <div class="footer">Computer-generated receipt</div>
    </div>
</body>

</html>
