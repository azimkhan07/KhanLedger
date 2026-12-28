@extends('layouts.app')

@section('title', 'Add Payment - KhanLedger')

@section('content')
    <form method="POST" action="{{ route('payment.store') }}" data-ajax-form>
        @csrf
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title text-primary">Add New Payment
                            <span style="float: right;">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i data-feather="save"></i> Save
                                </button>
                            </span>
                        </h5>
                    </div>
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="row">
                            <div class="col-md-12">
                                <h6>Payment Details</h6>
                                <hr>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Type <span class="text-danger">*</span></label>
                                    <select class="form-control form-control-sm" name="payment_type" id="payment_type">
                                        @php $defaultType = request('bill') ? 'payment' : 'receipt'; @endphp
                                        <option value="receipt" {{ old('payment_type',$defaultType)==='receipt'?'selected':'' }}>Receipt In (from Customer)</option>
                                        <option value="payment" {{ old('payment_type',$defaultType)==='payment'?'selected':'' }}>Payment Out (to Supplier)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Payment Number <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="payment_number"
                                        value="{{ old('payment_number') }}" required />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Payment Date</label>
                                    <input type="date" class="form-control form-control-sm" name="payment_date"
                                        value="{{ old('payment_date', date('Y-m-d')) }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Payment Method</label>
                                    <select class="form-control form-control-sm" name="payment_method" id="payment_method">
                                        @foreach(($methods ?? []) as $m)
                                            <option value="{{ $m }}" {{ old('payment_method')===$m?'selected':'' }}>{{ $m }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Payment Status</label>
                                    <select class="form-control form-control-sm" name="payment_status" id="payment_status">
                                        @foreach(['Completed','Pending','Failed'] as $ps)
                                            <option value="{{ $ps }}" {{ old('payment_status')===$ps?'selected':'' }}>{{ $ps }}</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted" id="payment-status-hint">Only Completed payments settle the invoice &amp; post a voucher.</small>
                                </div>
                            </div>
                            <div class="col-md-3 method-upi d-none">
                                <div class="form-group">
                                    <label>UPI UTR / Reference No.</label>
                                    <input type="text" class="form-control form-control-sm" name="utr_number"
                                        id="utr_number" value="{{ old('utr_number') }}" placeholder="Enter UTR" />
                                </div>
                            </div>
                            <div class="col-md-3 method-card d-none">
                                <div class="form-group">
                                    <label>Card Transaction ID</label>
                                    <input type="text" class="form-control form-control-sm" name="transaction_id"
                                        id="transaction_id" value="{{ old('transaction_id') }}" placeholder="Enter Transaction ID" />
                                </div>
                            </div>
                            <div class="col-md-3 method-ref d-none">
                                <div class="form-group">
                                    <label>Reference / Cheque No.</label>
                                    <input type="text" class="form-control form-control-sm" name="reference_no"
                                        id="reference_no" value="{{ old('reference_no') }}" />
                                </div>
                            </div>
                            <div class="col-md-3 method-gateway d-none">
                                <div class="form-group">
                                    <label>Gateway Status</label>
                                    <select class="form-control form-control-sm" name="gateway_status" id="gateway_status">
                                        @foreach(['Success','Pending','Failed'] as $gs)
                                            <option value="{{ $gs }}" {{ old('gateway_status', 'Success')===$gs?'selected':'' }}>{{ $gs }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Country</label>
                                    <select class="form-control form-control-sm" name="country_code" id="country_code">
                                        @foreach(($countries ?? []) as $code => $cfg)
                                            <option value="{{ $code }}"
                                                data-tax-id="{{ $cfg['tax_id_label'] }}"
                                                data-tax-no="{{ $cfg['tax_no_label'] }}"
                                                data-tax-rate="{{ $cfg['tax_rate_label'] ?? 'Tax Rate %' }}"
                                                data-tax-mode="{{ $cfg['tax_mode'] ?? 'vat' }}"
                                                data-currency="{{ $cfg['currency'] }}"
                                                {{ ($selectedCountry ?? 'OTHER') === $code ? 'selected' : '' }}>{{ $cfg['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Due Date</label>
                                    <input type="date" class="form-control form-control-sm" name="due_date"
                                        value="{{ old('due_date', date('Y-m-d')) }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>PO / Ref No.</label>
                                    <input type="text" class="form-control form-control-sm" name="po_no" id="po_no"
                                        value="{{ old('po_no') }}" />
                                </div>
                            </div>
                            <div class="col-md-6 receipt-only-hide">
                                <div class="form-group">
                                    <label>Vendor Bill (for payment out)</label>
                                    <select class="form-control form-control-sm" id="bill-select">
                                        <option value="">Select bill (optional)</option>
                                        @foreach(($bills ?? []) as $b)
                                            <option value="{{ $b->bill_number }}" data-supplier="{{ $b->supplier_name }}" data-number="{{ $b->supplier_number }}" data-total="{{ $b->total }}" data-tax="{{ $b->tax_amount }}" data-subtotal="{{ $b->subtotal }}">{{ $b->bill_number }} - {{ $b->supplier_name }} ({{ number_format((float)$b->total,2) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6 receipt-only">
                                <div class="form-group">
                                    <label>Invoice (for receipt)</label>
                                    <select class="form-control form-control-sm" id="invoice-select">
                                        <option value="">Select Invoice</option>
                                        @foreach ($invoices as $invoice)
                                            <option value="{{ $invoice->invoice_number }}"
                                                data-number="{{ $invoice->customer_number }}"
                                                data-name="{{ $invoice->customer_name }}"
                                                data-term="{{ $invoice->payment_term }}"
                                                data-vat="{{ $invoice->vat_number }}"
                                                data-ext="{{ $invoice->extended_total }}"
                                                data-vat-amount="{{ $invoice->vat_total }}"
                                                data-total="{{ $invoice->grand_total }}"
                                                data-paid="{{ number_format((float)($paidByInvoice[$invoice->invoice_number] ?? 0), 2, '.', '') }}">
                                                {{ $invoice->invoice_number }} - {{ $invoice->customer_name }} (Due: {{ number_format(max(0, (float)$invoice->grand_total - (float)($paidByInvoice[$invoice->invoice_number] ?? 0)), 2) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3 receipt-only">
                                <div class="form-group">
                                    <label>Invoice Number</label>
                                    <input type="text" class="form-control form-control-sm" name="invoice_number"
                                        id="invoice_number" value="{{ old('invoice_number') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label id="lbl_party_no">Customer/Supplier No.</label>
                                    <input type="text" class="form-control form-control-sm" name="supplier_number"
                                        id="supplier_number" value="{{ old('supplier_number') }}" />
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label id="lbl_party_name">Customer/Supplier Name</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" class="form-control form-control-sm" name="supplier_name"
                                            id="supplier_name" value="{{ old('supplier_name') }}" />
                                        <div class="input-group-append receipt-only-hide">
                                            <select class="form-control form-control-sm" id="supplier-select" style="max-width:220px">
                                                <option value="">Pick supplier</option>
                                                @foreach(($suppliers ?? []) as $s)
                                                    <option value="{{ $s->supplier_name }}" data-number="{{ $s->supplier_number }}" data-term="{{ $s->payment_term }}" data-tax="{{ $s->tax_reg_number }}">{{ $s->supplier_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Payment Term</label>
                                    <input type="text" class="form-control form-control-sm" name="payment_term"
                                        id="payment_term"
                                        value="{{ old('payment_term', $preferences['payment_term'] ?? '') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label id="lbl_tax_id">VAT / Tax ID</label>
                                    <input type="text" class="form-control form-control-sm" name="vat_number"
                                        id="vat_number" value="{{ old('vat_number') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label id="lbl_tax_reg">Tax Registration No.</label>
                                    <input type="text" class="form-control form-control-sm" name="tax_reg_number" id="tax_reg_number"
                                        value="{{ old('tax_reg_number') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Organization ID</label>
                                    <input type="text" class="form-control form-control-sm" name="org_id"
                                        value="{{ old('org_id', $preferences['org_id'] ?? '') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Extended Price</label>
                                    <input type="text" class="form-control form-control-sm" name="extended_price"
                                        id="extended_price" value="{{ old('extended_price') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label id="lbl_tax_rate">Tax Rate</label>
                                    <input type="text" class="form-control form-control-sm" name="vat_rate"
                                        id="vat_rate" value="{{ old('vat_rate') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label id="lbl_tax_amount">Tax Amount</label>
                                    <input type="text" class="form-control form-control-sm" name="vat_amount"
                                        id="vat_amount" value="{{ old('vat_amount') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Amount / Total <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0.01" class="form-control form-control-sm" name="total"
                                        id="total" value="{{ old('total') }}" required />
                                    <small class="text-muted" id="invoice-balance-hint"></small>
                                </div>
                            </div>
                            <div class="col-md-9">
                                <div class="form-group">
                                    <label>Note</label>
                                    <input type="text" class="form-control form-control-sm" name="note" value="{{ old('note') }}" placeholder="Optional note / reference" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        $(function() {
            const gatewayMethods = @json($gatewayMethods ?? []);
            const creditMethods = @json($creditMethods ?? []);

            function applyCountryLabels() {
                const opt = $('#country_code').find('option:selected');
                $('#lbl_tax_id').text(opt.data('tax-id') || 'VAT / Tax ID');
                $('#lbl_tax_reg').text(opt.data('tax-no') || 'Tax Registration No.');
                $('#lbl_tax_rate').text((opt.data('tax-rate') || 'Tax Rate %'));
                $('#lbl_tax_amount').text((opt.data('tax-mode') === 'gst') ? 'GST Amount' : 'Tax Amount');
            }

            function syncType() {
                const isReceipt = $('#payment_type').val() !== 'payment';
                $('.receipt-only').toggle(isReceipt);
                $('.receipt-only-hide').toggle(!isReceipt);
                $('#lbl_party_name').text(isReceipt ? 'Customer Name' : 'Supplier Name');
                $('#lbl_party_no').text(isReceipt ? 'Customer No.' : 'Supplier No.');
                syncMethod();
            }

            function syncMethod() {
                const method = $('#payment_method').val();
                const isUpi = method === 'UPI';
                const isCard = method === 'Card';
                const isGateway = gatewayMethods.includes(method);
                const isCredit = creditMethods.includes(method);
                const needsRef = ['Bank Transfer', 'Cheque'].includes(method);
                const isReceipt = $('#payment_type').val() !== 'payment';

                $('.method-upi').toggleClass('d-none', !(isReceipt && isUpi));
                $('.method-card').toggleClass('d-none', !(isReceipt && isCard));
                $('.method-ref').toggleClass('d-none', !(isReceipt && needsRef));
                $('.method-gateway').toggleClass('d-none', !(isReceipt && isGateway));

                $('#utr_number').prop('required', isReceipt && isUpi);
                $('#transaction_id').prop('required', isReceipt && isCard);

                if (isCredit && isReceipt) {
                    $('#payment_status').val('Pending');
                } else if (isGateway && isReceipt) {
                    $('#payment_status').val($('#gateway_status').val() === 'Success' ? 'Completed' : 'Pending');
                } else if (isReceipt) {
                    $('#payment_status').val('Completed');
                }

                $('#payment-status-hint').text(isCredit
                    ? 'Book / Khata entry stays pending until the customer pays; no cash voucher is posted yet.'
                    : 'Only Completed payments settle the invoice & post the contra account voucher.');
            }

            $('#country_code').on('change', applyCountryLabels);
            $('#payment_type').on('change', syncType);
            $('#payment_method').on('change', syncMethod);
            $('#gateway_status').on('change', syncMethod);
            $('#supplier-select').on('change', function(){
                const o=$(this).find('option:selected');
                if(!o.val()) return;
                $('#supplier_name').val(o.val());
                $('#supplier_number').val(o.data('number')||'');
                $('#payment_term').val(o.data('term')||'');
                $('#tax_reg_number').val(o.data('tax')||'');
            });
            $('#bill-select').on('change', function(){
                const o=$(this).find('option:selected');
                if(!o.val()) return;
                $('#po_no').val(o.val());
                $('#supplier_name').val(o.data('supplier')||'');
                $('#supplier_number').val(o.data('number')||'');
                $('#extended_price').val((parseFloat(o.data('subtotal'))||0).toFixed(2));
                $('#vat_amount').val((parseFloat(o.data('tax'))||0).toFixed(2));
                $('#total').val((parseFloat(o.data('total'))||0).toFixed(2));
            });
            applyCountryLabels();
            syncType();

            const presetBill = @json(request('bill'));
            if (presetBill) {
                $('#payment_type').val('payment').trigger('change');
                $('#bill-select').val(presetBill).trigger('change');
            }

            $('#invoice-select').on('change', function() {
                const opt = $(this).find('option:selected');
                const ext = parseFloat(opt.data('ext')) || 0;
                const vat = parseFloat(opt.data('vat-amount')) || 0;
                const total = parseFloat(opt.data('total')) || 0;
                const paid = parseFloat(opt.data('paid')) || 0;
                const balance = Math.max(0, total - paid);
                const rate = ext > 0 ? (vat / ext) * 100 : 0;

                $('#invoice_number').val(opt.val() || '');
                $('#supplier_number').val(opt.data('number') || '');
                $('#supplier_name').val(opt.data('name') || '');
                $('#payment_term').val(opt.data('term') || '');
                $('#vat_number').val(opt.data('vat') || '');
                $('#extended_price').val(ext.toFixed(2));
                $('#vat_rate').val(rate.toFixed(2));
                $('#vat_amount').val(vat.toFixed(2));
                $('#total').val(balance.toFixed(2));
                $('#invoice-balance-hint').text(opt.val() ? ('Invoice due: ' + balance.toFixed(2)) : '');
            });

            const preselectedInvoice = @json($preselectedInvoice ?? '');
            if (preselectedInvoice) {
                $('#invoice-select').val(preselectedInvoice).trigger('change');
            }
        });
    </script>
@endpush
