<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\User;
use App\Support\Avatar;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    public function index()
    {
        $actor = auth()->user();
        abort_unless($actor && $actor->isSuperAdmin(), 403);
        $shops = Shop::with('owner')->orderByDesc('id')->get();
        $owners = User::where('role', 'shop_owner')->where('is_super_admin', false)->orderBy('name')->get();
        return view('settings.shops', compact('shops', 'owners'));
    }

    public function store(Request $request)
    {
        $actor = auth()->user();
        abort_unless($actor && $actor->isSuperAdmin(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:shops,slug'],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:1000'],
            'theme_color' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:active,inactive'],
            'owner_user_id' => ['nullable', 'exists:users,id'],
            'logo' => ['nullable', 'image', 'max:4096'],
            'favicon' => ['nullable', 'image', 'max:2048'],
        ]);
        $data['slug'] = $data['slug'] ?: Str::slug($data['name']).'-'.Str::lower(Str::random(4));
        if ($request->hasFile('logo')) $data['logo'] = Avatar::store($request->file('logo'));
        if ($request->hasFile('favicon')) $data['favicon'] = Avatar::store($request->file('favicon'));
        $shop = Shop::create($data);
        if (!empty($data['owner_user_id'])) {
            User::where('id', $data['owner_user_id'])->update(['shop_id' => $shop->id]);
        }
        return redirect()->route('settings.shops.index')->with('success', 'Shop created.');
    }

    public function update(Request $request, Shop $shop)
    {
        $actor = auth()->user();
        abort_unless($actor && $actor->isSuperAdmin(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:shops,slug,'.$shop->id],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:1000'],
            'theme_color' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:active,inactive'],
            'owner_user_id' => ['nullable', 'exists:users,id'],
            'logo' => ['nullable', 'image', 'max:4096'],
            'favicon' => ['nullable', 'image', 'max:2048'],
        ]);
        $data['slug'] = $data['slug'] ?: Str::slug($data['name']).'-'.$shop->id;
        if ($request->hasFile('logo')) $data['logo'] = Avatar::store($request->file('logo'));
        if ($request->hasFile('favicon')) $data['favicon'] = Avatar::store($request->file('favicon'));
        $shop->update($data);
        // sync owner assignment
        User::where('shop_id', $shop->id)->where('id', '!=', $data['owner_user_id'] ?? 0)->update(['shop_id' => null]);
        if (!empty($data['owner_user_id'])) {
            User::where('id', $data['owner_user_id'])->update(['shop_id' => $shop->id]);
        }
        return redirect()->route('settings.shops.index')->with('success', 'Shop updated.');
    }
}
