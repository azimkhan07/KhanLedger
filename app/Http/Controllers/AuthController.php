<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('web')->check() || Auth::guard('admin')->check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        $admin = Admin::where('email', $credentials['email'])->first();
        if ($admin) {
            if (Auth::guard('admin')->attempt($credentials, $remember)) {
                if (($request->user('admin')->status ?? 'active') !== 'active') {
                    Auth::guard('admin')->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    return back()->withErrors(['email' => 'Your account is inactive.'])->onlyInput('email');
                }
                $request->session()->regenerate();
                return redirect()->intended(route('dashboard'))->with('success', 'Welcome back, '.Auth::guard('admin')->user()->name.'.');
            }

            return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
        }

        if (Auth::guard('web')->attempt($credentials, $remember)) {
            if (($request->user('web')->status ?? 'active') !== 'active') {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['email' => 'Your account is inactive.'])->onlyInput('email');
            }
            $request->session()->regenerate();
            $user = Auth::guard('web')->user();
            if (($user->isShopOwner() || $user->isStaff()) && $user->assignedShop()) {
                return redirect()->route('brand.splash');
            }

            return redirect()->intended(route('dashboard'))->with('success', 'Welcome back, '.$user->name.'.');
        }

        return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
    }
}
