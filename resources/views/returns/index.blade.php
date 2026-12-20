@extends('layouts.app')

@section('title', 'Returns - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Returns</h3>
            </div>
            <div class="col-auto">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="refresh-returns">
                    <i class="fas fa-sync"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">New Return</h5>
                </div>
                <div class="card-body">
                    <form id="return-form">
                        <div class="form-group">
                            <label>Product <span class="text-danger">*</span></label>
                            <div class="customer-search" id="return-product-search-wrap">
                                <input type="text" class="form-control form-control-sm" id="return-product-search"
                                    placeholder="Search product code or name..." autocomplete="off" required>
                                <div class="customer-search-results" id="return-product-results"></div>
                            </div>
                            <input type="hidden" id="return-product-id">
                        </div>
                        <div class="row">
                            <div class="col-7">
                                <div class="form-group">
                                    <label>Quantity <span class="text-danger">*</span></label>
                                    <input type="number" min="1" class="form-control form-control-sm" id="return-quantity"
                                        value="1" required>
                                </div>
                            </div>
                            <div class="col-5">
                                <div class="form-group">
                                    <label>Unit Price</label>
                                    <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                        id="return-unit-price" value="0">
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label>Reason <span class="text-danger">*</span></label>
                                    <select class="form-control form-control-sm" id="return-reason" required>
                                        <option value="defective">Defective (goes to defective items)</option>
                                        <option value="wrong_item">Wrong Item (return to stock)</option>
                                        <option value="other">Other (return to stock)</option>
                                    </select>
                                    <small class="text-muted" id="return-reason-help">Defective items go to defective bucket, not sellable stock.</small>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label>Sales Order ID</label>
                                    <input type="number" min="1" class="form-control form-control-sm"
                                        id="return-sales-order-id" placeholder="Optional">
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label>Customer Name</label>
                                    <input type="text" class="form-control form-control-sm" id="return-customer-name"
                                        placeholder="Optional">
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label>Remark</label>
                                    <textarea class="form-control form-control-sm" id="return-remark" rows="2"></textarea>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary w-100">
                            <i class="fas fa-rotate-left"></i> Save Return
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <ul class="inventory-tabs nav" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active return-tab" data-status="all">All</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link return-tab" data-status="restocked">Returned to Stock</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link return-tab" data-status="defective">Defective Items</button>
                        </li>
                    </ul>

                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Return No.</th>
                                    <th>Date</th>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Reason</th>
                                    <th>Customer</th>
                                    <th>Remark</th>
                                </tr>
                            </thead>
                            <tbody id="return-body">
                                <tr>
                                    <td colspan="7" class="empty-state">Loading returns...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            const $productSearch = $('#return-product-search');
            const $productResults = $('#return-product-results');
            let returnStatus = 'all';
            let productSearchTimer = null;
            let productRequest = 0;

            const reasonLabel = function(reason) {
                return { defective: 'Defective', wrong_item: 'Wrong Item', other: 'Other' }[reason] || reason;
            };
            const dispositionMeta = function(item) {
                if (item.status === 'defective' || item.disposition === 'defective') {
                    return { label: 'Defective Item', cls: 'badge-soft-danger' };
                }
                return { label: 'Returned to Stock', cls: 'badge-soft-success' };
            };
            const reasonBadge = function(item) {
                const d = dispositionMeta(item);
                return `<span class="badge ${d.cls}">${d.label}</span><div class="small text-muted">${window.escapeHtml(reasonLabel(item.reason))}</div>`;
            };

            const renderProducts = function(products, query) {
                let html = '';

                products.forEach(function(product) {
                    html += `
                        <div class="customer-option select-return-product"
                            data-id="${product.id}"
                            data-code="${window.escapeHtml(product.code)}"
                            data-description="${window.escapeHtml(product.description)}"
                            data-price="${product.price}">
                            <div class="customer-name">${window.escapeHtml(product.code)} - ${window.escapeHtml(product.description)}</div>
                            <div class="customer-number">Stock: ${product.quantity} | Price: ${product.price}</div>
                        </div>`;
                });

                if (!products.length && query !== '') {
                    html = '<div class="empty-state">No products found. Add it from Inventory.</div>';
                } else if (!products.length) {
                    html = '<div class="empty-state">No products found.</div>';
                }

                $productResults.html(html).addClass('is-visible');
            };

            const searchProducts = function(query) {
                const requestId = ++productRequest;

                window.axios.get('{{ route('api.products.index') }}', {
                    params: { q: query }
                }).then(function(response) {
                    if (requestId !== productRequest) {
                        return;
                    }

                    renderProducts(response.data.data || [], query);
                }).catch(function(error) {
                    window.notify('error', window.formErrorMessage(error));
                });
            };

            const selectProduct = function($option) {
                $('#return-product-id').val($option.data('id'));
                $productSearch.val(`${$option.data('code')} - ${$option.data('description')}`);
                $('#return-unit-price').val($option.data('price') || 0);
                $productResults.removeClass('is-visible').empty();
            };

            $productSearch.on('input', function() {
                const query = String($(this).val() || '').trim();

                clearTimeout(productSearchTimer);
                productSearchTimer = setTimeout(function() {
                    searchProducts(query);
                }, 220);
            });

            $productSearch.on('focus', function() {
                searchProducts(String($(this).val() || '').trim());
            });

            $productResults.on('click', '.select-return-product', function() {
                selectProduct($(this));
            });

            $(document).on('click', function(event) {
                if (!$(event.target).closest('#return-product-search-wrap').length) {
                    $productResults.removeClass('is-visible');
                }
            });

            const renderReturns = function(returns) {
                if (!returns.length) {
                    $('#return-body').html('<tr><td colspan="7" class="empty-state">No returns found.</td></tr>');
                    return;
                }
                let html = '';
                returns.forEach(function(item) {
                    const products = (item.items || []).map(function(line) {
                        return `${window.escapeHtml(line.item_code || '')} (${line.quantity})`;
                    }).join('<br>');
                    html += `
                        <tr>
                            <td>${window.escapeHtml(item.return_number || '')}</td>
                            <td>${window.escapeHtml(item.created_at || '')}</td>
                            <td>${products || '-'}</td>
                            <td>${item.total_quantity || 0}</td>
                            <td>${reasonBadge(item)}</td>
                            <td>${window.escapeHtml(item.customer_name || '-')}</td>
                            <td>${window.escapeHtml(item.remark || '-')}</td>
                        </tr>`;
                });
                $('#return-body').html(html);
            };

            const loadReturns = function() {
                window.axios.get('{{ route('api.returns.index') }}', {
                    params: { status: returnStatus }
                }).then(function(response) {
                    renderReturns(response.data.data || []);
                }).catch(function(error) {
                    window.notify('error', window.formErrorMessage(error));
                });
            };

            $('.return-tab').on('click', function() {
                $('.return-tab').removeClass('active');
                $(this).addClass('active');
                returnStatus = $(this).data('status');
                loadReturns();
            });

            $('#refresh-returns').on('click', loadReturns);
            $('#return-reason').on('change', function() {
                const defective = $(this).val() === 'defective';
                $('#return-reason-help').text(defective ? 'Defective items go to defective bucket, not sellable stock.' : 'This item will be returned to sellable stock.');
            }).trigger('change');

            $('#return-form').on('submit', function(event) {
                event.preventDefault();

                const productId = $('#return-product-id').val();
                if (!productId) {
                    window.notify('error', 'Please select a product.');
                    return;
                }

                const payload = {
                    sales_order_id: $('#return-sales-order-id').val() || null,
                    customer_name: $('#return-customer-name').val() || null,
                    reason: $('#return-reason').val(),
                    remark: $('#return-remark').val() || null,
                    items: [{
                        product_id: productId,
                        quantity: Number($('#return-quantity').val() || 1),
                        unit_price: Number($('#return-unit-price').val() || 0),
                    }],
                };

                window.axios.post('{{ route('api.returns.store') }}', payload)
                    .then(function(response) {
                        window.notify('success', response.data.message);
                        $('#return-form')[0].reset();
                        $('#return-product-id').val('');
                        $('#return-unit-price').val('0');
                        $('#return-quantity').val('1');
                        loadReturns();
                    })
                    .catch(function(error) {
                        window.notify('error', window.formErrorMessage(error));
                    });
            });

            loadReturns();
        });
    </script>
@endpush
