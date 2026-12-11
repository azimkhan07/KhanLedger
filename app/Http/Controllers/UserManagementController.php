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
            'role' => ['required', Rule::in(['super_admin', 'shop_owner', 'staff'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $permissions = null;
        if ($data['role'] === 'staff') {
            $permissions = [];
            foreach (array_keys(Access::MODULES) as $module) {
                $permissions[$module] = in_array($module, ['dashboard'], true);
            }
        }

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'is_super_admin' => $data['role'] === 'super_admin',
            'status' => $data['status'],
            'permissions' => $permissions,
        ]);

        return back()->with('success', 'User created.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['super_admin', 'shop_owner', 'staff'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'permissions' => ['nullable', 'array'],
        ]);

        if ($user->isSuperAdmin() && $data['role'] !== 'super_admin') {
            $otherSuper = User::where('id', '!=', $user->id)
                ->where(function ($q) { $q->where('is_super_admin', true)->orWhere('role', 'super_admin'); })
                ->exists();
            if (!$otherSuper) {
                return back()->with('error', 'At least one super admin is required.');
            }
        }

        $permissions = [];
        foreach (array_keys(Access::MODULES) as $module) {
            $permissions[$module] = (bool) data_get($data, "permissions.$module", false);
        }

        $user->update([
            'role' => $data['role'],
            'is_super_admin' => $data['role'] === 'super_admin',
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
