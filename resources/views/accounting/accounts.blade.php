@extends('layouts.app')

@section('title', 'Accounts - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Accounts & Ledgers</h3>
            </div>
            <div class="col-auto">
                <a href="{{ route('accounting.vouchers') }}" class="btn btn-sm btn-outline-secondary me-1">Vouchers</a>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                    data-bs-target="#add-account-modal">
                    <i class="fas fa-plus"></i> Add Account
                </button>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Code</th>
                            <th>Account Name</th>
                            <th>Type</th>
                            <th class="text-end">Debit</th>
                            <th class="text-end">Credit</th>
                            <th class="text-end">Balance</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="accounts-body">
                        <tr>
                            <td colspan="7" class="empty-state">Loading accounts...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="add-account-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="add-account-form">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Account</h5>
                        <button type="button" class="btn btn-sm-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-2">
                            <div class="col-4">
                                <label class="form-label">Code</label>
                                <input type="text" class="form-control form-control-sm" name="code" required>
                            </div>
                            <div class="col-8">
                                <label class="form-label">Name</label>
                                <input type="text" class="form-control form-control-sm" name="name" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Type</label>
                                <select class="form-select form-select-sm" name="type" required>
                                    @foreach (\App\Models\Account::TYPES as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Organization ID</label>
                                <input type="text" class="form-control form-control-sm" name="org_id"
                                    value="{{ auth()->user()->preferences['org_id'] ?? '' }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Opening Balance</label>
                                <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="opening_balance" value="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label">Opening Side</label>
                                <select class="form-select form-select-sm" name="opening_balance_type">
                                    <option value="Dr">Dr</option>
                                    <option value="Cr">Cr</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary"
                            data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="fas fa-save"></i> Save Account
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
            const accountTypes = @json(\App\Models\Account::TYPES);
            const accountModal = new bootstrap.Modal(document.getElementById('add-account-modal'));
            const ledgerBase = "{{ route('accounting.ledger', ['id' => '__ID__']) }}";

            const balanceLabel = function(debit, credit) {
                const balance = Number(debit || 0) - Number(credit || 0);
                const side = balance >= 0 ? 'Dr' : 'Cr';

                return `${window.formatMoney(Math.abs(balance))} ${side}`;
            };

            const loadAccounts = function() {
                window.axios.get('{{ route('accounting.accounts') }}', {
                    headers: { Accept: 'application/json' }
                }).then(function(response) {
                    const accounts = response.data.data || [];

                    if (!accounts.length) {
                        $('#accounts-body').html('<tr><td colspan="7" class="empty-state">No accounts found.</td></tr>');
                        return;
                    }

                    let html = '';
                    accounts.forEach(function(account) {
                        html += `
                            <tr>
                                <td>${window.escapeHtml(account.code)}</td>
                                <td>${window.escapeHtml(account.name)}</td>
                                <td><span class="badge badge-soft-info">${window.escapeHtml(accountTypes[account.type] || account.type)}</span></td>
                                <td class="text-end">${window.formatMoney(account.debit_total || 0)}</td>
                                <td class="text-end">${window.formatMoney(account.credit_total || 0)}</td>
                                <td class="text-end fw-semibold">${balanceLabel(account.debit_total, account.credit_total)}</td>
                                <td class="table-actions">
                                    <a href="${ledgerBase.replace('__ID__', account.id)}" class="btn btn-sm btn-outline-primary">
                                        Ledger
                                    </a>
                                </td>
                            </tr>`;
                    });

                    $('#accounts-body').html(html);
                }).catch(function(error) {
                    window.notify('error', window.formErrorMessage(error));
                });
            };

            $('#add-account-form').on('submit', function(event) {
                event.preventDefault();

                const $form = $(this);
                const $button = $form.find('[type="submit"]');
                $button.prop('disabled', true);

                window.axios.post('{{ route('accounting.accounts.store') }}', $form.serialize())
                    .then(function(response) {
                        window.notify('success', response.data.message);
                        $form[0].reset();
                        accountModal.hide();
                        loadAccounts();
                    })
                    .catch(function(error) {
                        window.notify('error', window.formErrorMessage(error));
                    })
                    .finally(function() {
                        $button.prop('disabled', false);
                    });
            });

            loadAccounts();
        });
    </script>
@endpush
