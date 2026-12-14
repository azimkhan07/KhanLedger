<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\Locales::direction() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Registration - KhanLedger</title>
    @include('partials.css')
    <style>
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f4f6f9;
            padding: 20px;
        }

        .login-card {
            width: 100%;
            max-width: 460px;
        }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <div class="card login-card">
            <div class="card-body">
                <div class="text-center mb-4">
                    <h4 class="text-primary mb-1">KhanLedger</h4>
                    <small class="text-muted d-block mb-2">Recovery Registration</small>
                    <p class="text-muted mb-0">Create the system owner account</p>
                </div>

                <div class="alert alert-warning small">
                    <i class="fa fa-shield"></i> No super admin found. This page works only once — create the super admin account now.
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

                <form method="POST" action="{{ route('super-admin.register.store') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control form-control-sm"
                            value="{{ old('name') }}" required autofocus>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control form-control-sm"
                            value="{{ old('email') }}" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control form-control-sm" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="password_confirmation" class="form-control form-control-sm" required>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary btn-block">
                        <i class="fa fa-user-plus"></i> Create Super Admin
                    </button>
                    <p class="text-center small mt-3 mb-0"><a href="{{ route('login') }}">Back to login</a></p>
                </form>
            </div>
        </div>
    </div>
    @include('partials.js')
    @include('partials.flash-toast')
</body>

</html>
