@extends('layouts.app')

@section('title', ($context === 'owner' ? 'Shop Owners' : 'Staff').' - KhanLedger')

@push('styles')
<style>
    .status-control { display: flex; align-items: center; gap: 8px; }
    .status-switch { position: relative; display: inline-block; width: 44px; height: 24px; margin: 0; cursor: pointer; flex: 0 0 auto; }
    .status-switch input[type="checkbox"] { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; margin: 0; cursor: pointer; z-index: 2; }
    .status-switch input[type="hidden"] { display: none; }
    .status-slider { position: absolute; inset: 0; background: #cbd5e1; border-radius: 999px; transition: background .25s ease; }
    .status-slider:before { content: ""; position: absolute; height: 18px; width: 18px; left: 3px; top: 3px; background: #fff; border-radius: 50%; box-shadow: 0 1px 2px rgba(15,23,42,.3); transition: transform .25s ease; }
    .status-switch input:checked + .status-slider { background: #007EA7; }
    .status-switch input:checked + .status-slider:before { transform: translateX(20px); }
    [dir="rtl"] .status-switch input:checked + .status-slider:before { transform: translateX(-20px); }
    .status-switch input:focus-visible + .status-slider { box-shadow: 0 0 0 3px rgba(0,126,167,.3); }
    .status-badge { min-width: 62px; text-align: center; font-size: .72rem; }
    .country-pill { display: inline-flex; align-items: center; gap: 6px; }
</style>
@endpush

@section('content')
    @php $actor = auth()->user(); @endphp
    @php $countryLanguageJson = json_encode($countryLanguages); @endphp
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">{{ $context === 'owner' ? 'Shop Owners' : 'My Staff' }}</h3>
                @if($context === 'owner')
                    <p class="text-muted mb-0">Only super admin creates shop owners. Select the owner's country from the flag list &mdash; Arabic countries unlock Arabic + English only.</p>
                @else
                    <p class="text-muted mb-0">Create and manage your own staff. Staff language follows your country (Arabic + English for Arabic countries).</p>
                @endif
            </div>
            <div class="col-auto">
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal"><i data-feather="plus"></i> {{ $context === 'owner' ? 'Add Shop Owner' : 'Add Staff' }}</button>
            </div>
        </div>
    </div>

    @if ($actor->isSuperAdmin())
    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">Global Module Visibility</h5></div>
        <div class="card-body">
            <form method="POST" action="{{ route('settings.modules.update') }}" class="row g-2">
                @csrf
                @method('PUT')
                @foreach ($modules as $key => $label)
                    <div class="col-md-3 col-6">
                        <label class="mb-0">
                            <input type="checkbox" name="modules[{{ $key }}]" value="1" {{ ($globalModules[$key] ?? true) ? 'checked' : '' }} {{ in_array($key, ['dashboard','settings','users']) ? 'disabled' : '' }}>
                            {{ $label }}
                        </label>
                        @if(in_array($key, ['dashboard','settings','users']))
                            <input type="hidden" name="modules[{{ $key }}]" value="1">
                        @endif
                    </div>
                @endforeach
                <div class="col-12 mt-2"><button class="btn btn-primary btn-sm">Save Visibility</button></div>
            </form>
        </div>
    </div>
    @endif

    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
        <div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">{{ $context === 'owner' ? 'Add Shop Owner' : 'Add Staff' }}</h5><button type="button" class="btn btn-sm-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <form method="POST" action="{{ route('settings.users.store') }}" class="row" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="role" value="{{ $context === 'owner' ? 'shop_owner' : 'staff' }}">

                @if($context === 'owner')
                    <div class="col-md-3 form-group">
                        <label>Assign Shop</label>
                        <select name="shop_id" class="form-select form-select-sm">
                            <option value="">No shop (create shop first)</option>
                            @foreach(($shops ?? []) as $shop)
                                <option value="{{ $shop->id }}" {{ old('shop_id') == $shop->id ? 'selected' : '' }}>{{ $shop->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-3 form-group"><label>Name</label><input name="name" class="form-control form-control-sm" value="{{ old('name') }}" required></div>
                <div class="col-md-3 form-group"><label>Email</label><input name="email" type="email" class="form-control form-control-sm" value="{{ old('email') }}" required></div>
                <div class="col-md-3 form-group"><label>Profile Photo</label><input name="avatar" type="file" class="form-control form-control-sm" accept="image/*"><small class="text-muted">Optional</small></div>

                @if($context === 'owner')
                    <div class="col-md-3 form-group">
                        <label>Country</label>
                        <div class="d-flex align-items-center" style="gap:8px;">
                            <img id="countryFlagPreview" src="" alt="" style="width:28px;height:19px;object-fit:cover;border:1px solid #ddd;border-radius:3px;display:none;" onerror="this.style.display='none'">
                            <select name="country_code" id="countrySelect" class="form-control form-control-sm" required>
                                <option value="">Select country</option>
                                @foreach($countries as $code => $cfg)
                                    <option value="{{ $code }}"
                                        data-flag="{{ asset('assets/img/flags/'.($cfg['flag'] ?? strtolower($code).'.png')) }}"
                                        {{ old('country_code') === $code ? 'selected' : '' }}>
                                        {{ \App\Support\Locales::flagEmoji($code) }} {{ $cfg['name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <small class="text-muted">Flag &amp; name from active countries in Settings.</small>
                    </div>
                    @php
                        $selectedCountryForLanguages = old('country_code');
                        $defaultLanguageCodes = \App\Support\Locales::codesForCountry($selectedCountryForLanguages);
                        $selectedLanguageCodes = old('allowed_locales', $defaultLanguageCodes);
                    @endphp
                    <div class="col-md-3 form-group">
                        <label>Languages</label>
                        <select name="allowed_locales[]" id="ownerLanguageSelect" class="select2-multi form-control form-control-sm" multiple data-placeholder="Select" size="4">
                            @foreach($languageOptions as $code => $meta)
                                <option class="language-option" value="{{ $code }}" {{ in_array($code, $selectedLanguageCodes, true) ? 'selected' : '' }}>{{ $meta['flag'] }} {{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted" id="ownerLanguageHint">Country mapped languages only. Pehle country languages map karo.</small>
                    </div>
                @endif

                <div class="{{ $context === 'owner' ? 'col-md-3' : 'col-md-2' }} form-group">
                    <label>Status</label>
                    <select name="status" class="form-control form-control-sm"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                </div>
                <div class="{{ $context === 'owner' ? 'col-md-3' : 'col-md-2' }} form-group"><label>Password</label><input name="password" type="password" class="form-control form-control-sm" required></div>
                <div class="{{ $context === 'owner' ? 'col-md-3' : 'col-md-2' }} form-group"><label>Confirm</label><input name="password_confirmation" type="password" class="form-control form-control-sm" required></div>

                @if($context === 'staff')
                    <div class="col-md-3 form-group">
                        <label>Country</label>
                        @php $ownerCountryCode = $actor->effectiveCountryCode(); @endphp
                        @php $ownerCountry = \App\Support\CountryConfig::get($ownerCountryCode); @endphp
                        <div class="d-flex align-items-center" style="gap:8px;">
                            <img src="{{ asset('assets/img/flags/'.($ownerCountry['flag'] ?? strtolower((string) $ownerCountryCode).'.png')) }}" alt="" style="width:28px;height:19px;object-fit:cover;border:1px solid #ddd;border-radius:3px;" onerror="this.style.display='none'">
                            <input type="text" class="form-control form-control-sm" value="{{ \App\Support\Locales::flagEmoji($ownerCountryCode) }} {{ $ownerCountry['name'] ?? '' }}" disabled>
                        </div>
                        <small class="text-muted">Inherited from your shop (set by super admin).</small>
                    </div>
                    <div class="col-12 form-group">
                        <label class="d-block mb-1">Module Access</label>
                        <div class="d-flex flex-wrap" style="gap:6px 14px;">
                            @foreach($modules as $key => $label)
                                @continue(in_array($key, ['settings', 'users']))
                                <label class="mb-0 small">
                                    <input type="checkbox" name="permissions[{{ $key }}]" value="1"
                                        {{ $key === 'dashboard' ? 'checked disabled' : (old('permissions.'.$key) ? 'checked' : '') }}>
                                    {{ $label }}
                                </label>
                                @if($key === 'dashboard')
                                    <input type="hidden" name="permissions[{{ $key }}]" value="1">
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="col-12">
                        <div class="alert alert-danger mb-2">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <div class="col-12"><button class="btn btn-primary btn-sm">{{ $context === 'owner' ? 'Create Shop Owner' : 'Create Staff' }}</button></div>
            </form>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button></div>
        </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">{{ $context === 'owner' ? 'Existing Shop Owners' : 'Existing Staff' }}</h5></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    @if($context === 'owner')
                        <thead><tr><th>Photo</th><th>Name</th><th>Email</th><th>Country</th><th>Languages</th><th>Staff</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>
                        @forelse($users as $u)
                            @php $country = \App\Support\CountryConfig::get($u->country_code); @endphp
                            @php $isActive = ($u->status ?? 'active') === 'active'; @endphp
                            <tr>
                                <td><img src="{{ $u->avatarUrl() }}" alt="" style="width:32px;height:32px;border-radius:50%;object-fit:cover;"></td>
                                <td>{{ $u->name }}</td>
                                <td>{{ $u->email }}</td>
                                <td>
                                    <div class="d-flex align-items-center" style="gap:6px;">
                                        <img src="{{ asset('assets/img/flags/'.($country['flag'] ?? strtolower((string) $u->country_code).'.png')) }}" alt="" style="width:22px;height:15px;object-fit:cover;border:1px solid #ddd;border-radius:2px;" onerror="this.style.display='none'">
                                        <select name="country_code" form="owner-form-{{ $u->id }}" class="form-control form-control-sm owner-country-select" data-form="owner-form-{{ $u->id }}" style="min-width:150px;">
                                            @foreach($countries as $code => $cfg)
                                                <option value="{{ $code }}" {{ strtoupper((string) $u->country_code) === $code ? 'selected' : '' }}>
                                                    {{ \App\Support\Locales::flagEmoji($code) }} {{ $cfg['name'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $ownerCountry = strtoupper((string) $u->country_code);
                                        $mapped = $countryLanguages[$ownerCountry] ?? [];
                                        $selectedLocales = is_array($u->allowed_locales) ? $u->allowed_locales : $mapped;
                                    @endphp
                                    @php
                                        $labels = [];
                                        foreach (($selectedLocales ?: $mapped) as $lc) {
                                            if (isset($languageOptions[$lc])) { $labels[] = $languageOptions[$lc]['flag'].' '.$languageOptions[$lc]['label']; }
                                        }
                                    @endphp
                                    <div class="small" style="max-width:180px; white-space:normal;">{{ $labels ? implode(', ', $labels) : '—' }}</div>
                                    @if(empty($mapped))
                                        <small class="text-danger d-block">Mapped nahi</small>
                                    @endif
                                </td>
                                <td><span class="badge bg-light text-dark">{{ $u->staff_members_count ?? 0 }}</span></td>
                                <td>
                                    <form id="owner-form-{{ $u->id }}" method="POST" action="{{ route('settings.users.update', $u) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="status-control">
                                            <label class="status-switch mb-0" title="Change status">
                                                <input type="hidden" name="status" value="inactive">
                                                <input type="checkbox" name="status" value="active" class="status-toggle"
                                                    data-confirm="1" data-user="{{ $u->name }}" {{ $isActive ? 'checked' : '' }}>
                                                <span class="status-slider"></span>
                                            </label>
                                            <span class="status-badge badge {{ $isActive ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $isActive ? 'Active' : 'Inactive' }}
                                            </span>
                                        </div>
                                    </form>
                                </td>
                                <td class="text-nowrap">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#editOwner{{ $u->id }}">Edit</button>
                                    <button class="btn btn-primary btn-sm" form="owner-form-{{ $u->id }}">Save</button>
                                    <button type="button" class="btn btn-light btn-sm password-btn"
                                        data-action="{{ route('settings.users.password', $u) }}"
                                        data-user-id="{{ $u->id }}"
                                        data-user="{{ $u->name }}"><i class="fa fa-key me-1"></i>Password</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">No shop owners yet.</td></tr>
                        @endforelse
                        </tbody>
                    @else
                        <thead><tr><th>Photo</th><th>Name</th><th>Email</th><th>Status</th><th>Module Access</th><th>Action</th></tr></thead>
                        <tbody>
                        @forelse($users as $u)
                            @php $isActive = ($u->status ?? 'active') === 'active'; @endphp
                            @php $perms = is_array($u->permissions) ? $u->permissions : []; @endphp
                            <tr>
                                <td><img src="{{ $u->avatarUrl() }}" alt="" style="width:32px;height:32px;border-radius:50%;object-fit:cover;"></td>
                                <td>{{ $u->name }}</td>
                                <td>{{ $u->email }}</td>
                                <td>
                                    <form id="staff-form-{{ $u->id }}" method="POST" action="{{ route('settings.users.update', $u) }}">
                                        @csrf
                                        @method('PUT')
                                        <div class="status-control">
                                            <label class="status-switch mb-0" title="Change status">
                                                <input type="hidden" name="status" value="inactive">
                                                <input type="checkbox" name="status" value="active" class="status-toggle"
                                                    data-confirm="1" data-user="{{ $u->name }}" {{ $isActive ? 'checked' : '' }}>
                                                <span class="status-slider"></span>
                                            </label>
                                            <span class="status-badge badge {{ $isActive ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $isActive ? 'Active' : 'Inactive' }}
                                            </span>
                                        </div>
                                    </form>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap" style="gap:6px 10px;">
                                        @foreach($modules as $key => $label)
                                            @continue(in_array($key, ['settings', 'users']))
                                            <label class="mb-0 small">
                                                <input type="checkbox" name="permissions[{{ $key }}]" value="1" form="staff-form-{{ $u->id }}"
                                                    {{ ($perms[$key] ?? ($globalModules[$key] ?? true)) ? 'checked' : '' }}
                                                    {{ $key === 'dashboard' ? 'disabled' : '' }}>
                                                {{ $label }}
                                            </label>
                                            @if($key === 'dashboard')
                                                <input type="hidden" name="permissions[{{ $key }}]" value="1" form="staff-form-{{ $u->id }}">
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <button class="btn btn-primary btn-sm" form="staff-form-{{ $u->id }}">Save</button>
                                    <button type="button" class="btn btn-light btn-sm password-btn"
                                        data-action="{{ route('settings.users.password', $u) }}"
                                        data-user-id="{{ $u->id }}"
                                        data-user="{{ $u->name }}"><i class="fa fa-key me-1"></i>Password</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No staff yet. Create your first staff member above.</td></tr>
                        @endforelse
                        </tbody>
                    @endif
                </table>
            </div>
        </div>
    </div>

    @if($context === 'owner')
        @foreach($users as $u)
            @php
                $ownerCountry = strtoupper((string) $u->country_code);
                $mapped = $countryLanguages[$ownerCountry] ?? [];
                $selectedLocales = is_array($u->allowed_locales) ? $u->allowed_locales : $mapped;
            @endphp
            <div class="modal fade" id="editOwner{{ $u->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <form method="POST" action="{{ route('settings.users.update', $u) }}" class="modal-content" id="owner-edit-form-{{ $u->id }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Owner - {{ $u->name }}</h5>
                            <button type="button" class="btn btn-sm-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body row g-2">
                            <div class="col-md-6"><label class="form-label small mb-0">Owner Name</label><input name="name" class="form-control form-control-sm" value="{{ $u->name }}" required></div>
                            <div class="col-md-6"><label class="form-label small mb-0">Email</label><input name="email" type="email" class="form-control form-control-sm" value="{{ $u->email }}" required></div>
                            <div class="col-md-6"><label class="form-label small mb-0">Assign Shop</label><select name="shop_id" class="form-select form-select-sm"><option value="">Unassigned</option>@foreach(($shops ?? []) as $shop)<option value="{{ $shop->id }}" {{ $u->shop_id == $shop->id ? 'selected' : '' }}>{{ $shop->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="form-label small mb-0">Shop Name</label><input name="shop_name" class="form-control form-control-sm" value="{{ $u->shop_name }}"></div>
                            <div class="col-md-6"><label class="form-label small mb-0">Profile Photo</label><input name="avatar" type="file" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label small mb-0">Shop Logo</label><input name="shop_logo" type="file" class="form-control form-control-sm"></div>
                            <div class="col-md-6"><label class="form-label small mb-0">Shop Favicon</label><input name="shop_favicon" type="file" class="form-control form-control-sm"></div>
                            <div class="col-md-6">
                                <label class="form-label small mb-0">Country</label>
                                <select name="country_code" class="form-control form-control-sm owner-country-select" data-form="owner-edit-form-{{ $u->id }}">
                                    @foreach($countries as $code => $cfg)
                                        <option value="{{ $code }}" {{ $ownerCountry === $code ? 'selected' : '' }}>{{ \App\Support\Locales::flagEmoji($code) }} {{ $cfg['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Languages (multiple)</label>
                                <select name="allowed_locales[]" form="owner-edit-form-{{ $u->id }}" class="form-control form-control-sm owner-language-select" multiple size="5">
                                    @foreach($languageOptions as $code => $meta)
                                        @php $visible = !empty($mapped) && in_array($code, $mapped, true); @endphp
                                        <option value="{{ $code }}" {{ in_array($code, $selectedLocales, true) ? 'selected' : '' }} {{ $visible ? '' : 'hidden disabled' }}>{{ $meta['flag'] }} {{ $meta['label'] }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Sirf selected country ki mapped languages dikhegi. Map nahi hai to pehle Settings &gt; Languages me map karo.</small>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control form-control-sm">
                                    <option value="active" {{ ($u->status ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="inactive" {{ ($u->status ?? 'active') !== 'active' ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button class="btn btn-primary btn-sm">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif

    <div class="modal fade" id="statusConfirmModal" tabindex="-1" aria-labelledby="statusConfirmLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="statusConfirmLabel"><i class="fa fa-toggle-on me-2"></i>Change Status</h5>
                    <button type="button" class="btn btn-sm-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="statusModalText" class="mb-3"></p>
                    <div class="alert alert-info mb-0">
                        <div class="d-flex" style="gap: 8px;">
                            <i class="fa fa-info-circle mt-1"></i>
                            <div class="small">
                                <strong>Info:</strong> Inactive users cannot login. Activating restores access immediately.
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm" id="statusModalConfirm">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="passwordModal" tabindex="-1" aria-labelledby="passwordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="passwordForm" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="password_user" value="{{ old('password_user') }}">
                    <div class="modal-header">
                        <h5 class="modal-title" id="passwordModalLabel"><i class="fa fa-key me-2"></i>Update Password</h5>
                        <button type="button" class="btn btn-sm-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3">Set a new password for <strong id="passwordUserName"></strong>.</p>
                        <div class="form-group mb-2">
                            <label>New Password</label>
                            <input type="password" name="password" class="form-control form-control-sm" required minlength="8" autocomplete="new-password">
                        </div>
                        <div class="form-group">
                            <label>Confirm Password</label>
                            <input type="password" name="password_confirmation" class="form-control form-control-sm" required minlength="8" autocomplete="new-password">
                        </div>
                        @if($errors->has('password'))
                            <div class="alert alert-danger mt-2 mb-0 small">{{ $errors->first('password') }}</div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var modalEl = document.getElementById('statusConfirmModal');
    if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
        return;
    }
    var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
    var msgEl = document.getElementById('statusModalText');
    var confirmBtn = document.getElementById('statusModalConfirm');
    var pending = null;

    function esc(value) {
        return String(value).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    document.querySelectorAll('.status-toggle').forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            var isActive = toggle.checked;
            var wrap = toggle.closest('.status-control');
            var badge = wrap ? wrap.querySelector('.status-badge') : null;

            if (toggle.getAttribute('data-confirm') === '1') {
                toggle.checked = !isActive;
                pending = { toggle: toggle, active: isActive, form: toggle.closest('form') };
                var name = toggle.getAttribute('data-user') || 'this user';
                msgEl.innerHTML = 'Do you want to mark <strong>' + esc(name) + '</strong> as <strong>' +
                    (isActive ? 'Active' : 'Inactive') + '</strong>?';
                confirmBtn.className = 'btn btn-sm ' + (isActive ? 'btn-success' : 'btn-danger');
                confirmBtn.textContent = isActive ? 'Yes, Activate' : 'Yes, Deactivate';
                modal.show();
            } else if (badge) {
                badge.textContent = isActive ? 'Active' : 'Inactive';
                badge.className = 'status-badge badge ' + (isActive ? 'bg-success' : 'bg-secondary');
            }
        });
    });

    confirmBtn.addEventListener('click', function () {
        if (!pending) {
            return;
        }
        pending.toggle.checked = pending.active;
        var form = pending.form;
        pending = null;
        modal.hide();
        if (form) {
            form.submit();
        }
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        pending = null;
    });
})();

(function () {
    var select = document.getElementById('countrySelect');
    var preview = document.getElementById('countryFlagPreview');
    var countryLanguages = {!! $countryLanguageJson !!};
    var ownerLanguage = document.getElementById('ownerLanguageSelect');
    var ownerHint = document.getElementById('ownerLanguageHint');

    function syncLanguageSelect(langSelect, country) {
        if (!langSelect) {
            return;
        }
        var allowed = countryLanguages[country] || [];
        var hasAllowed = allowed.length > 0;
        var visibleCount = 0;
        Array.prototype.forEach.call(langSelect.options, function (opt) {
            var code = opt.value;
            var visible = hasAllowed ? allowed.indexOf(code) !== -1 : false;
            opt.hidden = !visible;
            opt.disabled = !visible;
            if (!visible) {
                opt.selected = false;
            } else {
                visibleCount++;
            }
        });
        if (visibleCount === 0) {
            Array.prototype.forEach.call(langSelect.options, function (opt) {
                opt.selected = false;
            });
        } else {
            var any = false;
            Array.prototype.forEach.call(langSelect.options, function (opt) {
                if (opt.selected && !opt.disabled) any = true;
            });
            if (!any) {
                Array.prototype.forEach.call(langSelect.options, function (opt) {
                    if (!opt.disabled && !opt.hidden) opt.selected = true;
                });
            }
        }
        if (ownerHint && langSelect.id === 'ownerLanguageSelect') {
            ownerHint.textContent = hasAllowed
                ? 'Country mapped languages only. Multiple select kar sakte ho.'
                : 'Is country ke liye koi language mapped nahi hai. Pehle Languages me country map karo.';
            ownerHint.className = 'text-' + (hasAllowed ? 'muted' : 'danger');
        }
        if (window.jQuery && jQuery.fn.select2) {
            var $el = jQuery(langSelect);
            var wasInit = $el.hasClass('select2-hidden-accessible');
            if (wasInit) { $el.select2('destroy'); }
            $el.select2({ width: '100%', placeholder: $el.data('placeholder') || 'Select languages', closeOnSelect: false });
        }
    }

    function sync() {
        if (select && preview) {
            var option = select.options[select.selectedIndex];
            var src = option ? option.getAttribute('data-flag') : '';
            if (src) {
                preview.src = src;
                preview.style.display = 'inline-block';
            } else {
                preview.removeAttribute('src');
                preview.style.display = 'none';
            }
        }
        syncLanguageSelect(ownerLanguage, select ? select.value : '');
    }

    function initSelect2() {
        if (!(window.jQuery && jQuery.fn.select2)) {
            return;
        }
        jQuery('.select2-multi').each(function () {
            var $el = jQuery(this);
            if ($el.hasClass('select2-hidden-accessible')) {
                return;
            }
            $el.select2({
                width: '100%',
                placeholder: $el.data('placeholder') || 'Select',
                closeOnSelect: false
            });
        });
    }

    initSelect2();

    if (select) {
        select.addEventListener('change', sync);
        if (window.jQuery && jQuery.fn.select2) {
            jQuery(select).on('change.select2', sync);
        }
    }
    sync();

    document.querySelectorAll('.owner-country-select').forEach(function (countrySelect) {
        var formId = countrySelect.getAttribute('data-form');
        var langSelect = document.querySelector('.owner-language-select[form="' + formId + '"]');
        function syncRow() {
            syncLanguageSelect(langSelect, countrySelect.value);
        }
        countrySelect.addEventListener('change', syncRow);
        if (window.jQuery && jQuery.fn.select2) {
            jQuery(countrySelect).on('change.select2', syncRow);
        }
        syncRow();
    });
})();

(function () {
    var modalEl = document.getElementById('passwordModal');
    var form = document.getElementById('passwordForm');
    if (!modalEl || !form || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
        return;
    }

    var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
    var nameEl = document.getElementById('passwordUserName');

    function openFor(btn) {
        form.setAttribute('action', btn.getAttribute('data-action') || '');
        form.querySelector('input[name="password_user"]').value = btn.getAttribute('data-user-id') || '';
        if (nameEl) {
            nameEl.textContent = btn.getAttribute('data-user') || 'this user';
        }
        modal.show();
    }

    document.querySelectorAll('.password-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.reset();
            openFor(btn);
        });
    });

    @if($errors->has('password') && old('password_user'))
        var failedBtn = document.querySelector('.password-btn[data-user-id="{{ old('password_user') }}"]');
        if (failedBtn) {
            openFor(failedBtn);
        }
    @endif
})();
</script>
@endpush
