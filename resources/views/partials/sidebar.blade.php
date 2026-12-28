<div class="sidebar" id="sidebar">
    <div class="sidebar-inner slimscroll">
        <div id="sidebar-menu" class="sidebar-menu">
            <ul>
                @php($u = auth()->user())
                <li class="menu-title"><span>{{ __('ui.main') }}</span></li>
                @if($u && \App\Support\Access::can($u,'dashboard'))
                <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <a href="{{ route('dashboard') }}"><i data-feather="home"></i> <span>{{ __('ui.dashboard') }}</span></a>
                </li>
                @endif
                @if($u && \App\Support\Access::can($u,'customers'))
                <li class="{{ request()->routeIs('customer.*') ? 'active' : '' }}">
                    <a href="{{ route('customer.index') }}"><i data-feather="users"></i>
                        <span>{{ __('ui.customer') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('supplier.*') ? 'active' : '' }}">
                    <a href="{{ route('supplier.index') }}"><i data-feather="truck"></i>
                        <span>Suppliers</span></a>
                </li>
                @endif
                @if($u && \App\Support\Access::can($u,'sales_orders'))
                <li class="{{ request()->routeIs('sales-order.*') ? 'active' : '' }}">
                    <a href="{{ route('sales-order.index') }}"><i data-feather="clipboard"></i>
                        <span>{{ __('ui.sales_order') }}</span></a>
                </li>
                @endif
                @if($u && \App\Support\Access::can($u,'inventory'))
                <li class="{{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                    <a href="{{ route('inventory.index') }}"><i data-feather="package"></i>
                        <span>{{ __('ui.inventory') }}</span></a>
                </li>
                @endif
                @if($u && \App\Support\Access::can($u,'returns'))
                <li class="{{ request()->routeIs('returns.*') ? 'active' : '' }}">
                    <a href="{{ route('returns.index') }}"><i data-feather="rotate-ccw"></i>
                        <span>{{ __('ui.returns') }}</span></a>
                </li>
                @endif

                @if($u && (\App\Support\Access::can($u,'accounting') || \App\Support\Access::can($u,'invoices') || \App\Support\Access::can($u,'payments')))
                @php($fyBadge = \App\Support\CountryConfig::financialYearBounds($u?->preferences['country_code'] ?? 'OTHER'))
                <li class="menu-title"><span>{{ __('ui.accounting') }} · {{ $fyBadge['short_label'] }}</span></li>
                @endif
                @if($u && \App\Support\Access::can($u,'accounting'))
                <li class="{{ request()->routeIs('accounting.accounts', 'accounting.ledger') ? 'active' : '' }}">
                    <a href="{{ route('accounting.accounts') }}"><i data-feather="book-open"></i>
                        <span>{{ __('ui.accounts') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.vouchers*') ? 'active' : '' }}">
                    <a href="{{ route('accounting.vouchers') }}"><i data-feather="file-text"></i>
                        <span>{{ __('ui.vouchers') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.notes*') ? 'active' : '' }}">
                    <a href="{{ route('accounting.notes.index') }}"><i data-feather="file-minus"></i>
                        <span>Credit/Debit Notes</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.bills*') ? 'active' : '' }}">
                    <a href="{{ route('accounting.bills.index') }}"><i data-feather="file-text"></i>
                        <span>Vendor Bills</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.trial-balance') ? 'active' : '' }}">
                    <a href="{{ route('accounting.trial-balance') }}"><i data-feather="bar-chart-2"></i>
                        <span>Trial Balance</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.day-book') ? 'active' : '' }}">
                    <a href="{{ route('accounting.day-book') }}"><i data-feather="calendar"></i>
                        <span>Day Book</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.profit-loss') ? 'active' : '' }}">
                    <a href="{{ route('accounting.profit-loss') }}"><i data-feather="trending-up"></i>
                        <span>Profit & Loss</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.balance-sheet') ? 'active' : '' }}">
                    <a href="{{ route('accounting.balance-sheet') }}"><i data-feather="layers"></i>
                        <span>Balance Sheet</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.party-ledger') ? 'active' : '' }}">
                    <a href="{{ route('accounting.party-ledger') }}"><i data-feather="user-check"></i>
                        <span>Party Ledger</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.customer-balances*') ? 'active' : '' }}">
                    <a href="{{ route('accounting.customer-balances') }}"><i data-feather="users"></i>
                        <span>Customer Balances</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.cash-book') ? 'active' : '' }}">
                    <a href="{{ route('accounting.cash-book') }}"><i data-feather="book"></i>
                        <span>Cash / Bank Book</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.tax-report') ? 'active' : '' }}">
                    <a href="{{ route('accounting.tax-report') }}"><i data-feather="percent"></i>
                        <span>Tax Report</span></a>
                </li>
                @endif
                @if($u && \App\Support\Access::can($u,'invoices'))
                <li class="{{ request()->routeIs('invoice.*') ? 'active' : '' }}">
                    <a href="{{ route('invoice.index') }}"><i data-feather="file-text"></i>
                        <span>{{ __('ui.invoice') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('invoice.approvals') || request()->routeIs('invoice.approval') ? 'active' : '' }}">
                    <a href="{{ route('invoice.approvals') }}"><i data-feather="check-circle"></i>
                        <span>Approvals</span></a>
                </li>
                @endif
                @if($u && \App\Support\Access::can($u,'payments'))
                <li class="{{ request()->routeIs('payment.*') ? 'active' : '' }}">
                    <a href="{{ route('payment.index') }}"><i data-feather="dollar-sign"></i>
                        <span>{{ __('ui.payment') }}</span></a>
                </li>
                @endif
                @if($u && $u->isSuperAdmin())
                <li class="{{ request()->routeIs('settings.shops.*') ? 'active' : '' }}">
                    <a href="{{ route('settings.shops.index') }}"><i data-feather="home"></i>
                        <span>Shops</span></a>
                </li>
                @endif
                @if($u && ($u->isSuperAdmin() || $u->isShopOwner()) && \App\Support\Access::can($u, 'users'))
                <li class="{{ request()->routeIs('settings.users.*') ? 'active' : '' }}">
                    <a href="{{ route('settings.users.index') }}"><i data-feather="shield"></i>
                        <span>{{ $u->isSuperAdmin() ? 'Users & Access' : 'My Staff' }}</span></a>
                </li>
                @endif
                <li>
                    <a href="{{ route('logout') }}"><i data-feather="power"></i> <span>{{ __('ui.logout') }}</span></a>
                </li>
            </ul>
        </div>
    </div>
</div>
