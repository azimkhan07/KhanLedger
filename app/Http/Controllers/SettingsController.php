<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function edit()
    {
        $preferences = auth()->user()->preferences ?? [];

        return view('settings.edit', compact('preferences'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(['en', 'fr', 'es', 'de'])],
            'org_id' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', 'string', 'max:10'],
            'payment_term' => ['nullable', 'string', 'max:50'],
        ]);

        $user = $request->user();
        $user->preferences = array_merge($user->preferences ?? [], $data);
        $user->save();

        $request->session()->put('locale', $data['locale']);

        return back()->with('success', 'Settings updated successfully.');
    }
}
