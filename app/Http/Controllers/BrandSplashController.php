<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class BrandSplashController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        abort_unless($user instanceof User && ($user->isShopOwner() || $user->isStaff()), 403);

        return view('auth.splash', [
            'shopName' => $user->brandName(),
            'logoUrl' => $user->brandLogoUrl(),
        ]);
    }

    public function continue(Request $request)
    {
        $user = auth()->user();
        abort_unless($user instanceof User && ($user->isShopOwner() || $user->isStaff()), 403);

        return redirect()->route('dashboard');
    }
}
