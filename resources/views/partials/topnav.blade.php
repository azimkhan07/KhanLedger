@php
    $currentUser = auth()->user();
    $unreadCount = $currentUser ? $currentUser->unreadNotifications()->count() : 0;
    $navNotifications = $currentUser ? $currentUser->notifications()->latest()->take(5)->get() : collect();
    $locale = app()->getLocale();
    $languages = [
        'en' => ['label' => __('ui.english'), 'flag' => 'us'],
        'fr' => ['label' => __('ui.french'), 'flag' => 'fr'],
        'es' => ['label' => __('ui.spanish'), 'flag' => 'es'],
        'de' => ['label' => __('ui.german'), 'flag' => 'de'],
    ];
    $currentLanguage = $languages[$locale] ?? $languages['en'];
    $appName = \App\Models\AppSetting::getValue('app_name', config('app.name', 'KhanLedger'));
    $appLogo = \App\Models\AppSetting::getValue('app_logo', 'assets/img/logo.png');
    $appLogoUrl = asset($appLogo).($appLogo === 'assets/img/logo.png' ? '?v=3' : '');
    $navCountries = \App\Support\CountryConfig::active();
    $selectedCountryCode = strtoupper($currentUser?->preferences['country_code'] ?? 'SA');
    $selectedCountry = $navCountries[$selectedCountryCode] ?? ($navCountries['IN'] ?? reset($navCountries));
    $selectedCountryCode = $selectedCountry['code'] ?? $selectedCountryCode;
@endphp

<div class="header">

    <div class="header-left">
        <a href="{{ route('dashboard') }}" class="logo">
            <img src="{{ $appLogoUrl }}" alt="{{ $appName }}" onerror="this.src='{{ asset('assets/img/logo.png') }}?v=3'">
        </a>
        <a href="{{ route('dashboard') }}" class="logo logo-small">
            <img src="{{ asset('assets/img/logo-small.png') }}?v=3" alt="{{ $appName }}" width="30" height="30">
        </a>
    </div>


    <a href="javascript:void(0);" id="toggle_btn">
        <i class="fas fa-bars"></i>
    </a>


    @if($currentUser && \App\Support\Access::can($currentUser, 'dashboard'))
    <div class="top-nav-search">
        <form method="GET" action="{{ route('search') }}">
            <input type="text" name="q" class="form-control" placeholder="{{ __('ui.search_placeholder') }}"
                value="{{ request('q') }}">
            <button class="btn" type="submit"><i class="fas fa-search"></i></button>
        </form>
    </div>
    @endif


    <a class="mobile_btn" id="mobile_btn">
        <i class="fas fa-bars"></i>
    </a>


    <ul class="nav nav-tabs user-menu">

        @if($currentUser && \App\Support\Access::can($currentUser, 'settings'))
        <li class="nav-item dropdown has-arrow flag-nav">
            <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" role="button" title="Country">
                <img src="{{ asset('assets/img/flags/'.($selectedCountry['flag'] ?? strtolower($selectedCountryCode).'.png')) }}" alt="" height="20" onerror="this.style.display='none'">
                <span>{{ $selectedCountry['name'] ?? $selectedCountryCode }}</span>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                @foreach ($navCountries as $code => $country)
                    <a href="{{ route('settings.edit') }}#country-{{ $code }}" class="dropdown-item {{ strtoupper($selectedCountryCode) === strtoupper($code) ? 'active' : '' }}">
                        <img src="{{ asset('assets/img/flags/'.($country['flag'] ?? strtolower($code).'.png')) }}" alt="" height="16" onerror="this.style.display='none'">
                        {{ $country['name'] }}
                    </a>
                @endforeach
            </div>
        </li>
        @endif

        <li class="nav-item dropdown has-arrow flag-nav">
            <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" role="button">
                <img src="{{ asset('assets/img/flags/'.$currentLanguage['flag'].'.png') }}" alt="" height="20">
                <span>{{ $currentLanguage['label'] }}</span>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                @foreach ($languages as $code => $language)
                    <a href="{{ route('language.switch', $code) }}"
                        class="dropdown-item {{ $locale === $code ? 'active' : '' }}">
                        <img src="{{ asset('assets/img/flags/'.$language['flag'].'.png') }}" alt="" height="16">
                        {{ $language['label'] }}
                    </a>
                @endforeach
            </div>
        </li>


        @if($currentUser && \App\Support\Access::can($currentUser, 'notifications'))
        <li class="nav-item dropdown">
            <a href="#" class="dropdown-toggle nav-link" data-bs-toggle="dropdown">
                <i data-feather="bell"></i>
                @if ($unreadCount > 0)
                    <span class="badge rounded-pill">{{ $unreadCount }}</span>
                @endif
            </a>
            <div class="dropdown-menu notifications">
                <div class="topnav-dropdown-header">
                    <span class="notification-title">{{ __('ui.notifications') }}</span>
                    <form method="POST" action="{{ route('notifications.clear') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="clear-noti btn btn-link p-0">{{ __('ui.clear_all') }}</button>
                    </form>
                </div>
                <div class="noti-content">
                    <ul class="notification-list">
                        @forelse ($navNotifications as $notification)
                            <li class="notification-message">
                                <a href="{{ route('notifications.read', $notification->id) }}">
                                    <div class="media d-flex">
                                        <span class="avatar avatar-sm">
                                            <span class="avatar-title rounded-circle bg-primary-light">
                                                <i data-feather="{{ $notification->data['icon'] ?? 'bell' }}"></i>
                                            </span>
                                        </span>
                                        <div class="media-body">
                                            <p class="noti-details">
                                                <span class="noti-title">{{ $notification->data['title'] ?? '' }}</span>
                                                {{ $notification->data['message'] ?? '' }}
                                            </p>
                                            <p class="noti-time"><span
                                                    class="notification-time">{{ $notification->created_at->diffForHumans() }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </a>
                            </li>
                        @empty
                            <li class="notification-message">
                                <span class="d-block p-3 text-muted">{{ __('ui.no_notifications') }}</span>
                            </li>
                        @endforelse
                    </ul>
                </div>
                <div class="topnav-dropdown-footer">
                    <a href="{{ route('notifications.index') }}">{{ __('ui.view_all_notifications') }}</a>
                </div>
            </div>
        </li>
        @endif


        <li class="nav-item dropdown has-arrow main-drop">
            <a href="#" class="dropdown-toggle nav-link" data-bs-toggle="dropdown">
                <span class="user-img">
                    <img src="{{ $currentUser ? $currentUser->avatarUrl() : asset('assets/img/profiles/avatar-01.jpg') }}" alt="">
                    <span class="status online"></span>
                </span>
                <span>{{ $currentUser->name ?? 'Admin' }}</span>
            </a>
            <div class="dropdown-menu">
                <a class="dropdown-item" href="{{ route('profile.edit') }}"><i data-feather="user" class="me-1"></i>
                    {{ __('ui.profile') }}</a>
                @if($currentUser && \App\Support\Access::can($currentUser, 'settings'))
                <a class="dropdown-item" href="{{ route('settings.edit') }}"><i data-feather="settings"
                        class="me-1"></i> {{ __('ui.settings') }}</a>
                @endif
                <a class="dropdown-item" href="{{ route('logout') }}"><i data-feather="log-out" class="me-1"></i>
                    {{ __('ui.logout') }}</a>
            </div>
        </li>

    </ul>

</div>
