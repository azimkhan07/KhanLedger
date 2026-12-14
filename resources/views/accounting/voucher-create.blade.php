@extends('layouts.app')

@section('title', 'New Voucher - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">New Voucher</h3>
            </div>
            <div class="col-auto">
                <a href="{{ route('accounting.vouchers') }}" class="btn btn-sm btn-outline-secondary">Back to Vouchers</a>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('accounting.vouchers.store') }}" data-ajax-form>
        @csrf
        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Voucher Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-2">
                            <div class="col-6 col-md-3">
                                <label class="form-label">Type</label>
                                <select class="form-select form-select-sm" name="voucher_type" required>
                                    @foreach ($types as $type)
                                        <option value="{{ $type }}" @selected($type === 'Journal')>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">Date</label>
                                <input type="date" class="form-control form-control-sm" name="voucher_date"
                                    value="{{ now()->toDateString() }}" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Organization ID</label>
                                <input type="text" class="form-control form-control-sm" name="org_id"
                                    value="{{ auth()->user()->preferences['org_id'] ?? '' }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Narration</label>
                                <input type="text" class="form-control form-control-sm" name="narration"
                                    placeholder="What is this voucher for?">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="card-title mb-0">Entries</h5>
                        <button type="button" class="btn btn-sm btn-primary" id="add-entry">
                            <i class="fas fa-plus"></i> Add Entry
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="min-width: 220px;">Account</th>
                                        <th class="text-end" style="width: 130px;">Debit</th>
                                        <th class="text-end" style="width: 130px;">Credit</th>
                                        <th>Narration</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="entry-body"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card position-sticky" style="top: 90px;">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Voucher Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted">Total Debit</span>
                            <strong id="total-debit">0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted">Total Credit</span>
                            <strong id="total-credit">0.00</strong>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between py-2">
                            <span class="fw-semibold">Difference</span>
                            <strong class="text-primary" id="difference">0.00</strong>
                        </div>
                        <small class="text-muted d-block mb-3">Debit and credit must match before posting.</small>
                        <button type="submit" class="btn btn-sm btn-primary w-100" id="post-voucher" disabled>
                            <i class="fas fa-save"></i> Post Voucher
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        $(function() {
            const accounts = @json($accounts);
            let entryIndex = 0;

            const num = function(value) {
                return parseFloat(String(value || '').replace(/,/g, '')) || 0;
            };

            const accountOptions = function() {
                let html = '<option value="">Select account</option>';
                accounts.forEach(function(account) {
                    html += `<option value="${account.id}">${window.escapeHtml(account.code)} - ${window.escapeHtml(account.name)}</option>`;
                });
                return html;
            };

            const entryHtml = function(index) {
                return `
                    <tr class="entry-row">
                        <td>
                            <select class="form-select form-select-sm" name="entries[${index}][account_id]" required>
                                ${accountOptions()}
                            </select>
                        </td>
                        <td>
                            <input type="number" min="0" step="0.01" class="form-control form-control-sm text-end entry-debit"
                                name="entries[${index}][debit]" value="0">
                        </td>
                        <td>
                            <input type="number" min="0" step="0.01" class="form-control form-control-sm text-end entry-credit"
                                name="entries[${index}][credit]" value="0">
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm entry-narration"
                                name="entries[${index}][narration]">
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-entry">
                                <i class="fas fa-times"></i>
                            </button>
                        </td>
                    </tr>`;
            };

            const recalc = function() {
                let debit = 0;
                let credit = 0;

                $('#entry-body .entry-row').each(function() {
                    debit += num($(this).find('.entry-debit').val());
                    credit += num($(this).find('.entry-credit').val());
                });

                debit = Math.round(debit * 100) / 100;
                credit = Math.round(credit * 100) / 100;
                const difference = Math.round((debit - credit) * 100) / 100;

                $('#total-debit').text(window.formatMoney(debit));
                $('#total-credit').text(window.formatMoney(credit));
                $('#difference').text(window.formatMoney(difference));
                $('#post-voucher').prop('disabled', debit <= 0 || Math.abs(difference) > 0.009);
            };

            const addEntry = function() {
                $('#entry-body').append(entryHtml(entryIndex++));
                recalc();
            };

            $('#add-entry').on('click', addEntry);

            $(document).on('click', '.remove-entry', function() {
                if ($('#entry-body .entry-row').length <= 2) {
                    window.notify('error', 'At least two entries are required.');
                    return;
                }

                $(this).closest('.entry-row').remove();
                recalc();
            });

            $(document).on('input', '.entry-debit', function() {
                if (num($(this).val()) > 0) {
                    $(this).closest('.entry-row').find('.entry-credit').val('0');
                }
                recalc();
            });

            $(document).on('input', '.entry-credit', function() {
                if (num($(this).val()) > 0) {
                    $(this).closest('.entry-row').find('.entry-debit').val('0');
                }
                recalc();
            });

            addEntry();
            addEntry();
        });
    </script>
@endpush
