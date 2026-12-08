<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function __invoke(Request $request, string $locale)
    {
        abort_unless(in_array($locale, SetLocale::LOCALES, true), 404);

        $request->session()->put('locale', $locale);

        if ($user = $request->user()) {
            $user->preferences = array_merge($user->preferences ?? [], ['locale' => $locale]);
            $user->save();
        }

        return redirect()->back()->with('success', __('ui.language_switched'));
    }
}
