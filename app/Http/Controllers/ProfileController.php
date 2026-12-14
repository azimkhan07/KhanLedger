<?php

namespace App\Http\Controllers;

use App\Support\Avatar;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $emailRule = $user instanceof \App\Models\Admin
            ? Rule::unique('admins')->ignore($user->id)
            : Rule::unique('users')->ignore($user->id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $emailRule],
            'current_password' => ['nullable', 'required_with:password', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'locale' => ['nullable', Rule::in(Locales::allowedFor($user))],
        ]);

        if (! empty($data['password'])) {
            if (! Hash::check($data['current_password'] ?? '', $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'The current password is incorrect.',
                ]);
            }

            $user->password = $data['password'];
        }

        $user->name = $data['name'];
        $user->email = $data['email'];

        if ($request->hasFile('avatar')) {
            $user->avatar = Avatar::store($request->file('avatar'));
        }

        if (! empty($data['locale'])) {
            $user->preferences = array_merge($user->preferences ?? [], ['locale' => $data['locale']]);
            $request->session()->put('locale', $data['locale']);
        }

        $user->save();

        return back()->with('success', 'Profile updated successfully.');
    }
}
