@extends('layouts.app')

@section('title', 'Add Invoice - KhanLedger')

@section('content')
    <form method="POST" action="{{ route('invoice.store') }}" data-ajax-form>
        @csrf
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title text-primary">Add New Invoice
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
                                <h6>Invoice Details</h6>
                                <hr>
                            </div>
                                                        <div class="col-md-4">
                                <div class="form-group">
                                    <label>Sales Order <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm" id="sales-order-select" required>
                                        <option value="">Select order number</option>
                                        @foreach(($salesOrders ?? []) as $so)
                                            <option value="{{ $so->soc_header_id }}">{{ $so->soc_number }} - {{ $so->customer_name ?: 'Customer' }}</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">Sirf order number select karein; details auto-fill.</small>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Invoice No.</label>
                                    <input type="text" class="form-control form-control-sm" name="invoice_number" id="invoice_number" value="{{ old('invoice_number') }}" readonly required />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Country</label>
                                    <input type="hidden" name="country_code" id="country_code_hidden" value="{{ $selectedCountry ?? 'OTHER' }}"><select class="form-control form-control-sm" id="country_code" disabled>
                                        @foreach(($countries ?? []) as $code => $cfg)
                                            <option value="{{ $code }}"
                                                data-tax-id="{{ $cfg['tax_id_label'] }}"
                                                data-tax-no="{{ $cfg['tax_no_label'] }}"
                                                data-tax-rate="{{ $cfg['tax_rate_label'] }}"
                                                data-currency="{{ $cfg['currency'] }}"
                                                data-bank-code="{{ $cfg['bank_code_label'] ?? 'SWIFT Code' }}"
                                                data-bank-account="{{ $cfg['bank_account_label'] ?? 'IBAN / Account No.' }}"
                                                data-tax-mode="{{ $cfg['tax_mode'] ?? 'vat' }}"
                                                data-tax-components='@json($cfg["tax_components"] ?? [["key"=>"vat","label"=>($cfg["tax_rate_label"] ?? "Tax %")]])'
                                                {{ ($selectedCountry ?? 'OTHER') === $code ? 'selected' : '' }}>{{ $cfg['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Invoice Date</label>
                                    <input type="date" class="form-control form-control-sm" name="invoice_date" readonly
                                        value="{{ old('invoice_date', date('Y-m-d')) }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Due Date</label>
                                    <input type="date" class="form-control form-control-sm" name="due_date" readonly
                                        value="{{ old('due_date', date('Y-m-d')) }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>SOC Number</label>
                                    <input type="text" class="form-control form-control-sm" name="soc_no" id="soc_no" value="{{ old('soc_no') }}" readonly />
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Customer</label>
                                    <select class="form-control form-control-sm" id="customer-select" disabled style="display:none">
                                        <option value="">Select Customer</option>
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->customer_id }}"
                                                data-number="{{ $customer->customer_number }}"
                                                data-name="{{ $customer->customer_name }}"
                                                data-term="{{ $customer->payment_term }}"
                                                data-vat="{{ $customer->tax_reg_number }}">
                                                {{ $customer->customer_number }} - {{ $customer->customer_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Customer Number</label>
                                    <input type="text" class="form-control form-control-sm" name="customer_number" id="customer_number" readonly
                                         value="{{ old('customer_number') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Customer Name</label>
                                    <input type="text" class="form-control form-control-sm" name="customer_name" id="customer_name" readonly
                                         value="{{ old('customer_name') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Payment Term</label>
                                    <input type="text" class="form-control form-control-sm" name="payment_term" id="payment_term" readonly
                                        
                                        value="{{ old('payment_term', $preferences['payment_term'] ?? '') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label id="lbl_tax_id">VAT / Tax ID</label>
                                    <input type="text" class="form-control form-control-sm" name="vat_number" id="vat_number" readonly
                                        value="{{ old('vat_number') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label id="lbl_tax_reg">Tax Registration No.</label>
                                    <input type="text" class="form-control form-control-sm" name="tax_reg_number" id="tax_reg_number" readonly
                                         value="{{ old('tax_reg_number') }}" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Organization ID</label>
                                    <input type="text" class="form-control form-control-sm" name="org_id" id="org_id" readonly
                                        value="{{ old('org_id', $preferences['org_id'] ?? '') }}" />
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <h6>Bank Details</h6>
                                <hr>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Bank</label>
                                    <select class="form-control form-control-sm" id="bank-select" disabled style="display:none">
                                        <option value="">Select Bank</option>
                                        @foreach ($banks as $bank)
                                            <option value="{{ $bank->bank_name }}"
                                                data-name="{{ $bank->bank_name }}"
                                                data-account="{{ $bank->account_number }}"
                                                data-iban="{{ $bank->iban }}"
                                                data-swift="{{ $bank->swift_code }}">
                                                {{ $bank->bank_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Bank Name</label>
                                    <input type="text" class="form-control form-control-sm" name="bank_name" id="bank_name" readonly
                                         value="{{ old('bank_name') }}" />
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label id="lbl_bank_account">Account Number / IBAN</label>
                                    <input type="text" class="form-control form-control-sm" name="account_number" id="account_number" readonly
                                         value="{{ old('account_number') }}" />
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>IBAN</label>
                                    <input type="text" class="form-control form-control-sm" name="iban" id="iban" readonly
                                         value="{{ old('iban') }}" />
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label id="lbl_bank_code">SWIFT / Bank Code</label>
                                    <input type="text" class="form-control form-control-sm" name="swift_code" id="swift_code" readonly
                                         value="{{ old('swift_code') }}" />
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <h6>Invoice Lines
                                    <span style="float: right;">
                                        <button id="add-line-button" type="button" style="display:none" disabled
                                            class="btn btn-sm btn-outline-primary"><i data-feather="plus"></i></button>
                                    </span>
                                </h6>
                                <hr>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="alert-secondary">
                                    <tr>
                                        <th>Line No.</th>
                                        <th>Item Code</th>
                                        <th>Item Description</th>
                                        <th>Qty</th>
                                        <th>Unit Price</th>
                                        <th>Ext. Price</th>
                                        <th id="th_tax_rate">Tax Rate %</th>
                                        <th id="th_tax_amount">Tax Amount</th>
                                        <th>Total</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="line-container">
                                    <tr>
                                        <td><input type="text" class="form-control form-control-sm"
                                                name="lines[0][line_number]" value="1" readonly></td>
                                        <td><input type="text" class="form-control form-control-sm"
                                                name="lines[0][item_code]" readonly></td>
                                        <td><input type="text" class="form-control form-control-sm"
                                                name="lines[0][item_description]" readonly></td>
                                        <td><input type="text" class="form-control form-control-sm line-qty"
                                                name="lines[0][quantity]"></td>
                                        <td><input type="text" class="form-control form-control-sm line-price"
                                                name="lines[0][unit_price]"></td>
                                        <td><input type="text" class="form-control form-control-sm line-ext"
                                                name="lines[0][extended_price]"></td>
                                        <td>
                                            <div class="tax-single-wrap">
                                                <input type="text" class="form-control form-control-sm line-vat-rate" name="lines[0][vat_rate]" placeholder="%" readonly>
                                            </div>
                                            <div class="tax-gst-wrap d-none">
                                                <div class="d-flex gap-1">
                                                    <input type="text" class="form-control form-control-sm line-cgst-rate" placeholder="CGST %">
                                                    <input type="text" class="form-control form-control-sm line-sgst-rate" placeholder="SGST %">
                                                </div>
                                                <small class="text-muted gst-hint"></small>
                                            </div>
                                        </td>
                                        <td><input type="text" class="form-control form-control-sm line-vat" name="lines[0][vat_amount]" readonly></td>
                                        <td><input type="text" class="form-control form-control-sm line-total"
                                                name="lines[0][total]"></td>
                                        <td><button type="button"
                                                class="btn btn-sm btn-outline-danger remove-line">&times;</button></td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="5" class="text-end">Totals</th>
                                        <th><input type="text" id="invoice-subtotal"
                                                class="form-control form-control-sm" readonly></th>
                                        <th></th>
                                        <th><input type="text" id="invoice-vat" class="form-control form-control-sm"
                                                readonly></th>
                                        <th><input type="text" id="invoice-grand" class="form-control form-control-sm"
                                                readonly></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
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
            const num = function(value) { return parseFloat(String(value || '').replace(/,/g, '')) || 0; };

            function currentTaxMode() {
                const opt = $('#country_code').find('option:selected');
                return (opt.data('tax-mode') || 'vat');
            }
            function syncTaxMode() {
                const gst = currentTaxMode() === 'gst';
                $('.tax-single-wrap').toggleClass('d-none', gst);
                $('.tax-gst-wrap').toggleClass('d-none', !gst);
            }
            function applyCountryLabels() {
                const opt = $('#country_code').find('option:selected');
                $('#lbl_tax_id').text(opt.data('tax-id') || 'VAT / Tax ID');
                $('#lbl_tax_reg').text(opt.data('tax-no') || 'Tax Registration No.');
                $('#lbl_bank_code').text(opt.data('bank-code') || 'SWIFT / Bank Code');
                $('#lbl_bank_account').text(opt.data('bank-account') || 'Account Number / IBAN');
                const rateLabel = opt.data('tax-rate') || 'Tax Rate %';
                $('#th_tax_rate').text(currentTaxMode() === 'gst' ? 'CGST % + SGST %' : rateLabel);
                $('#th_tax_amount').text(currentTaxMode() === 'gst' ? 'GST Amount' : 'Tax Amount');
                syncTaxMode();
                $('#line-container tr').each(function(){ recalcRow($(this)); });
                recalcTotals();
            }
            $('#country_code').on('change', applyCountryLabels);

            const recalcRow = function($row) {
                const qty = num($row.find('.line-qty').val());
                const price = num($row.find('.line-price').val());
                const ext = qty * price;
                let rate = 0;
                if (currentTaxMode() === 'gst') {
                    const cgst = num($row.find('.line-cgst-rate').val());
                    const sgst = num($row.find('.line-sgst-rate').val());
                    rate = cgst + sgst;
                    $row.find('.line-vat-rate').val(rate.toFixed(2));
                    $row.find('.gst-hint').text((cgst || sgst) ? ('CGST '+cgst.toFixed(2)+' + SGST '+sgst.toFixed(2)+' = '+rate.toFixed(2)+'%') : '');
                } else {
                    rate = num($row.find('.line-vat-rate').val());
                }
                const vat = ext * rate / 100;
                $row.find('.line-ext').val(ext.toFixed(2));
                $row.find('.line-vat').val(vat.toFixed(2));
                $row.find('.line-total').val((ext + vat).toFixed(2));
            };

            const recalcTotals = function() {
                let ext = 0;
                let vat = 0;
                let grand = 0;

                $('#line-container tr').each(function() {
                    ext += num($(this).find('.line-ext').val());
                    vat += num($(this).find('.line-vat').val());
                    grand += num($(this).find('.line-total').val());
                });

                $('#invoice-subtotal').val(ext.toFixed(2));
                $('#invoice-vat').val(vat.toFixed(2));
                $('#invoice-grand').val(grand.toFixed(2));
            };

            $(document).on('input', '.line-qty, .line-price, .line-vat-rate, .line-cgst-rate, .line-sgst-rate', function() {
                recalcRow($(this).closest('tr'));
                recalcTotals();
            });

            $('#customer-select').on('change', function() {
                const opt = $(this).find('option:selected');
                $('#customer_number').val(opt.data('number') || '');
                $('#customer_name').val(opt.data('name') || '');
                $('#payment_term').val(opt.data('term') || '');
                $('#tax_reg_number').val(opt.data('vat') || '');
            });

            $('#bank-select').on('change', function() {
                const opt = $(this).find('option:selected');
                $('#bank_name').val(opt.data('name') || '');
                $('#account_number').val(opt.data('account') || '');
                $('#iban').val(opt.data('iban') || '');
                $('#swift_code').val(opt.data('swift') || '');
            });

            let lineIndex = 1;

            $('#add-line-button').on('click', function() {
                const i = lineIndex++;
                const gst = currentTaxMode() === 'gst';
                const html = `
                    <tr>
                        <td><input type="text" class="form-control form-control-sm" name="lines[${i}][line_number]" value="${i + 1}"></td>
                        <td><input type="text" class="form-control form-control-sm" name="lines[${i}][item_code]"></td>
                        <td><input type="text" class="form-control form-control-sm" name="lines[${i}][item_description]"></td>
                        <td><input type="text" class="form-control form-control-sm line-qty" name="lines[${i}][quantity]"></td>
                        <td><input type="text" class="form-control form-control-sm line-price" name="lines[${i}][unit_price]"></td>
                        <td><input type="text" class="form-control form-control-sm line-ext" name="lines[${i}][extended_price]"></td>
                        <td>
                            <div class="tax-single-wrap ${gst ? 'd-none' : ''}">
                                <input type="text" class="form-control form-control-sm line-vat-rate" name="lines[${i}][vat_rate]" placeholder="%">
                            </div>
                            <div class="tax-gst-wrap ${gst ? '' : 'd-none'}">
                                <div class="d-flex gap-1">
                                    <input type="text" class="form-control form-control-sm line-cgst-rate" placeholder="CGST %">
                                    <input type="text" class="form-control form-control-sm line-sgst-rate" placeholder="SGST %">
                                </div>
                                <small class="text-muted gst-hint"></small>
                            </div>
                        </td>
                        <td><input type="text" class="form-control form-control-sm line-vat" name="lines[${i}][vat_amount]" readonly></td>
                        <td><input type="text" class="form-control form-control-sm line-total" name="lines[${i}][total]"></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger remove-line">&times;</button></td>
                    </tr>`;
                $('#line-container').append(html);
            });

            $(document).on('click', '.remove-line', function() {
                $(this).closest('tr').remove();
                recalcTotals();
            });

            function fillLines(lines){
                const $c = $('#line-container'); $c.empty();
                (lines && lines.length ? lines : []).forEach(function(l,i){
                    const ext = num(l.line_price || (num(l.quantity)*num(l.unit_price)));
                    const tax = num(l.line_tax);
                    const rate = ext>0 ? (tax/ext*100) : 0;
                    const total = num(l.line_total || (ext+tax));
                    $c.append(`<tr>
                        <td><input type="text" class="form-control form-control-sm" name="lines[${i}][line_number]" value="${i+1}" readonly></td>
                        <td><input type="text" class="form-control form-control-sm" name="lines[${i}][item_code]" value="${window.escapeHtml(l.item_code||'')}" readonly></td>
                        <td><input type="text" class="form-control form-control-sm" name="lines[${i}][item_description]" value="${window.escapeHtml(l.item_description||'')}" readonly></td>
                        <td><input type="text" class="form-control form-control-sm line-qty" name="lines[${i}][quantity]" value="${l.quantity||''}" readonly></td>
                        <td><input type="text" class="form-control form-control-sm line-price" name="lines[${i}][unit_price]" value="${l.unit_price||''}" readonly></td>
                        <td><input type="text" class="form-control form-control-sm line-ext" name="lines[${i}][extended_price]" value="${ext?ext.toFixed(2):''}" readonly></td>
                        <td><input type="text" class="form-control form-control-sm line-vat-rate" name="lines[${i}][vat_rate]" value="${rate?rate.toFixed(2):''}" readonly></td>
                        <td><input type="text" class="form-control form-control-sm line-vat" name="lines[${i}][vat_amount]" value="${tax?tax.toFixed(2):''}" readonly></td>
                        <td><input type="text" class="form-control form-control-sm line-total" name="lines[${i}][total]" value="${total?total.toFixed(2):''}" readonly></td>
                        <td></td></tr>`);
                });
                if(!lines || !lines.length){
                    $c.append('<tr><td colspan="10" class="text-muted text-center">Order select karein.</td></tr>');
                }
                recalcTotals();
            }

            $('#sales-order-select').on('change', function(){
                const id = $(this).val();
                if(!id){ fillLines([]); return; }
                window.axios.get('{{ url('/api/sales-orders') }}/' + id).then(function(res){
                    const so = res.data.data || res.data || {};
                    $('#invoice_number').val('INV-' + (so.soc_number || id));
                    $('#soc_no').val(so.soc_number || '');
                    $('#customer_number').val(so.customer_number || '');
                    $('#customer_name').val(so.customer_name || '');
                    $('#org_id').val(so.org_id || '');
                    if(so.country_code){ $('#country_code').val(so.country_code); $('#country_code_hidden').val(so.country_code); applyCountryLabels(); }
                    if(so.order_date){ $('#invoice_date').val(String(so.order_date).slice(0,10)); }
                    fillLines(so.lines || []);
                }).catch(function(err){ window.notify('error', window.formErrorMessage(err)); });
            });

            applyCountryLabels();
            fillLines([]);
        });
    </script>
@endpush
