<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\User;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    public function index()
    {
        $users = User::orderBy('id')->get();
        $modules = Access::MODULES;
        $globalModules = Access::globalModules();

        return view('settings.users', compact('users', 'modules', 'globalModules'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in(['shop_owner', 'staff'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        $permissions = null;
        if ($data['role'] === 'staff') {
            $permissions = [];
            foreach (array_keys(Access::MODULES) as $module) {
                $permissions[$module] = in_array($module, ['dashboard'], true);
            }
        }

        $avatar = $request->hasFile('avatar')
            ? \App\Support\Avatar::store($request->file('avatar'))
            : null;

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'avatar' => $avatar,
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'is_super_admin' => false,
            'status' => $data['status'],
            'permissions' => $permissions,
        ]);

        return back()->with('success', 'User created.');
    }

    public function update(Request $request, User $user)
    {
        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Super admin account is protected and cannot be changed here.');
        }

        $data = $request->validate([
            'role' => ['required', Rule::in(['shop_owner', 'staff'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'permissions' => ['nullable', 'array'],
        ]);

        $permissions = [];
        foreach (array_keys(Access::MODULES) as $module) {
            $permissions[$module] = (bool) data_get($data, "permissions.$module", false);
        }

        $user->update([
            'role' => $data['role'],
            'is_super_admin' => false,
            'status' => $data['status'],
            'permissions' => $permissions,
        ]);

        return back()->with('success', 'User access updated.');
    }

    public function updateModuleVisibility(Request $request)
    {
        $data = $request->validate([
            'modules' => ['nullable', 'array'],
        ]);

        $modules = [];
        foreach (array_keys(Access::MODULES) as $module) {
            $modules[$module] = (bool) data_get($data, "modules.$module", false);
        }
        $modules['dashboard'] = true;
        $modules['settings'] = true;
        $modules['users'] = true;

        AppSetting::setValue('module_visibility', $modules);

        return back()->with('success', 'Global module visibility updated.');
    }
}
