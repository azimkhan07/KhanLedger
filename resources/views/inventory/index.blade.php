@extends('layouts.app')

@section('title', 'Inventory - KhanLedger')

@section('content')
    @php($preferences = auth()->user()->preferences ?? [])
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Inventory</h3>
            </div>
            <div class="col-auto">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="refresh-inventory">
                    <i class="fas fa-sync"></i>
                </button>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                    data-bs-target="#add-product-modal">
                    <i class="fas fa-plus"></i> Add Product
                </button>
            </div>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card mb-0">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">Stock Value</div>
                    <h5 class="mb-0" id="inventory-stock-value">0.00</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mb-0">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">Total Items</div>
                    <h5 class="mb-0" id="inventory-total-items">0</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mb-0">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">Low Stock</div>
                    <h5 class="mb-0 text-warning" id="inventory-low-stock">0</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card mb-0">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">Defective Qty</div>
                    <h5 class="mb-0 text-danger" id="inventory-defective">0</h5>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                <ul class="inventory-tabs nav mb-0" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#stock-pane"
                            data-filter="all">Stock</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#stock-pane"
                            data-filter="low">Low Stock</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#stock-pane"
                            data-filter="out">Out of Stock</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#stock-pane"
                            data-filter="defective">Defective</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#movements-pane"
                            data-filter="movements">Movements</button>
                    </li>
                </ul>
                <input type="search" class="form-control form-control-sm" id="inventory-search"
                    placeholder="Scan/search code, serial, description..." style="max-width: 320px;">
            </div>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="stock-pane">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Serial</th>
                                    <th>Description</th>
                                    <th>Supplier</th>
                                    <th>UOM</th>
                                    <th>Purchase</th>
                                    <th>Sale + GST</th>
                                    <th>Stock</th>
                                    <th>Value</th>
                                    <th>Defective</th>
                                    <th>Min</th>
                                    <th>Max</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="stock-body">
                                <tr>
                                    <td colspan="14" class="empty-state">Loading inventory...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="movements-pane">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Item</th>
                                    <th>Type</th>
                                    <th>Qty Change</th>
                                    <th>Qty After</th>
                                    <th>Defective</th>
                                    <th>Remark</th>
                                </tr>
                            </thead>
                            <tbody id="movement-body">
                                <tr>
                                    <td colspan="7" class="empty-state">Loading movements...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="add-product-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="add-product-form">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Product</h5>
                        <button type="button" class="btn btn-sm-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Serial / Barcode <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="serial_number" id="add-product-serial" placeholder="Scan serial number" autofocus>
                                    <small class="text-muted">Scan karein; serial na ho to code neeche dalein.</small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Item Code (serial na ho to)</label>
                                    <input type="text" class="form-control form-control-sm" name="item_code" id="add-product-code" placeholder="Manual code (optional if serial)">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Description <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="item_desc" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Supplier</label>
                                    <select class="form-control form-control-sm" name="supplier_id" id="add-product-supplier">
                                        <option value="">Select supplier</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->supplier_id }}">{{ $supplier->supplier_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>UOM</label>
                                    <input type="text" class="form-control form-control-sm" name="uom">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Purchase Cost</label>
                                    <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                        name="purchase_price" id="add-product-purchase" value="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Sale Price (before GST)</label>
                                    <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                        name="sale_price" id="add-product-sale" value="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>GST %</label>
                                    <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm"
                                        name="gst_rate" id="add-product-gst" value="18">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group mb-0">
                                    <label>Sale Price (with GST)</label>
                                    <input type="text" class="form-control form-control-sm" id="add-product-price-with-gst" value="0.00" readonly>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Opening Stock</label>
                                    <input type="number" min="0" class="form-control form-control-sm" name="quantity"
                                        value="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Min Stock</label>
                                    <input type="number" min="0" class="form-control form-control-sm" name="min_stock"
                                        value="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Max Stock</label>
                                    <input type="number" min="0" class="form-control form-control-sm" name="max_stock"
                                        value="0">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Defective Opening</label>
                                    <input type="number" min="0" class="form-control form-control-sm"
                                        name="defective_quantity" value="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label>Organization ID</label>
                                    <input type="text" class="form-control form-control-sm" name="org_id"
                                        value="{{ $preferences['org_id'] ?? '' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                            data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="fas fa-save"></i> Save Product
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="adjust-stock-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="adjust-stock-form">
                    <div class="modal-header">
                        <h5 class="modal-title">Adjust Stock</h5>
                        <button type="button" class="btn btn-sm-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="product_id" id="adjust-product-id">
                        <div class="form-group">
                            <label>Product</label>
                            <input type="text" class="form-control form-control-sm" id="adjust-product-label" readonly>
                        </div>
                        <div class="row">
                            <div class="col-md-7">
                                <div class="form-group">
                                    <label>Operation</label>
                                    <select class="form-control form-control-sm" name="operation" required>
                                        <option value="add">Add stock</option>
                                        <option value="remove">Remove stock</option>
                                        <option value="set">Set stock</option>
                                        <option value="defective_add">Add defective</option>
                                        <option value="defective_remove">Remove defective</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="form-group">
                                    <label>Quantity</label>
                                    <input type="number" min="0" class="form-control form-control-sm" name="quantity"
                                        required>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group mb-0">
                                    <label>Remark</label>
                                    <input type="text" class="form-control form-control-sm" name="remark">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                            data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="fas fa-check"></i> Update Stock
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            const addProductModal = new bootstrap.Modal(document.getElementById('add-product-modal'));
            const adjustModal = new bootstrap.Modal(document.getElementById('adjust-stock-modal'));
            let activeFilter = 'all';
            let searchTimer = null;

            const statusBadge = function(status) {
                const labels = {
                    in_stock: ['In Stock', 'badge-soft-success'],
                    low_stock: ['Low Stock', 'badge-soft-warning'],
                    out_of_stock: ['Out of Stock', 'badge-soft-danger'],
                };
                const item = labels[status] || ['Unknown', 'badge-soft-secondary'];

                return `<span class="badge ${item[1]}">${item[0]}</span>`;
            };

            const renderStock = function(items, meta) {
                $('#inventory-stock-value').text(window.formatMoney(meta?.stock_value || 0));
                $('#inventory-total-items').text(meta?.total_items || 0);
                $('#inventory-low-stock').text(meta?.low_stock || 0);
                $('#inventory-defective').text(meta?.defective_quantity || 0);

                if (!items.length) {
                    $('#stock-body').html('<tr><td colspan="14" class="empty-state">No inventory items found.</td></tr>');
                    return;
                }

                let html = '';
                items.forEach(function(item) {
                    const serial = window.escapeHtml(item.serial_number || '-');
                    html += `
                        <tr>
                            <td>${window.escapeHtml(item.code || '')}</td>
                            <td>${serial}</td>
                            <td>${window.escapeHtml(item.description || '')}</td>
                            <td>${window.escapeHtml(item.supplier_name || '-')}</td>
                            <td>${window.escapeHtml(item.uom || '')}</td>
                            <td>${window.formatMoney(item.purchase_price || 0)}</td>
                            <td>${window.formatMoney(item.price || 0)}</td>
                            <td><strong>${item.quantity}</strong></td>
                            <td>${window.formatMoney(item.value)}</td>
                            <td>${item.defective_quantity}</td>
                            <td>${item.min_stock}</td>
                            <td>${item.max_stock}</td>
                            <td>${statusBadge(item.status)}</td>
                            <td class="table-actions">
                                <button type="button" class="btn btn-sm btn-outline-primary adjust-stock"
                                    data-id="${item.id}"
                                    data-label="${window.escapeHtml(item.code)} - ${window.escapeHtml(item.description)}"
                                    data-quantity="${item.quantity}">
                                    <i class="fas fa-sliders-h"></i>
                                </button>
                            </td>
                        </tr>`;
                });

                $('#stock-body').html(html);
            };

            const renderMovements = function(items) {
                if (!items.length) {
                    $('#movement-body').html('<tr><td colspan="7" class="empty-state">No movements found.</td></tr>');
                    return;
                }

                let html = '';
                items.forEach(function(item) {
                    const quantityClass = Number(item.quantity_change) < 0 ? 'text-danger' : 'text-success';
                    const defective = Number(item.defective_change) === 0
                        ? '-'
                        : `${item.defective_change} / ${item.defective_after}`;

                    html += `
                        <tr>
                            <td>${window.escapeHtml(item.created_at)}</td>
                            <td>${window.escapeHtml(item.code)}<div class="small text-muted">${window.escapeHtml(item.description)}</div></td>
                            <td><span class="badge badge-soft-info">${window.escapeHtml(item.type)}</span></td>
                            <td class="${quantityClass}">${item.quantity_change}</td>
                            <td>${item.quantity_after}</td>
                            <td>${window.escapeHtml(defective)}</td>
                            <td>${window.escapeHtml(item.remark)}</td>
                        </tr>`;
                });

                $('#movement-body').html(html);
            };

            const loadInventory = function() {
                const query = $('#inventory-search').val();

                window.axios.get('{{ route('api.inventory.index') }}', {
                    params: {
                        q: query,
                        filter: activeFilter === 'movements' ? 'all' : activeFilter,
                    }
                }).then(function(response) {
                    renderStock(response.data.data || [], response.data.meta || {});
                }).catch(function(error) {
                    window.notify('error', window.formErrorMessage(error));
                });
            };

            const loadMovements = function() {
                const query = $('#inventory-search').val();

                window.axios.get('{{ route('api.inventory.movements') }}', {
                    params: { q: query }
                }).then(function(response) {
                    renderMovements(response.data.data || []);
                }).catch(function(error) {
                    window.notify('error', window.formErrorMessage(error));
                });
            };

            $('.inventory-tabs .nav-link').on('shown.bs.tab', function() {
                activeFilter = $(this).data('filter') || 'all';

                if (activeFilter === 'movements') {
                    loadMovements();
                } else {
                    loadInventory();
                }
            });

            $('#inventory-search').on('input', function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function() {
                    if (activeFilter === 'movements') {
                        loadMovements();
                    } else {
                        loadInventory();
                    }
                }, 220);
            });

            const updateProductPriceWithGst = function() {
                const price = Number($('#add-product-sale').val() || 0);
                const gst = Number($('#add-product-gst').val() || 0);
                $('#add-product-price-with-gst').val((price * (1 + gst / 100)).toFixed(2));
            };

            $('#add-product-sale, #add-product-gst').on('input', updateProductPriceWithGst);
            updateProductPriceWithGst();

            $('#add-product-modal').on('shown.bs.modal', function () {
                updateProductPriceWithGst();
                $('#add-product-serial').trigger('focus');
            });
            $('#refresh-inventory').on('click', function() {
                if (activeFilter === 'movements') {
                    loadMovements();
                } else {
                    loadInventory();
                }
            });

            $(document).on('click', '.adjust-stock', function() {
                $('#adjust-product-id').val($(this).data('id'));
                $('#adjust-product-label').val($(this).data('label'));
                $('#adjust-stock-form')[0].reset();
                $('#adjust-product-id').val($(this).data('id'));
                $('#adjust-product-label').val($(this).data('label'));
                adjustModal.show();
            });

            $('#add-product-form').on('submit', function(event) {
                event.preventDefault();
                const $form = $(this);
                const payload = window.formToObject(this);
                if (!String(payload.serial_number || '').trim() && !String(payload.item_code || '').trim()) {
                    window.notify('error', 'Serial number scan karein ya item code dalein.');
                    $('#add-product-serial').trigger('focus');
                    return;
                }
                window.axios.post('{{ route('api.products.store') }}', payload)
                    .then(function(response) {
                        window.notify('success', response.data.message);
                        $form[0].reset();
                        addProductModal.hide();
                        loadInventory();
                        loadMovements();
                    })
                    .catch(function(error) {
                        window.notify('error', window.formErrorMessage(error));
                    });
            });

            $('#adjust-stock-form').on('submit', function(event) {
                event.preventDefault();

                const $form = $(this);

                window.axios.post('{{ route('api.inventory.adjust') }}', $form.serialize())
                    .then(function(response) {
                        window.notify('success', response.data.message);
                        adjustModal.hide();
                        loadInventory();
                    })
                    .catch(function(error) {
                        window.notify('error', window.formErrorMessage(error));
                    });
            });

            loadInventory();
        });
    </script>
@endpush
