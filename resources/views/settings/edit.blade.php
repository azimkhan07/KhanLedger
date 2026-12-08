@extends('layouts.app')

@section('title', __('ui.settings').' - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">{{ __('ui.settings') }}</h3>
            </div>
            @if(auth()->user()?->isSuperAdmin())
            <div class="col-auto">
                <a href="{{ route('settings.users.index') }}" class="btn btn-outline-primary btn-sm">Users & Access</a>
            </div>
            @endif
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

                    <form method="POST" action="{{ route('settings.update') }}">
                        @csrf
                        @method('PUT')

                        <h6>{{ __('ui.preferences') }}</h6>
                        <hr>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.language') }}</label>
                                    <select name="locale" class="form-control">
                                        @foreach (['en' => 'English', 'fr' => 'French', 'es' => 'Spanish', 'de' => 'German'] as $value => $label)
                                            <option value="{{ $value }}"
                                                {{ old('locale', $preferences['locale'] ?? app()->getLocale()) === $value ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Default Country</label>
                                    <select name="country_code" id="default_country_code" class="form-control">
                                        @foreach(($countries ?? []) as $code => $cfg)
                                            <option value="{{ $code }}" data-currency="{{ $cfg['currency'] }}" {{ old('country_code', $preferences['country_code'] ?? 'OTHER') === $code ? 'selected' : '' }}>{{ $cfg['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.default_org') }}</label>
                                    <input type="text" name="org_id" class="form-control"
                                        value="{{ old('org_id', $preferences['org_id'] ?? '') }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.default_currency') }}</label>
                                    <input type="text" name="currency" id="default_currency" class="form-control"
                                        value="{{ old('currency', $preferences['currency'] ?? '') }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.default_payment_term') }}</label>
                                    <input type="text" name="payment_term" class="form-control"
                                        value="{{ old('payment_term', $preferences['payment_term'] ?? '') }}">
                                </div>
                            </div>
                        </div>

                        <p class="text-muted mb-3">
                            {{ __('ui.settings_help') }}
                        </p>

                        <button type="submit" class="btn btn-primary">
                            <i data-feather="save"></i> {{ __('ui.save') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$(function(){
  function syncCurrency(){
    const opt = $('#default_country_code').find('option:selected');
    const cur = opt.data('currency');
    if(cur && !$('#default_currency').val()) { $('#default_currency').val(cur); }
  }
  $('#default_country_code').on('change', function(){
    const cur = $(this).find('option:selected').data('currency');
    if(cur) $('#default_currency').val(cur);
  });
  syncCurrency();
});
</script>
@endpush
