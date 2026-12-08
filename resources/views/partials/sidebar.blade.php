<div class="sidebar" id="sidebar">
    <div class="sidebar-inner slimscroll">
        <div id="sidebar-menu" class="sidebar-menu">
            <ul>
                <li class="menu-title"><span>{{ __('ui.main') }}</span></li>
                <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <a href="{{ route('dashboard') }}"><i data-feather="home"></i> <span>{{ __('ui.dashboard') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('customer.*') ? 'active' : '' }}">
                    <a href="{{ route('customer.index') }}"><i data-feather="users"></i>
                        <span>{{ __('ui.customer') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('sales-order.*') ? 'active' : '' }}">
                    <a href="{{ route('sales-order.index') }}"><i data-feather="clipboard"></i>
                        <span>{{ __('ui.sales_order') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                    <a href="{{ route('inventory.index') }}"><i data-feather="package"></i>
                        <span>{{ __('ui.inventory') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('returns.*') ? 'active' : '' }}">
                    <a href="{{ route('returns.index') }}"><i data-feather="rotate-ccw"></i>
                        <span>{{ __('ui.returns') }}</span></a>
                </li>
                <li class="menu-title"><span>{{ __('ui.accounting') }}</span></li>
                <li class="{{ request()->routeIs('accounting.accounts', 'accounting.ledger') ? 'active' : '' }}">
                    <a href="{{ route('accounting.accounts') }}"><i data-feather="book-open"></i>
                        <span>{{ __('ui.accounts') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.vouchers*') ? 'active' : '' }}">
                    <a href="{{ route('accounting.vouchers') }}"><i data-feather="file-text"></i>
                        <span>{{ __('ui.vouchers') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.trial-balance') ? 'active' : '' }}">
                    <a href="{{ route('accounting.trial-balance') }}"><i data-feather="bar-chart-2"></i>
                        <span>Trial Balance</span></a>
                </li>
                <li class="{{ request()->routeIs('accounting.day-book') ? 'active' : '' }}">
                    <a href="{{ route('accounting.day-book') }}"><i data-feather="calendar"></i>
                        <span>Day Book</span></a>
                </li>
                <li class="{{ request()->routeIs('invoice.*') ? 'active' : '' }}">
                    <a href="{{ route('invoice.index') }}"><i data-feather="file-text"></i>
                        <span>{{ __('ui.invoice') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('payment.*') ? 'active' : '' }}">
                    <a href="{{ route('payment.index') }}"><i data-feather="dollar-sign"></i>
                        <span>{{ __('ui.payment') }}</span></a>
                </li>
                <li class="{{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                    <a href="{{ route('notifications.index') }}"><i data-feather="bell"></i>
                        <span>{{ __('ui.notifications') }}</span></a>
                </li>
                <li>
                    <a href="{{ route('logout') }}"><i data-feather="power"></i> <span>{{ __('ui.logout') }}</span></a>
                </li>
            </ul>
        </div>
    </div>
</div>
