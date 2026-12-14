<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class SuperAdminRegistrationController extends Controller
{
    public function show(Request $request)
    {
        if (! $this->tokenMatches($request)) {
            abort(404);
        }

        if ($this->superAdminExists()) {
            return redirect()->route('login')->with('error', 'Super admin already exists. Please login.');
        }

        return view('auth.super-admin-register', ['token' => $request->input('token')]);
    }

    public function store(Request $request)
    {
        if (! $this->tokenMatches($request)) {
            abort(404);
        }

        if ($this->superAdminExists()) {
            return redirect()->route('login')->with('error', 'Super admin already exists. Please login.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $admin = Admin::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_super_admin' => true,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        Auth::guard('admin')->login($admin);

        return redirect()->route('dashboard')->with('success', 'Super admin account created.');
    }

    private function superAdminExists(): bool
    {
        return Admin::where('is_super_admin', true)->exists();
    }

    private function tokenMatches(Request $request): bool
    {
        $expected = (string) config('app.super_admin_recovery_token', '');
        $provided = (string) $request->input('token', '');

        return $expected !== '' && $provided !== '' && hash_equals($expected, $provided);
    }
}
