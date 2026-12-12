<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - KhanLedger</title>
    @include('partials.css')
    <style>
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f4f6f9;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
        }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <div class="card login-card">
            <div class="card-body">
                <div class="text-center mb-4">
                    <h4 class="text-primary mb-1">KhanLedger</h4><small class="text-muted d-block mb-2">Accounting � ERP � Inventory</small>
                    <p class="text-muted mb-0">{{ __('ui.login') }}</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="form-group">
                        <label>{{ __('ui.email') }}</label>
                        <input type="email" name="email" class="form-control form-control-sm"
                            value="{{ old('email') }}" autocomplete="username" required autofocus>
                    </div>
                    <div class="form-group">
                        <label>{{ __('ui.password') }}</label>
                        <input type="password" name="password" class="form-control form-control-sm"
                            autocomplete="current-password" required>
                    </div>
                    <div class="form-group form-check">
                        <input type="checkbox" name="remember" class="form-check-input" id="remember">
                        <label class="form-check-label" for="remember">{{ __('ui.remember_me') }}</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i data-feather="log-in"></i> {{ __('ui.sign_in') }}
                    </button>
                </form>

                @unless ($hasSuperAdmin ?? true)
                    <hr>
                    <p class="text-center small mb-0">
                        No super admin found.
                        <a href="{{ route('super-admin.register') }}">Create super admin</a>
                    </p>
                @endunless
            </div>
        </div>
    </div>
    @include('partials.js')
    @include('partials.flash-toast')
</body>

</html>
