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
                <a href="{{ route('settings.audit') }}" class="btn btn-outline-secondary btn-sm me-1">Audit Trail</a>
                <a href="{{ route('settings.errors') }}" class="btn btn-outline-danger btn-sm me-1">System Errors</a>
                <a href="{{ route('settings.errors.report') }}" class="btn btn-outline-success btn-sm me-1">Fixed Errors Report</a>
                <a href="{{ route('settings.languages.index') }}" class="btn btn-outline-info btn-sm me-1">Languages</a>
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

                    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <h6>{{ __('ui.preferences') }}</h6>
                        <hr>
                        <div class="row">
                            @if(auth()->user()?->isSuperAdmin())
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>App / Company Name</label>
                                    <input type="text" name="app_name" class="form-control form-control-sm" value="{{ old('app_name', \App\Models\AppSetting::getValue('app_name', config('app.name'))) }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Logo</label>
                                    <input type="file" name="app_logo" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp">
                                    <small class="text-muted">Super admin can change branding for delivery.</small>
                                </div>
                            </div>
                            @endif
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.language') }}</label>
                                    <select name="locale" class="form-control form-control-sm">
                                        @foreach (($locales ?? []) as $value => $meta)
                                            <option value="{{ $value }}"
                                                {{ old('locale', $preferences['locale'] ?? app()->getLocale()) === $value ? 'selected' : '' }}>
                                                {{ $meta['flag'] }} {{ $meta['label'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if(count($locales ?? []) <= 2)
                                        <small class="text-muted">This account is limited to Arabic + English.</small>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.country') }}</label>
                                    @if(auth()->user()?->isSuperAdmin())
                                        <select name="country_code" id="default_country_code" class="form-control form-control-sm">
                                            @foreach(($countries ?? []) as $code => $cfg)
                                                <option value="{{ $code }}" data-currency="{{ $cfg['currency'] }}" {{ old('country_code', $preferences['country_code'] ?? 'OTHER') === $code ? 'selected' : '' }}>{{ \App\Support\Locales::flagEmoji($code) }} {{ $cfg['name'] }}</option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">Only admin-allowed active countries appear here.</small>
                                    @else
                                        @php($currentCountry = \App\Support\CountryConfig::get($preferences['country_code'] ?? auth()->user()->country_code))
                                        <input type="text" class="form-control form-control-sm" value="{{ \App\Support\Locales::flagEmoji($preferences['country_code'] ?? auth()->user()->country_code) }} {{ $currentCountry['name'] ?? '' }}" disabled>
                                        <small class="text-muted">Country is assigned by the super admin.</small>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.default_org') }}</label>
                                    <input type="text" name="org_id" class="form-control form-control-sm"
                                        value="{{ old('org_id', $preferences['org_id'] ?? '') }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.default_currency') }}</label>
                                    <input type="text" name="currency" id="default_currency" class="form-control form-control-sm"
                                        value="{{ old('currency', $preferences['currency'] ?? '') }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>{{ __('ui.default_payment_term') }}</label>
                                    <input type="text" name="payment_term" class="form-control form-control-sm"
                                        value="{{ old('payment_term', $preferences['payment_term'] ?? '') }}">
                                </div>
                            </div>
                        </div>

                        <p class="text-muted mb-3">
                            {{ __('ui.settings_help') }}
                        </p>

                        <button type="submit" class="btn btn-sm btn-primary">
                            <i data-feather="save"></i> {{ __('ui.save') }}
                        </button>
                    </form>
                </div>
            </div>

            @if(auth()->user()?->isSuperAdmin())
            <div class="card mt-3">
                <div class="card-header"><h5 class="card-title mb-0">Country Setup (Admin)</h5></div>
                <div class="card-body">
                    <p class="text-muted small">Active countries only will show in forms/dropdowns. Staff will see only active countries allowed by admin.</p>
                    <form method="POST" action="{{ route('settings.countries.active') }}" class="mb-3">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            @foreach(($allCountries ?? []) as $code => $cfg)
                                <div class="col-md-4 col-6 mb-2">
                                    <label class="d-flex align-items-center gap-2 mb-0">
                                        <input type="checkbox" name="active_countries[]" value="{{ $code }}" {{ in_array($code, $activeCodes ?? []) ? 'checked' : '' }}>
                                        <img src="{{ asset('assets/img/flags/'.($cfg['flag'] ?? strtolower($code).'.png')) }}" alt="" style="width:20px;height:14px;object-fit:cover;border:1px solid #ddd" onerror="this.style.display='none'">
                                        <span>{{ $cfg['name'] }} <small class="text-muted">({{ $code }})</small></span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <button class="btn btn-sm btn-primary mt-2">Save Active Countries</button>
                    </form>

                    <hr>
                    <h6>Add / Update Country</h6>
                    <form method="POST" action="{{ route('settings.countries.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-2">
                            <div class="col-md-2"><label class="form-label">Code</label><input name="code" class="form-control form-control-sm" placeholder="IN" required></div>
                            <div class="col-md-3"><label class="form-label">Country Name</label><input name="name" class="form-control form-control-sm" placeholder="India" required></div>
                            <div class="col-md-2"><label class="form-label">Currency</label><input name="currency" class="form-control form-control-sm" placeholder="INR"></div>
                            <div class="col-md-2"><label class="form-label">Tax Mode</label>
                                <select name="tax_mode" class="form-select form-select-sm"><option value="vat">VAT</option><option value="gst">GST (CGST+SGST)</option></select>
                            </div>
                            <div class="col-md-3"><label class="form-label">Flag (png/jpg)</label><input type="file" name="flag_file" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp"></div>
                            <div class="col-md-3"><label class="form-label">Tax ID Label</label><input name="tax_id_label" class="form-control form-control-sm" placeholder="GSTIN / VAT No."></div>
                            <div class="col-md-3"><label class="form-label">Tax Reg No Label</label><input name="tax_no_label" class="form-control form-control-sm" placeholder="PAN / Tax No."></div>
                            <div class="col-md-3"><label class="form-label">Business ID Label</label><input name="business_id_label" class="form-control form-control-sm" placeholder="CIN / CR No."></div>
                            <div class="col-md-3"><label class="form-label">Tax Rate Label</label><input name="tax_rate_label" class="form-control form-control-sm" placeholder="GST/VAT %"></div>
                            <div class="col-md-3"><label class="form-label">Bank Code Label</label><input name="bank_code_label" class="form-control form-control-sm" placeholder="IFSC / SWIFT"></div>
                            <div class="col-md-3"><label class="form-label">Account Label</label><input name="bank_account_label" class="form-control form-control-sm" placeholder="Account / IBAN"></div>
                            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-outline-primary w-100">Save Country</button></div>
                        </div>
                    </form>

                    @if(!empty($allCountries))
                    <div class="table-responsive mt-3">
                        <table class="table table-sm mb-0"><thead><tr><th>Flag</th><th>Code</th><th>Name</th><th>Currency</th><th>Tax</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @foreach($allCountries as $code => $cfg)
                            @php($isActive = in_array($code, $activeCodes ?? []))
                            <tr>
                                <td><img src="{{ asset('assets/img/flags/'.($cfg['flag'] ?? strtolower($code).'.png')) }}" style="width:22px;height:14px;object-fit:cover;border:1px solid #ddd" onerror="this.style.display='none'"></td>
                                <td>{{ $code }}</td>
                                <td>{{ $cfg['name'] }}</td>
                                <td>{{ $cfg['currency'] ?? '' }}</td>
                                <td>{{ strtoupper($cfg['tax_mode'] ?? 'vat') }}</td>
                                <td>{!! $isActive ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Hidden</span>' !!}</td>
                                <td>
                                    @if($code !== 'OTHER')
                                        <form method="POST" action="{{ route('settings.countries.destroy', $code) }}" onsubmit="return confirm('Remove this country?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Remove</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody></table>
                    </div>
                    @endif
                </div>
            </div>
            @endif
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
