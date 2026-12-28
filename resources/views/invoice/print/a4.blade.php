@php
    $currency = auth()->user()->preferences['currency'] ?? '';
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
    <title>Invoice {{ $invoice->invoice_number }} - A4</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background: #eef1f4;
            color: #17202a;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 20px;
        }

        .toolbar {
            margin: 0 auto 12px;
            max-width: 210mm;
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
            font-size: 13px;
            margin-left: 6px;
            padding: 7px 14px;
            text-decoration: none;
        }

        .toolbar a {
            background: #6c757d;
        }

        .sheet {
            background: #fff;
            margin: 0 auto;
            max-width: 210mm;
            min-height: 297mm;
            padding: 18mm;
        }

        .header {
            align-items: flex-start;
            border-bottom: 2px solid #17202a;
            display: flex;
            justify-content: space-between;
            padding-bottom: 12px;
        }

        .brand h1 {
            font-size: 22px;
            letter-spacing: .04em;
            margin: 0;
            text-transform: uppercase;
        }

        .brand p,
        .invoice-meta p {
            margin: 3px 0;
        }

        .invoice-meta {
            text-align: right;
        }

        .invoice-meta h2 {
            color: #0d6efd;
            font-size: 18px;
            letter-spacing: .12em;
            margin: 0 0 6px;
            text-transform: uppercase;
        }

        .info-grid {
            display: grid;
            gap: 16px;
            grid-template-columns: 1fr 1fr;
            margin: 18px 0;
        }

        .info-box {
            border: 1px solid #d9dee3;
            border-radius: 4px;
            padding: 10px 12px;
        }

        .info-box h3 {
            color: #5c636a;
            font-size: 9px;
            letter-spacing: .12em;
            margin: 0 0 7px;
            text-transform: uppercase;
        }

        .info-box p {
            margin: 2px 0;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        th,
        td {
            border-bottom: 1px solid #e4e8ec;
            padding: 7px 6px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f3f5f7;
            font-size: 9px;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        td.num,
        th.num {
            text-align: right;
        }

        .totals {
            margin-left: auto;
            margin-top: 12px;
            width: 42%;
        }

        .totals td {
            border-bottom: 0;
            padding: 4px 6px;
        }

        .totals tr.grand td {
            border-top: 2px solid #17202a;
            font-size: 14px;
            font-weight: bold;
            padding-top: 8px;
        }

        .bank {
            border-top: 1px solid #d9dee3;
            margin-top: 18px;
            padding-top: 12px;
        }

        .bank h3 {
            color: #5c636a;
            font-size: 9px;
            letter-spacing: .12em;
            margin: 0 0 6px;
            text-transform: uppercase;
        }

        .qr-block {
            border: 1px solid #d9dee3;
            border-radius: 4px;
            padding: 8px;
            text-align: center;
            width: 140px;
        }

        .qr-block svg {
            height: 110px;
            width: 110px;
        }

        .bank-wrap {
            align-items: flex-start;
            display: flex;
            gap: 18px;
            justify-content: space-between;
        }

        .footer {
            color: #7b8794;
            font-size: 10px;
            margin-top: 28px;
            text-align: center;
        }

        @page {
            margin: 0;
            size: A4;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .toolbar {
                display: none;
            }

            .sheet {
                max-width: none;
                min-height: 0;
                padding: 14mm;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar">
        <a href="{{ route('invoice.show', $invoice->invoice_id) }}">Back</a>
        <button type="button" onclick="window.print()">Print A4</button>
    </div>

    <div class="sheet">
        <div class="header">
            <div class="brand">
                <h1>KhanLedger</h1>
                <p>Digital Invoicing Software</p>
                <p>Organization: {{ $invoice->org_id ?: '-' }}</p>
            </div>
            <div class="invoice-meta">
                <h2>Invoice</h2>
                <p><strong>No:</strong> {{ $invoice->invoice_number }}</p>
                <p><strong>Date:</strong> {{ $invoice->invoice_date }}</p>
                <p><strong>Due:</strong> {{ $invoice->due_date }}</p>
                <p><strong>SOC:</strong> {{ $invoice->soc_no ?: '-' }}</p>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-box">
                <h3>Bill To</h3>
                <p><strong>{{ $invoice->customer_name ?: '-' }}</strong></p>
                <p>Customer No: {{ $invoice->customer_number ?: '-' }}</p>
                @php($ic = \App\Support\CountryConfig::get($invoice->country_code ?? ''))
                <p>{{ $ic['tax_id_label'] }}: {{ $invoice->vat_number ?: '-' }}</p>
                <p>{{ $ic['tax_no_label'] }}: {{ $invoice->tax_reg_number ?: '-' }}</p>
            </div>
            <div class="info-box">
                <h3>Payment</h3>
                <p>Payment Term: {{ $invoice->payment_term ?: '-' }}</p>
                <p>Bank: {{ $invoice->bank_name ?: '-' }}</p>
                <p>Account: {{ $invoice->account_number ?: '-' }}</p>
                <p>IBAN: {{ $invoice->iban ?: '-' }}</p>
                <p>{{ \App\Support\CountryConfig::get($invoice->country_code ?? '')['bank_code_label'] ?? 'SWIFT / Bank Code' }}: {{ $invoice->swift_code ?: '-' }}</p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>Description</th>
                    <th class="num">Qty</th>
                    <th class="num">Unit Price</th>
                    <th class="num">VAT</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoice->lines as $line)
                    <tr>
                        <td>{{ $line->line_number }}</td>
                        <td>{{ $line->item_code }}</td>
                        <td>{{ $line->item_description }}</td>
                        <td class="num">{{ $line->quantity }}</td>
                        <td class="num">{{ $money($line->unit_price) }}</td>
                        <td class="num">{{ $money($line->vat_amount) }}</td>
                        <td class="num">{{ $money($line->total) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">No invoice lines found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="totals">
            <tr>
                <td>Subtotal</td>
                <td class="num">{{ $currency }} {{ $money($extendedTotal) }}</td>
            </tr>
            <tr>
                <td>Tax</td>
                <td class="num">{{ $currency }} {{ $money($vatTotal) }}</td>
            </tr>
            <tr class="grand">
                <td>Grand Total</td>
                <td class="num">{{ $currency }} {{ $money($grandTotal) }}</td>
            </tr>
        </table>

        <div class="bank bank-wrap">
            <div>
                <h3>Bank Details</h3>
                <p>{{ $invoice->bank_name ?: 'Not provided' }} | Account: {{ $invoice->account_number ?: '-' }} | IBAN:
                    {{ $invoice->iban ?: '-' }} | {{ \App\Support\CountryConfig::get($invoice->country_code ?? '')['bank_code_label'] ?? 'SWIFT / Bank Code' }}: {{ $invoice->swift_code ?: '-' }}</p>
                <p><strong>Payment status:</strong> {{ $invoice->paymentStatus() }} | <strong>Paid:</strong> {{ $money($invoice->paidAmount()) }} | <strong>Balance due:</strong> {{ $money($invoice->balanceDue()) }}</p>
            </div>
            <div class="qr-block">
                {!! $invoice->qrSvg(110) !!}
                <div style="font-size:9px;margin-top:4px;">Scan to pay</div>
            </div>
        </div>

        <div class="footer">
            This is a computer-generated invoice. Thank you for your business.
        </div>
    </div>
</body>

</html>
