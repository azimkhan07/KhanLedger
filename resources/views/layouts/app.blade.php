<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\Locales::direction() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'KhanLedger - Digital Invoicing Software')</title>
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
