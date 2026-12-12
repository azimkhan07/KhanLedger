@extends('layouts.app')

@section('title', 'Users & Access - KhanLedger')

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
    .status-switch input:focus-visible + .status-slider { box-shadow: 0 0 0 3px rgba(0,126,167,.3); }
    .status-badge { min-width: 62px; text-align: center; font-size: .72rem; }
</style>
@endpush

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">Users & Access</h3>
                <p class="text-muted mb-0">Super admin can hide/show modules and control user access. Staff add karne ke liye role = <strong>Staff</strong> select karo, phir niche module permissions tick karke Save karo.</p>
            </div>
        </div>
    </div>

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

    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">Create User</h5></div>
        <div class="card-body">
            <form method="POST" action="{{ route('settings.users.store') }}" class="row" enctype="multipart/form-data">
                @csrf
                <div class="col-md-3 form-group"><label>Name</label><input name="name" class="form-control" required></div>
                <div class="col-md-3 form-group"><label>Email</label><input name="email" type="email" class="form-control" required></div>
                <div class="col-md-3 form-group"><label>Profile Photo</label><input name="avatar" type="file" class="form-control" accept="image/*"><small class="text-muted">Saved to assets/img/profiles</small></div>
                <div class="col-md-2 form-group"><label>Role</label><select name="role" class="form-control"><option value="shop_owner">Shop Owner</option><option value="staff">Staff</option></select><small class="text-muted">Staff = limited access</small></div>
                <div class="col-md-2 form-group"><label>Status</label><select name="status" class="form-control"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                <div class="col-md-2 form-group"><label>Password</label><input name="password" type="password" class="form-control" required></div>
                <div class="col-md-2 form-group"><label>Confirm</label><input name="password_confirmation" type="password" class="form-control" required></div>
                <div class="col-12"><button class="btn btn-primary btn-sm">Create User</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">Existing Users</h5></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Photo</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Module Access</th><th>Action</th></tr></thead>
                    <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td><img src="{{ $u->avatarUrl() }}" alt="" style="width:32px;height:32px;border-radius:50%;object-fit:cover;"></td>
                            <td>{{ $u->name }}</td>
                            <td>{{ $u->email }}</td>
                            @if($u->isSuperAdmin())
                                <td><span class="badge bg-dark">Super Admin</span></td>
                                <td><span class="badge bg-success">Active</span></td>
                                <td><span class="text-muted small"><i class="fa fa-shield"></i> Full system access</span></td>
                                <td><span class="text-muted small"><i class="fa fa-lock"></i> Protected</span></td>
                            @else
                                <td>
                                    <form method="POST" action="{{ route('settings.users.update', $u) }}">
                                        @csrf
                                        @method('PUT')
                                        <select name="role" class="form-control form-control-sm mb-1">
                                            <option value="shop_owner" {{ $u->role==='shop_owner' ? 'selected' : '' }}>Shop Owner</option>
                                            <option value="staff" {{ $u->role==='staff' ? 'selected' : '' }}>Staff</option>
                                        </select>
                                </td>
                                <td>
                                    <div class="status-control">
                                        @php $isActive = ($u->status ?? 'active') === 'active'; @endphp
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
                                </td>
                                <td style="min-width:320px">
                                    @php $perms = is_array($u->permissions) ? $u->permissions : []; @endphp
                                    <div class="d-flex flex-wrap" style="gap:6px 10px;">
                                        @foreach($modules as $key => $label)
                                            <label class="mb-0 small">
                                                <input type="checkbox" name="permissions[{{ $key }}]" value="1" {{ ($perms[$key] ?? ($globalModules[$key] ?? true)) ? 'checked' : '' }}>
                                                {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                </td>
                                <td><button class="btn btn-primary btn-sm">Save</button></form></td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="statusConfirmModal" tabindex="-1" aria-labelledby="statusConfirmLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="statusConfirmLabel"><i class="fa fa-toggle-on me-2"></i>Change Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="statusModalText" class="mb-3"></p>
                    <div class="alert alert-info mb-0">
                        <div class="d-flex" style="gap: 8px;">
                            <i class="fa fa-info-circle mt-1"></i>
                            <div class="small">
                                <strong>Info:</strong> Inactive users login nahi kar payenge. Active karne par access turant wapas aa jayega.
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
@endsection

@push('scripts')
<script>
(function () {
    var modalEl = document.getElementById('statusConfirmModal');
    if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
        return;
    }
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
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
                msgEl.innerHTML = 'Kya aap <strong>' + esc(name) + '</strong> ko <strong>' +
                    (isActive ? 'Active' : 'Inactive') + '</strong> mark karna chahte hain?';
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
</script>
@endpush
