@extends('layouts.app')

@section('title', 'Users & Access - KhanLedger')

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
            <form method="POST" action="{{ route('settings.users.store') }}" class="row">
                @csrf
                <div class="col-md-3 form-group"><label>Name</label><input name="name" class="form-control" required></div>
                <div class="col-md-3 form-group"><label>Email</label><input name="email" type="email" class="form-control" required></div>
                <div class="col-md-2 form-group"><label>Role</label><select name="role" class="form-control"><option value="shop_owner">Shop Owner</option><option value="staff">Staff</option><option value="super_admin">Super Admin</option></select><small class="text-muted">Staff = limited access</small></div>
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
                    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Module Access</th><th>Action</th></tr></thead>
                    <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td>{{ $u->name }}</td>
                            <td>{{ $u->email }}</td>
                            <td>
                                <form method="POST" action="{{ route('settings.users.update', $u) }}">
                                    @csrf
                                    @method('PUT')
                                    <select name="role" class="form-control form-control-sm mb-1">
                                        <option value="shop_owner" {{ $u->role==='shop_owner' ? 'selected' : '' }}>Shop Owner</option>
                                        <option value="staff" {{ $u->role==='staff' ? 'selected' : '' }}>Staff</option>
                                        <option value="super_admin" {{ $u->isSuperAdmin() ? 'selected' : '' }}>Super Admin</option>
                                    </select>
                            </td>
                            <td>
                                    <select name="status" class="form-control form-control-sm mb-1">
                                        <option value="active" {{ ($u->status ?? 'active')==='active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ ($u->status ?? '')==='inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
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
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
