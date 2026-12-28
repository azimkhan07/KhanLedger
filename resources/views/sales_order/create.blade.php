@extends('layouts.app')

@section('title', 'Add Sales Order - KhanLedger')

@section('content')
    <form method="POST" action="{{ route('sales-order.store') }}" id="sales-order-form">
        @csrf
        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="card-title mb-0">Add New Sales Order</h5>
                            <small class="text-muted">Next order number: {{ $nextSocNumber }}</small>
                        </div>
                        <span class="badge bg-primary-light text-primary">Auto number</span>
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

                        <div class="row g-3">
                            <div class="col-6 col-md-3">
                                <label class="form-label">SOC Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" name="soc_number"
                                    value="{{ old('soc_number', $nextSocNumber) }}" maxlength="100" readonly required />
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">Order Date</label>
                                <input type="date" class="form-control form-control-sm" name="order_date"
                                    value="{{ old('order_date', now()->toDateString()) }}" />
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label">Country</label>
                                <select class="form-select form-select-sm" name="country_code" id="country_code">
                                    @foreach(($countries ?? []) as $code => $cfg)
                                        <option value="{{ $code }}" data-currency="{{ $cfg['currency'] }}" data-tax-rate="{{ $cfg['tax_rate_label'] }}" data-tax-mode="{{ $cfg['tax_mode'] ?? 'vat' }}" {{ ($selectedCountry ?? 'OTHER') === $code ? 'selected' : '' }}>{{ $cfg['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label">Currency</label>
                                <input type="text" class="form-control form-control-sm" name="currency" id="currency"
                                    value="{{ old('currency', $preferences['currency'] ?? '') }}" />
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">Status</label>
                                <select class="form-select form-select-sm" name="status">
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" @selected(old('status', 'Pending') === $status)>
                                            {{ $status }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">New orders stay Pending until confirmed.</small>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label">Customer</label>
                                <div class="customer-search" id="customer-search">
                                    <input type="text" class="form-control form-control-sm" id="customer-search-input"
                                        placeholder="Search customer name..." autocomplete="off" />
                                    <div class="customer-search-results" id="customer-search-results"></div>
                                </div>
                                <div id="selected-customer" class="selected-customer d-none"></div>
                                <input type="hidden" name="customer_id" id="customer_id"
                                    value="{{ old('customer_id') }}" />
                                <input type="hidden" name="customer_number" id="customer_number"
                                    value="{{ old('customer_number') }}" />
                                <input type="hidden" name="customer_name" id="customer_name"
                                    value="{{ old('customer_name') }}" />
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Selected Customer</label>
                                <input type="text" class="form-control form-control-sm" id="customer-display"
                                    value="{{ old('customer_name') }}" readonly placeholder="No customer selected" />
                            </div>

                            <div class="col-12 col-md-4">
                                <label class="form-label">Customer Site</label>
                                <select class="form-select form-select-sm" id="site-select">
                                    <option value="">Select Site</option>
                                    @foreach ($sites as $site)
                                        <option value="{{ $site->customer_site_id }}"
                                            data-customer="{{ $site->customer_id }}"
                                            data-name="{{ $site->customer_side_name }}"
                                            @selected((string) old('customer_site_id') === (string) $site->customer_site_id)>
                                            {{ $site->customer_side_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="customer_site_id" id="customer_site_id"
                                    value="{{ old('customer_site_id') }}" />
                                <input type="hidden" name="customer_site_name" id="customer_site_name"
                                    value="{{ old('customer_site_name') }}" />
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label">Sale Person</label>
                                <input type="text" class="form-control form-control-sm" name="sale_person"
                                    id="sale_person" value="{{ old('sale_person') }}" />
                            </div>
                        </div>

                        <input type="hidden" name="org_id" value="{{ old('org_id', $preferences['org_id'] ?? '') }}" />
                        <input type="hidden" name="total_amount" id="total_amount" value="{{ old('total_amount', '0.00') }}" />
                        <input type="hidden" name="tax_rate" id="tax_rate" value="{{ old('tax_rate', '0.00') }}" />
                        <input type="hidden" name="tax_amount" id="tax_amount" value="{{ old('tax_amount', '0.00') }}" />
                        <input type="hidden" name="total" id="total" value="{{ old('total', '0.00') }}" />
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="card-title mb-0">Order Lines</h5>
                        <button id="add-line-button" type="button" class="btn btn-sm btn-primary">
                            <i data-feather="plus"></i> Add Line
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="line-container"></div>
                        <div id="line-empty" class="text-center text-muted py-4">
                            No order lines yet. Click "Add Line" to start.
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card position-sticky" style="top: 90px;">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted">Total Amount</span>
                            <strong id="summary-total-amount">0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted">Tax</span>
                            <strong id="summary-tax">0.00</strong>
                        </div>
                        <hr />
                        <div class="d-flex justify-content-between py-2">
                            <span class="fw-semibold">Grand Total</span>
                            <strong class="text-primary fs-5" id="summary-total">0.00</strong>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary w-100 mt-3">
                            <i data-feather="save"></i> Save Sales Order
                        </button>
                        <a href="{{ route('sales-order.index') }}" class="btn btn-sm btn-outline-secondary w-100 mt-2">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        $(function() {
            const productOptions = @json($productOptions);
            const statuses = @json($statuses);
            const today = @json(now()->toDateString());
            let lineIndex = 0;

            const num = function(value) {
                return parseFloat(String(value || '').replace(/,/g, '')) || 0;
            };

            const escapeHtml = function(value) {
                return String(value ?? '').replace(/[&<>"']/g, function(char) {
                    return {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#039;'
                    } [char];
                });
            };

            const productOptionsHtml = function() {
                let html = '<option value="">Select product</option>';

                productOptions.forEach(function(product) {
                    html += `<option value="${escapeHtml(product.code)}" data-id="${escapeHtml(product.id)}" data-desc="${escapeHtml(product.description)}" data-price="${escapeHtml(product.price)}" data-uom="${escapeHtml(product.uom)}">${escapeHtml(product.code)} - ${escapeHtml(product.description)}</option>`;
                });

                return html;
            };

            const statusOptionsHtml = function() {
                let html = '';

                statuses.forEach(function(status) {
                    html += `<option value="${escapeHtml(status)}">${escapeHtml(status)}</option>`;
                });

                return html;
            };

            const lineHtml = function(index) {
                return `
                    <div class="order-line border rounded-3 p-3 mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-light text-dark line-title">Line</span>
                            <button type="button" class="btn btn-sm btn-outline-danger remove-line" title="Remove line">
                                <i data-feather="trash-2"></i>
                            </button>
                        </div>
                        <div class="row g-2">
                            <div class="col-12 col-lg-4">
                                <label class="form-label">Product</label>
                                <input type="hidden" name="lines[${index}][item_id]" class="line-item-id" />
                                <select class="form-select form-select-sm line-product" name="lines[${index}][item_code]">
                                    ${productOptionsHtml()}
                                </select>
                            </div>
                            <div class="col-12 col-lg-4">
                                <label class="form-label">Description</label>
                                <input type="text" class="form-control form-control-sm line-description" name="lines[${index}][item_description]" />
                            </div>
                            <div class="col-6 col-lg-2">
                                <label class="form-label">Status</label>
                                <select class="form-select form-select-sm" name="lines[${index}][status]">
                                    ${statusOptionsHtml()}
                                </select>
                            </div>
                            <div class="col-6 col-lg-2">
                                <label class="form-label">Line Total</label>
                                <input type="text" class="form-control form-control-sm line-total text-end" name="lines[${index}][line_total]" readonly />
                            </div>
                        </div>
                        <div class="row g-2 mt-1">
                            <div class="col-6 col-lg-2">
                                <label class="form-label">Qty</label>
                                <input type="number" class="form-control form-control-sm line-qty text-end" name="lines[${index}][quantity]" min="0" step="0.01" />
                            </div>
                            <div class="col-6 col-lg-1">
                                <label class="form-label">UOM</label>
                                <input type="text" class="form-control form-control-sm line-uom" name="lines[${index}][uom]" />
                            </div>
                            <div class="col-6 col-lg-2">
                                <label class="form-label text-nowrap">Unit Price</label>
                                <input type="number" class="form-control form-control-sm line-unit-price text-end" name="lines[${index}][unit_price]" min="0" step="0.01" />
                            </div>
                            <div class="col-6 col-lg-2">
                                <label class="form-label lbl-line-tax">Tax %</label>
                                <div class="tax-single-wrap">
                                    <input type="number" class="form-control form-control-sm line-tax-rate text-end" min="0" step="0.01" />
                                </div>
                                <div class="tax-gst-wrap d-none">
                                    <div class="d-flex gap-1">
                                        <input type="number" class="form-control form-control-sm line-cgst-rate text-end" min="0" step="0.01" placeholder="CGST">
                                        <input type="number" class="form-control form-control-sm line-sgst-rate text-end" min="0" step="0.01" placeholder="SGST">
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-1">
                                <label class="form-label lbl-line-tax-amt">Tax Amt</label>
                                <input type="text" class="form-control form-control-sm line-tax text-end" name="lines[${index}][line_tax]" readonly />
                                <small class="text-muted gst-hint d-block"></small>
                            </div>
                            <div class="col-6 col-lg-2">
                                <label class="form-label">Request Date</label>
                                <input type="date" class="form-control form-control-sm" name="lines[${index}][request_date]" value="${today}" />
                            </div>
                            <div class="col-6 col-lg-2">
                                <label class="form-label">Ship Date</label>
                                <input type="date" class="form-control form-control-sm" name="lines[${index}][schedule_ship_date]" />
                            </div>
                        </div>
                        <input type="hidden" class="line-price" name="lines[${index}][line_price]" />
                    </div>`;
            };

            const updateLineTitles = function() {
                $('#line-container .order-line').each(function(index) {
                    $(this).find('.line-title').text('Line ' + (index + 1));
                });

                $('#line-empty').toggleClass('d-none', $('#line-container .order-line').length > 0);
            };

            const currentTaxMode = function(){ return ($('#country_code').find('option:selected').data('tax-mode') || 'vat'); };
            const syncTaxMode = function(){
                const gst = currentTaxMode() === 'gst';
                $('.tax-single-wrap').toggleClass('d-none', gst);
                $('.tax-gst-wrap').toggleClass('d-none', !gst);
                $('.lbl-line-tax').text(gst ? 'CGST% + SGST%' : (($('#country_code').find('option:selected').data('tax-rate')) || 'Tax %'));
                $('.lbl-line-tax-amt').text(gst ? 'GST Amt' : 'Tax Amt');
            };

            const recalcRow = function($row) {
                const qty = num($row.find('.line-qty').val());
                const price = num($row.find('.line-unit-price').val());
                const linePrice = qty * price;
                let taxRate = 0;
                if (currentTaxMode() === 'gst') {
                    const cgst = num($row.find('.line-cgst-rate').val());
                    const sgst = num($row.find('.line-sgst-rate').val());
                    taxRate = cgst + sgst;
                    $row.find('.line-tax-rate').val(taxRate.toFixed(2));
                    $row.find('.gst-hint').text((cgst||sgst) ? ('C'+cgst.toFixed(2)+'+S'+sgst.toFixed(2)) : '');
                } else {
                    taxRate = num($row.find('.line-tax-rate').val());
                    $row.find('.gst-hint').text('');
                }
                const lineTax = linePrice * taxRate / 100;
                $row.find('.line-price').val(linePrice.toFixed(2));
                $row.find('.line-tax').val(lineTax.toFixed(2));
                $row.find('.line-total').val((linePrice + lineTax).toFixed(2));
            };

            const recalcTotals = function() {
                let totalAmount = 0;
                let taxAmount = 0;
                let total = 0;

                $('#line-container .order-line').each(function() {
                    totalAmount += num($(this).find('.line-price').val());
                    taxAmount += num($(this).find('.line-tax').val());
                    total += num($(this).find('.line-total').val());
                });

                $('#total_amount').val(totalAmount.toFixed(2));
                $('#tax_amount').val(taxAmount.toFixed(2));
                $('#total').val(total.toFixed(2));
                $('#tax_rate').val(totalAmount > 0 ? (taxAmount / totalAmount * 100).toFixed(2) : '0.00');
                $('#summary-total-amount').text(totalAmount.toFixed(2));
                $('#summary-tax').text(taxAmount.toFixed(2));
                $('#summary-total').text(total.toFixed(2));
            };

            const addOrderLine = function() {
                $('#line-container').append(lineHtml(lineIndex++));
                updateLineTitles();
                syncTaxMode();
                recalcTotals();
            };

            const applySiteFilter = function() {
                const customerId = String($('#customer_id').val() || '');
                let currentDisabled = false;

                $('#site-select option').each(function() {
                    const option = $(this);
                    const optionCustomer = String(option.data('customer') || '');

                    if (!option.val()) {
                        return;
                    }

                    const disabled = customerId !== '' && optionCustomer !== customerId;
                    option.prop('disabled', disabled);

                    if (disabled && option.is(':selected')) {
                        currentDisabled = true;
                    }
                });

                if (currentDisabled) {
                    $('#site-select').val('');
                    $('#customer_site_id').val('');
                    $('#customer_site_name').val('');
                }
            };

            const $searchResults = $('#customer-search-results');
            const $searchInput = $('#customer-search-input');

            const displaySelectedCustomer = function() {
                const name = $('#customer_name').val();
                const number = $('#customer_number').val();

                if (!name) {
                    $('#selected-customer').addClass('d-none').text('');
                    $('#customer-display').val('');
                    return;
                }

                $('#selected-customer')
                    .removeClass('d-none')
                    .html(`<strong>${escapeHtml(name)}</strong><span class="ms-2 text-muted">${escapeHtml(number)}</span>`);
                $('#customer-display').val(name);
            };

            const selectCustomer = function(customer) {
                $('#customer_id').val(customer.id || '');
                $('#customer_number').val(customer.number || '');
                $('#customer_name').val(customer.name || '');
                $('#sale_person').val(customer.sales_person || '');
                $searchInput.val(customer.name || '');
                $searchResults.removeClass('is-visible').empty();
                displaySelectedCustomer();
                applySiteFilter();
            };

            const renderCustomerResults = function(customers, query) {
                let html = '';

                customers.forEach(function(customer) {
                    html += `
                        <div class="customer-option" data-customer='${escapeHtml(JSON.stringify(customer))}'>
                            <div class="customer-name">${escapeHtml(customer.name)}</div>
                            <div class="customer-number">${escapeHtml(customer.number)}</div>
                        </div>`;
                });

                if (query !== '') {
                    html += `
                        <div class="customer-option add-new" data-add-customer="${escapeHtml(query)}">
                            <i class="fas fa-plus me-1"></i> Add new customer: ${escapeHtml(query)}
                        </div>`;
                }

                if (html === '') {
                    html = '<div class="empty-state">No customers found.</div>';
                }

                $searchResults.html(html).addClass('is-visible');
            };

            let customerSearchTimer = null;
            let customerSearchRequest = 0;

            const searchCustomers = function(query) {
                const requestId = ++customerSearchRequest;

                window.axios.get('{{ route('api.customers.index') }}', {
                    params: { q: query }
                }).then(function(response) {
                    if (requestId !== customerSearchRequest) {
                        return;
                    }

                    renderCustomerResults(response.data.data || [], query);
                }).catch(function(error) {
                    window.notify('error', window.formErrorMessage(error));
                });
            };

            $searchInput.on('input', function() {
                const query = String($(this).val() || '').trim();

                clearTimeout(customerSearchTimer);
                customerSearchTimer = setTimeout(function() {
                    searchCustomers(query);
                }, 220);
            });

            $searchInput.on('focus', function() {
                searchCustomers(String($(this).val() || '').trim());
            });

            $searchResults.on('click', '.customer-option', function() {
                const addName = $(this).data('add-customer');

                if (addName) {
                    const $option = $(this);
                    $option.text('Adding...');

                    window.axios.post('{{ route('api.customers.store') }}', {
                        customer_name: addName
                    }).then(function(response) {
                        window.notify('success', response.data.message);
                        selectCustomer(response.data.data);
                    }).catch(function(error) {
                        window.notify('error', window.formErrorMessage(error));
                    });

                    return;
                }

                selectCustomer(JSON.parse($(this).attr('data-customer')));
            });

            $(document).on('click', function(event) {
                if (!$(event.target).closest('#customer-search').length) {
                    $searchResults.removeClass('is-visible');
                }
            });

            displaySelectedCustomer();

            $('#site-select').on('change', function() {
                const opt = $(this).find('option:selected');
                $('#customer_site_id').val(opt.val() || '');
                $('#customer_site_name').val(opt.data('name') || '');
            });

            $('#add-line-button').on('click', function() {
                addOrderLine();
            });

            $(document).on('change', '.line-product', function() {
                const $row = $(this).closest('.order-line');
                const opt = $(this).find('option:selected');

                $row.find('.line-item-id').val(opt.data('id') || '');
                $row.find('.line-description').val(opt.data('desc') || '');
                $row.find('.line-uom').val(opt.data('uom') || '');
                $row.find('.line-unit-price').val(opt.data('price') || '');
                recalcRow($row);
                recalcTotals();
            });

            $(document).on('input', '.line-qty, .line-unit-price, .line-tax-rate, .line-cgst-rate, .line-sgst-rate', function() {
                const $row = $(this).closest('.order-line');
                recalcRow($row);
                recalcTotals();
            });

            $(document).on('click', '.remove-line', function() {
                $(this).closest('.order-line').remove();
                updateLineTitles();
                recalcTotals();
            });

            const syncCountry = function() {
                const opt = $('#country_code').find('option:selected');
                const cur = opt.data('currency');
                if (cur && !$('#currency').data('touched')) $('#currency').val(cur);
                syncTaxMode();
                $('#line-container .order-line').each(function(){ recalcRow($(this)); });
                recalcTotals();
            };
            $('#country_code').on('change', syncCountry);
            $('#currency').on('input', function(){ $(this).data('touched', true); });
            syncCountry();

            applySiteFilter();
            addOrderLine();

            $('#sales-order-form').on('submit', function(event) {
                event.preventDefault();

                const $form = $(this);
                const $button = $form.find('[type="submit"]');
                const formData = new FormData(this);

                $button.prop('disabled', true);

                window.axios.post('{{ route('api.sales-orders.store') }}', formData)
                    .then(function(response) {
                        window.notify('success', response.data.message || 'Sales order created successfully.');

                        if (response.data.redirect) {
                            window.location.href = response.data.redirect;
                        }
                    })
                    .catch(function(error) {
                        window.notify('error', window.formErrorMessage(error));
                    })
                    .finally(function() {
                        $button.prop('disabled', false);
                    });
            });
        });
    </script>
@endpush


