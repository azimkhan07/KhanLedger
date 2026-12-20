<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\Locales::direction() }}">
@php
    $currentUser = auth()->user();
    $brandName = ($currentUser instanceof \App\Models\User) ? $currentUser->brandName() : \App\Models\AppSetting::getValue('app_name', config('app.name', 'KhanLedger'));
    $brandFavicon = ($currentUser instanceof \App\Models\User) ? $currentUser->brandFaviconUrl() : asset(\App\Models\AppSetting::getValue('app_logo', 'assets/img/logo-small.png'));
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $brandName)</title>
    <link rel="icon" type="image/png" href="{{ $brandFavicon }}?v={{ time() }}">
    <link rel="shortcut icon" href="{{ $brandFavicon }}?v={{ time() }}">
    <link rel="apple-touch-icon" href="{{ $brandFavicon }}?v={{ time() }}">
    @include('partials.css')
    @stack('styles')
</head>

<body>
    <div id="app-loader" class="app-loader">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
    <div class="main-wrapper">
        @include('partials.topnav')
        @include('partials.sidebar')
        <div class="page-wrapper">
            <div class="content container-fluid">
                @yield('content')
            </div>
        </div>
    </div>
    @include('partials.js')
    @include('partials.flash-toast')
    @vite('resources/js/app.js')
    @stack('scripts')
</body>

</html>
