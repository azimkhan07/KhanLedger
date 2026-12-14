@extends('layouts.app')

@section('title', __('ui.profile').' - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">{{ __('ui.profile') }}</h3>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8 offset-md-2">
            <div class="card">
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <h6>Profile Photo</h6>
                        <hr>
                        <div class="row align-items-center">
                            <div class="col-md-3 mb-2">
                                <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}"
                                    style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:2px solid #e5e7eb;">
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label>{{ __('ui.profile') }} Photo</label>
                                    <input type="file" name="avatar" class="form-control form-control-sm" accept="image/*">
                                    <small class="text-muted">Saved to assets/img/profiles</small>
                                </div>
                            </div>
                        </div>

                        <h6 class="mt-3">Account Details</h6>
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('ui.name') }}</label>
                                    <input type="text" name="name" class="form-control form-control-sm"
                                        value="{{ old('name', $user->name) }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('ui.email') }}</label>
                                    <input type="email" name="email" class="form-control form-control-sm"
                                        value="{{ old('email', $user->email) }}" required>
                                </div>
                            </div>
                        </div>

                        <h6 class="mt-3">{{ __('ui.language') }} &amp; {{ __('ui.country') }}</h6>
                        <hr>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('ui.language') }}</label>
                                    @php($localeOptions = \App\Support\Locales::optionsFor($user))
                                    <select name="locale" class="form-control form-control-sm">
                                        @foreach ($localeOptions as $code => $meta)
                                            <option value="{{ $code }}" {{ ($user->preferences['locale'] ?? app()->getLocale()) === $code ? 'selected' : '' }}>
                                                {{ $meta['flag'] }} {{ $meta['label'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if(count($localeOptions) <= 2)
                                        <small class="text-muted">Arabic accounts use Arabic + English only.</small>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>{{ __('ui.country') }}</label>
                                    @php($profileCountry = \App\Support\CountryConfig::get($user->effectiveCountryCode()))
                                    <input type="text" class="form-control form-control-sm" value="{{ \App\Support\Locales::flagEmoji($user->effectiveCountryCode()) }} {{ $profileCountry['name'] ?? '' }}" disabled>
                                    <small class="text-muted">Assigned by the super admin.</small>
                                </div>
                            </div>
                        </div>

                        <h6 class="mt-3">{{ __('ui.change_password') }}</h6>
                        <hr>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.current_password') }}</label>
                                    <input type="password" name="current_password" class="form-control form-control-sm"
                                        autocomplete="current-password">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.new_password') }}</label>
                                    <input type="password" name="password" class="form-control form-control-sm"
                                        autocomplete="new-password">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.confirm_password') }}</label>
                                    <input type="password" name="password_confirmation" class="form-control form-control-sm"
                                        autocomplete="new-password">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-sm btn-primary">
                            <i data-feather="save"></i> {{ __('ui.save') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
