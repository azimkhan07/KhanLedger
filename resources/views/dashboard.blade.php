@extends('layouts.app')

@section('title', __('ui.dashboard').' - KhanLedger')

@section('content')
    @if(auth()->user()?->isSuperAdmin())
    <div class="page-header"><div class="row align-items-center"><div class="col"><h3 class="page-title">Super Admin Dashboard</h3><p class="text-muted mb-0">System control only. Client business data hidden.</p></div></div></div>
    <div class="row">
        <div class="col-md-4"><div class="card"><div class="card-body"><p class="text-muted mb-1">App Name</p><h4 class="mb-0">{{ \App\Models\AppSetting::getValue('app_name', config('app.name')) }}</h4></div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-body"><p class="text-muted mb-1">Shop Owners</p><h4 class="mb-0">{{ \App\Models\User::where('role','shop_owner')->count() }}</h4></div></div></div>
                <div class="col-md-4"><div class="card"><div class="card-body"><p class="text-muted mb-1">Staff</p><h4 class="mb-0">{{ \App\Models\User::where('role','staff')->count() }}</h4></div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-body"><p class="text-muted mb-1">Active Countries</p><h4 class="mb-0">{{ count(\App\Support\CountryConfig::active()) }}</h4></div></div></div>
    </div>
    <div class="card"><div class="card-header"><h5 class="card-title mb-0">Quick Actions</h5></div><div class="card-body">
        <a href="{{ route('settings.edit') }}" class="btn btn-primary btn-sm me-1">Settings / Branding</a>
        <a href="{{ route('settings.users.index') }}" class="btn btn-outline-primary btn-sm me-1">Users & Access</a>
        <a href="{{ route('settings.errors') }}" class="btn btn-outline-danger btn-sm">System Errors</a>
    </div></div>
    @else
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">{{ __('ui.dashboard') }}</h3>
                <p class="text-muted mb-0">{{ __('ui.welcome_back') }}, {{ auth()->user()->name }}.</p>
            </div>
            <div class="col-auto">
                @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'invoices'))
                <a href="{{ route('invoice.create') }}" class="btn btn-sm btn-primary me-1">
                    <i class="fas fa-plus"></i> {{ __('ui.new_invoice') }}
                </a>
                @endif
                @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'customers'))
                <a href="{{ route('customer.create') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-user-plus"></i> {{ __('ui.new_customer') }}
                </a>
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'customers'))
        <div class="col-md-3">
            <a href="{{ route('customer.index') }}" class="text-decoration-none">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="text-muted mb-1">{{ __('ui.customers') }}</p>
                                <h3 class="mb-0">{{ number_format($stats['customers']) }}</h3>
                            </div>
                            <span class="avatar avatar-lg rounded-circle bg-primary-light">
                                <i data-feather="users" class="text-primary"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        @endif
        @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'sales_orders'))
        <div class="col-md-3">
            <a href="{{ route('sales-order.index') }}" class="text-decoration-none">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="text-muted mb-1">{{ __('ui.sales_orders') }}</p>
                                <h3 class="mb-0">{{ number_format($stats['sales_orders']) }}</h3>
                            </div>
                            <span class="avatar avatar-lg rounded-circle bg-info-light">
                                <i data-feather="clipboard" class="text-info"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        @endif
        @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'invoices'))
        <div class="col-md-3">
            <a href="{{ route('invoice.index') }}" class="text-decoration-none">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="text-muted mb-1">{{ __('ui.invoices') }}</p>
                                <h3 class="mb-0">{{ number_format($stats['invoices']) }}</h3>
                            </div>
                            <span class="avatar avatar-lg rounded-circle bg-warning-light">
                                <i data-feather="file-text" class="text-warning"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        @endif
        @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'payments'))
        <div class="col-md-3">
            <a href="{{ route('payment.index') }}" class="text-decoration-none">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="text-muted mb-1">{{ __('ui.payments') }}</p>
                                <h3 class="mb-0">{{ number_format($stats['payments']) }}</h3>
                            </div>
                            <span class="avatar avatar-lg rounded-circle bg-success-light">
                                <i data-feather="dollar-sign" class="text-success"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        @endif
        @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'inventory'))
        <div class="col-md-3">
            <a href="{{ route('inventory.index') }}" class="text-decoration-none">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="text-muted mb-1">{{ __('ui.inventory_items') }}</p>
                                <h3 class="mb-0">{{ number_format($stats['inventory_items']) }}</h3>
                                <small class="text-warning">{{ __('ui.low_stock') }}: {{ number_format($stats['low_stock']) }}</small>
                            </div>
                            <span class="avatar avatar-lg rounded-circle bg-primary-light">
                                <i data-feather="package" class="text-primary"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        @endif
        @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'returns'))
        <div class="col-md-3">
            <a href="{{ route('returns.index') }}" class="text-decoration-none">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <p class="text-muted mb-1">{{ __('ui.returns') }}</p>
                                <h3 class="mb-0">{{ number_format($stats['returns']) }}</h3>
                                <small class="text-danger">{{ __('ui.defective') }}:
                                    {{ number_format($stats['defective_returns']) }}</small>
                            </div>
                            <span class="avatar avatar-lg rounded-circle bg-danger-light">
                                <i data-feather="rotate-ccw" class="text-danger"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        @endif
    </div>

    @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'invoices'))
    <div class="row g-2">
        <div class="col-md-4">
            <div class="card mb-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">{{ __('ui.total_invoiced') }}</p>
                    <h4 class="mb-0">{{ number_format($stats['invoiced'], 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mb-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">{{ __('ui.total_tax') }}</p>
                    <h4 class="mb-0">{{ number_format($stats['tax'], 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card mb-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">{{ __('ui.total_paid') }}</p>
                    <h4 class="mb-0">{{ number_format($stats['paid'], 2) }}</h4>
                </div>
            </div>
        </div>
    </div>
    @endif

    @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'invoices'))
    <div class="row g-2 mt-1">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
                    <div>
                        <h5 class="card-title mb-0">{{ __('ui.yearly_revenue') }}</h5>
                        <small class="text-muted">{{ __('ui.revenue_generated_in') }} {{ $revenueChart['year'] }}</small>
                    </div>
                    <form method="GET" action="{{ route('dashboard') }}" class="d-flex align-items-center gap-2">
                        <label class="small text-muted mb-0" for="revenue-year">{{ __('ui.year') }}</label>
                        <select name="year" id="revenue-year" class="form-select form-select-sm" style="width: 110px;">
                            @forelse ($years as $year)
                                <option value="{{ $year }}" @selected((int) $year === (int) $selectedYear)>{{ $year }}</option>
                            @empty
                                <option value="{{ $selectedYear }}">{{ $selectedYear }}</option>
                            @endforelse
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small">{{ __('ui.total_revenue') }}</span>
                        <strong class="text-primary">{{ number_format((float) $revenueChart['total'], 2) }}</strong>
                    </div>
                    <div class="revenue-chart-wrap">
                        <canvas id="revenueChart" height="110"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="row">
        @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'invoices'))
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('ui.recent_invoices') }}</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>{{ __('ui.invoice_number') }}</th>
                                    <th>{{ __('ui.customer') }}</th>
                                    <th>{{ __('ui.date') }}</th>
                                    <th class="text-end">{{ __('ui.total') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentInvoices as $invoice)
                                    <tr class="show-row"
                                        data-url="{{ route('invoice.show', $invoice->invoice_id) }}">
                                        <td>{{ $invoice->invoice_number }}</td>
                                        <td>{{ $invoice->customer_name }}</td>
                                        <td>{{ $invoice->invoice_date }}</td>
                                        <td class="text-end">{{ number_format((float) $invoice->lines()->sum('total'), 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">{{ __('ui.no_data') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('invoice.index') }}" class="btn btn-sm btn-outline-primary">
                        {{ __('ui.view_all') }}
                    </a>
                </div>
            </div>
        </div>
        @endif
        @if(auth()->user() && \App\Support\Access::can(auth()->user(), 'customers'))
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('ui.recent_customers') }}</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        @forelse ($recentCustomers as $customer)
                            <li class="mb-3">
                                <a href="{{ route('customer.show', $customer->customer_id) }}"
                                    class="d-block fw-semibold">{{ $customer->customer_name }}</a>
                                <small class="text-muted">{{ $customer->customer_number }} &middot;
                                    {{ $customer->status }}</small>
                            </li>
                        @empty
                            <li class="text-center text-muted">{{ __('ui.no_data') }}</li>
                        @endforelse
                    </ul>
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('customer.index') }}" class="btn btn-sm btn-outline-primary">
                        {{ __('ui.view_all') }}
                    </a>
                </div>
            </div>
        </div>
        @endif
    </div>
@endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        $(function() {
            $('.show-row').css('cursor', 'pointer').on('click', function() {
                window.location = $(this).data('url');
            });

            $('#revenue-year').on('change', function() {
                this.form.submit();
            });

            const canvas = document.getElementById('revenueChart');
            if (canvas && window.Chart) {
                new Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels: @json($revenueChart['labels']),
                        datasets: [{
                            label: @json(__('ui.revenue')),
                            data: @json($revenueChart['values']),
                            backgroundColor: 'rgba(37, 99, 235, 0.18)',
                            borderColor: '#2563eb',
                            borderWidth: 1.5,
                            borderRadius: 6,
                            maxBarThickness: 34
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return window.formatMoney(context.parsed.y || 0);
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { grid: { display: false } },
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return window.formatMoney(value);
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
@endpush
