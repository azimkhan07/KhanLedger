@extends('layouts.app')

@section('title', 'Invoice Details - KhanLedger')

@push('styles')
    <style>
        label {
            font-weight: 200 !important;
        }

        .table thead tr th,
        .table tbody tr td {
            border: 1px solid #77777750;
        }
    </style>
@endpush

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Invoice Details</h3>
            </div>
            <div class="col-auto">
                <a href="{{ route('invoice.index') }}" class="btn btn-sm btn-outline-secondary me-1">
                    <i class="fa fa-angle-double-left"></i>
                </a>
                <a href="{{ route('invoice.create') }}" class="btn btn-sm btn-primary me-1">
                    <i class="fas fa-plus"></i>
                </a>
                @if ($voucher)
                    <a href="{{ route('accounting.vouchers.show', $voucher->id) }}" class="btn btn-sm btn-outline-success me-1"
                        title="Accounting Voucher">
                        <i class="fas fa-filKhanLedger-dollar"></i> Voucher
                    </a>
                @endif
                <a href="{{ route('payment.create', ['invoice' => $invoice->invoice_number]) }}" class="btn btn-sm btn-success me-1">
                    <i class="fas fa-credit-card"></i> Collect Payment
                </a>
                <a href="{{ route('invoice.print.a4', $invoice->invoice_id) }}" target="_blank"
                    class="btn btn-sm btn-outline-primary me-1" title="Print A4">
                    <i class="fas fa-print"></i> A4
                </a>
                <a href="{{ route('invoice.print.thermal', $invoice->invoice_id) }}" target="_blank"
                    class="btn btn-sm btn-outline-secondary" title="Print 80mm thermal">
                    <i class="fas fa-receipt"></i> 80mm
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <h6 class="text-primary">Invoice Details</h6>
                            <hr>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Invoice Number </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->invoice_number }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Invoice Date </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->invoice_date }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Due Date </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->due_date }}" readonly />
                            </div>
                        </div>
                    </div>
                    <div class="row" style="margin-top: -10px;">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>SOC Number </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->soc_no }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Customer Name </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->customer_name }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Customer Number </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->customer_number }}" readonly />
                            </div>
                        </div>
                    </div>
                    <div class="row" style="margin-top: -10px;">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Payment Term </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->payment_term }}" readonly />
                            </div>
                        </div>
                        @php($ic = \App\Support\CountryConfig::get($invoice->country_code ?? ''))
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ $ic['tax_id_label'] }}</label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->vat_number }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ $ic['tax_no_label'] }}</label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->tax_reg_number }}" readonly />
                            </div>
                        </div>
                    </div>
                    <div class="row" style="margin-top: -10px;">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Bank Name </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->bank_name }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Account Number </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->account_number }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>IBAN </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->iban }}" readonly />
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>{{ $ic['bank_code_label'] ?? 'SWIFT / Bank Code' }} </label>
                                <input type="text" class="form-control form-control-sm"
                                    value="{{ $invoice->swift_code }}" readonly />
                            </div>
                        </div>
                    </div>

                    <div class="row mt-2">
                        <div class="col-md-8">
                            <div class="card border-0 bg-light h-100">
                                <div class="card-body py-3">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <h6 class="text-primary mb-0">Payment Status (Auto from Collections)</h6>
                                        @php($pStatus = $invoice->paymentStatus())
                                        <span class="badge {{ $pStatus === 'Paid' ? 'bg-success' : ($pStatus === 'Partial' ? 'bg-warning text-dark' : 'bg-danger') }}">{{ $pStatus }}</span>
                                    </div>
                                    <div class="row">
                                        <div class="col-4"><small class="text-muted">Invoice Total</small><div class="fw-semibold">{{ number_format($invoice->computedTotal(), 2) }}</div></div>
                                        <div class="col-4"><small class="text-muted">Collected</small><div class="fw-semibold text-success">{{ number_format($invoice->paidAmount(), 2) }}</div></div>
                                        <div class="col-4"><small class="text-muted">Balance Due</small><div class="fw-semibold text-danger">{{ number_format($invoice->balanceDue(), 2) }}</div></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="card border-0 bg-light h-100">
                                <div class="card-body py-2">
                                    <img src="{{ route('invoice.qr', $invoice->invoice_id) }}" alt="Invoice QR"
                                        style="width:130px;height:130px;" />
                                    <div class="small text-muted">Scan to view / pay this invoice</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($invoice->payments->isNotEmpty())
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <h6 class="text-primary">Payment Collections</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Payment No.</th>
                                                <th>Method</th>
                                                <th>Reference (UTR / Txn ID)</th>
                                                <th>Gateway</th>
                                                <th>Status</th>
                                                <th class="text-end">Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($invoice->payments->sortByDesc('payment_id') as $payment)
                                                <tr>
                                                    <td>{{ $payment->payment_date }}</td>
                                                    <td>{{ $payment->payment_number }}</td>
                                                    <td>{{ $payment->payment_method ?: '-' }}</td>
                                                    <td>{{ $payment->referenceDetail() ?: '-' }}</td>
                                                    <td>{{ $payment->gateway_status ?: '-' }}</td>
                                                    <td><span class="badge {{ $payment->isCompleted() ? 'bg-success-light' : 'bg-warning-light' }}">{{ $payment->payment_status ?: 'Completed' }}</span></td>
                                                    <td class="text-end">{{ number_format((float) $payment->total, 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-12">
                            <h6 class="text-primary">Invoice Line Details</h6>
                            <hr>
                        </div>
                        <div class="col-md-12">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-hover">
                                    <thead>
                                        <tr class="alert-secondary">
                                            <th>Line Number</th>
                                            <th>Item Code</th>
                                            <th>Item Description</th>
                                            <th>Quantity</th>
                                            <th>Unit Price</th>
                                            <th>Extended Price</th>
                                            <th>Tax Rate</th>
                                            <th>Tax Amount</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($invoice->lines as $line)
                                            <tr>
                                                <td>{{ $line->line_number }}</td>
                                                <td>{{ $line->item_code }}</td>
                                                <td>{{ $line->item_description }}</td>
                                                <td>{{ $line->quantity }}</td>
                                                <td>{{ $line->unit_price }}</td>
                                                <td>{{ $line->extended_price }}</td>
                                                <td>{{ $line->vat_rate }}</td>
                                                <td>{{ $line->vat_amount }}</td>
                                                <td>{{ $line->total }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-center">No invoice lines found.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
