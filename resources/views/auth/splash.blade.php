<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\Locales::direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $shopName }} - KhanLedger</title>
    <link rel="icon" type="image/png" href="{{ auth()->user()->brandFaviconUrl() }}?v={{ time() }}">
    <link rel="shortcut icon" href="{{ auth()->user()->brandFaviconUrl() }}?v={{ time() }}">
    @include('partials.css')
    <style>
        .splash-wrap { min-height:100vh; display:flex; align-items:center; justify-content:center; background:#f4f6f9; }
        .splash-card { width:100%; max-width:420px; text-align:center; padding:36px 24px; background:#fff; border-radius:12px; box-shadow:0 10px 30px rgba(15,23,42,.08); }
        .splash-logo { max-width:180px; max-height:90px; object-fit:contain; margin-bottom:18px; }
        .splash-name { font-weight:700; font-size:1.5rem; margin-bottom:6px; }
        .splash-sub { color:#64748b; margin-bottom:24px; font-size:.875rem; }
    </style>
</head>
<body>
    <div class="splash-wrap">
        <div class="splash-card">
            <img src="{{ $logoUrl }}" alt="{{ $shopName }}" class="splash-logo" onerror="this.src='{{ asset('assets/img/logo.png') }}'">
            <div class="splash-name">{{ $shopName }}</div>
            <div class="splash-sub">Welcome to your workspace</div>
            <a href="{{ route('brand.splash.continue') }}" class="btn btn-primary btn-sm">Continue</a>
        </div>
    </div>
    @include('partials.js')
</body>
</html>
