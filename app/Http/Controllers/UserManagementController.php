<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Shop;
use App\Models\User;
use App\Support\Access;
use App\Support\Avatar;
use App\Support\CountryConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    public function index()
    {
        $actor = auth()->user();
        $this->authorizeManager($actor);

        $countries = CountryConfig::active();
        $languageOptions = [];
        foreach (\App\Support\Locales::activeLanguages() as $code => $meta) {
            $languageOptions[$code] = [
                'label' => $meta['label'],
                'flag' => \App\Support\Locales::localeFlag($code),
            ];
        }
        $countryLanguages = [];
        foreach (array_keys($countries) as $countryCode) {
            $countryLanguages[$countryCode] = \App\Support\Locales::codesForCountry($countryCode);
        }
        $context = $actor->isSuperAdmin() ? 'owner' : 'staff';

        if ($context === 'owner') {
            $users = User::query()
                ->where('is_super_admin', false)
                ->where('role', 'shop_owner')
                ->withCount('staffMembers')
                ->orderBy('id')
                ->get();
        } else {
            $users = User::query()
                ->where('owner_id', $actor->id)
                ->orderBy('id')
                ->get();
        }

        $modules = Access::MODULES;
        $globalModules = Access::globalModules();
        $shops = Shop::orderBy('name')->get();

        return view('settings.users', compact('users', 'modules', 'globalModules', 'context', 'countries', 'languageOptions', 'countryLanguages', 'shops'));
    }

    public function store(Request $request)
    {
        $actor = auth()->user();
        $this->authorizeManager($actor);

        if ($actor->isSuperAdmin()) {
            return $this->storeOwner($request);
        }

        return $this->storeStaff($request, $actor);
    }

    private function storeOwner(Request $request)
    {
        $countries = CountryConfig::active();

        $data = $request->validate([
            'shop_name' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email', 'unique:admins,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in(['shop_owner'])],
            'country_code' => ['required', Rule::in(array_keys($countries))],
            'allowed_locales' => ['nullable', 'array'],
            'allowed_locales.*' => ['string', 'max:10'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'shop_id' => ['nullable', 'exists:shops,id'],
            'shop_logo' => ['nullable', 'image', 'max:4096'],
            'shop_favicon' => ['nullable', 'image', 'max:2048'],
        ]);

        $countryCode = strtoupper($data['country_code']);
        $country = CountryConfig::get($countryCode);
        $currency = $country['currency'] ?? 'USD';
        $allowedLocales = $this->allowedLocales($data['allowed_locales'] ?? [], $countryCode);

        $avatar = $request->hasFile('avatar') ? Avatar::store($request->file('avatar')) : null;
        $shopLogo = $request->hasFile('shop_logo') ? Avatar::store($request->file('shop_logo')) : null;
        $shopFavicon = $request->hasFile('shop_favicon') ? Avatar::store($request->file('shop_favicon')) : null;

        $user = User::create([
            'name' => $data['name'],
            'shop_name' => ($data['shop_name'] ?? null) ?: ($data['name'] ?? 'Shop'),
            'shop_id' => $data['shop_id'] ?? null,
            'email' => $data['email'],
            'avatar' => $avatar,
            'shop_logo' => $shopLogo,
            'shop_favicon' => $shopFavicon,
            'password' => Hash::make($data['password']),
            'role' => 'shop_owner',
            'country_code' => $countryCode,
            'owner_id' => null,
            'is_super_admin' => false,
            'allowed_locales' => $allowedLocales,
            'status' => $data['status'],
            'permissions' => null,
            'preferences' => [
                'country_code' => $countryCode,
                'currency' => $currency,
                'locale' => 'en',
            ],
        ]);

        if (!empty($data['shop_id'])) {
            Shop::where('id', $data['shop_id'])->update(['owner_user_id' => $user->id]);
        }

        return back()->with('success', 'Shop/owner created.');
    }

    private function storeStaff(Request $request, User $owner)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in(['staff'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'permissions' => ['nullable', 'array'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        $permissions = [];
        foreach (array_keys(Access::MODULES) as $module) {
            $permissions[$module] = (bool) data_get($data, "permissions.$module", $module === 'dashboard');
        }
        $permissions['dashboard'] = true;
        $permissions['settings'] = false;
        $permissions['users'] = false;

        $ownerPrefs = is_array($owner->preferences) ? $owner->preferences : [];
        $countryCode = $owner->effectiveCountryCode();
        $allowedLocales = $this->allowedLocales($owner->allowed_locales ?? [], $countryCode);

        $avatar = $request->hasFile('avatar')
            ? Avatar::store($request->file('avatar'))
            : null;

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'avatar' => $avatar,
            'password' => Hash::make($data['password']),
            'role' => 'staff',
            'country_code' => $countryCode,
            'owner_id' => $owner->id,
            'is_super_admin' => false,
            'allowed_locales' => $allowedLocales,
            'status' => $data['status'],
            'permissions' => $permissions,
            'preferences' => [
                'country_code' => $countryCode,
                'currency' => $ownerPrefs['currency'] ?? null,
                'locale' => 'en',
            ],
        ]);

        return back()->with('success', 'Staff member created.');
    }

    public function update(Request $request, User $user)
    {
        $actor = auth()->user();
        $this->authorizeManager($actor);

        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Super admin account is protected and cannot be changed here.');
        }

        if ($actor->isSuperAdmin()) {
            if ($user->role !== 'shop_owner') {
                return back()->with('error', 'Super admin can only manage shop owners. Staff are managed by their shop owner.');
            }

            return $this->updateOwner($request, $user);
        }

        if ($user->owner_id !== $actor->id) {
            abort(403, 'You can only manage your own staff.');
        }

        return $this->updateStaff($request, $user);
    }

    public function updatePassword(Request $request, User $user)
    {
        $actor = auth()->user();
        $this->authorizeManager($actor);

        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Super admin password cannot be changed here.');
        }

        if ($actor->isSuperAdmin()) {
            abort_unless($user->role === 'shop_owner', 403, 'Super admin can only reset shop owner passwords.');
        } else {
            abort_unless($user->owner_id === $actor->id, 403, 'You can only reset your own staff passwords.');
        }

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill(['password' => Hash::make($data['password'])])->save();

        return back()->with('success', 'Password updated for '.$user->name.'.');
    }

    private function updateOwner(Request $request, User $user)
    {
        $countries = CountryConfig::active();

        $data = $request->validate([
            'shop_name' => ['sometimes', 'required', 'string', 'max:255'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id), Rule::unique('admins', 'email')],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'country_code' => ['required', Rule::in(array_keys($countries))],
            'allowed_locales' => ['nullable', 'array'],
            'allowed_locales.*' => ['string', 'max:10'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'shop_id' => ['nullable', 'exists:shops,id'],
            'shop_logo' => ['nullable', 'image', 'max:4096'],
            'shop_favicon' => ['nullable', 'image', 'max:2048'],
        ]);

        $newCountry = strtoupper($data['country_code']);
        $countryChanged = $newCountry !== strtoupper((string) $user->country_code);
        $country = CountryConfig::get($newCountry);

        $prefs = is_array($user->preferences) ? $user->preferences : [];
        $prefs['country_code'] = $newCountry;
        $prefs['currency'] = $country['currency'] ?? ($prefs['currency'] ?? 'USD');

        $requestedLocales = $request->has('allowed_locales')
            ? ($data['allowed_locales'] ?? [])
            : ($user->allowed_locales ?? []);
        $allowedLocales = $this->allowedLocales($requestedLocales, $newCountry);

        $payload = [
            'status' => $data['status'],
            'country_code' => $newCountry,
            'preferences' => $prefs,
            'allowed_locales' => $allowedLocales,
        ];
        foreach (['shop_name','name','email'] as $f) {
            if (array_key_exists($f, $data)) $payload[$f] = $data[$f];
        }
        if ($request->hasFile('avatar')) $payload['avatar'] = Avatar::store($request->file('avatar'));
        if ($request->hasFile('shop_logo')) $payload['shop_logo'] = Avatar::store($request->file('shop_logo'));
        if ($request->hasFile('shop_favicon')) $payload['shop_favicon'] = Avatar::store($request->file('shop_favicon'));
        if ($request->has('shop_id')) $payload['shop_id'] = $data['shop_id'] ?? null;

        $user->update($payload);

        Shop::where('owner_user_id', $user->id)->where('id', '!=', $user->shop_id)->update(['owner_user_id' => null]);
        if ($user->shop_id) {
            Shop::where('id', $user->shop_id)->update(['owner_user_id' => $user->id]);
        }

        if ($countryChanged) {
            $this->propagateCountryToStaff($user, $newCountry, $allowedLocales);
        }

        return back()->with('success', 'Shop owner updated.');
    }

    private function updateStaff(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id), Rule::unique('admins', 'email')],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'permissions' => ['nullable', 'array'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        $permissions = [];
        foreach (array_keys(Access::MODULES) as $module) {
            $permissions[$module] = (bool) data_get($data, "permissions.$module", false);
        }
        $permissions['dashboard'] = true;
        $permissions['settings'] = false;
        $permissions['users'] = false;

        $payload = [
            'status' => $data['status'],
            'permissions' => $permissions,
        ];
        if (array_key_exists('name', $data)) $payload['name'] = $data['name'];
        if (array_key_exists('email', $data)) $payload['email'] = $data['email'];
        if ($request->hasFile('avatar')) $payload['avatar'] = Avatar::store($request->file('avatar'));

        $user->update($payload);

        return back()->with('success', 'Staff updated.');
    }

    private function propagateCountryToStaff(User $owner, string $countryCode, array $allowedLocales = []): void
    {
        $ownerPrefs = is_array($owner->preferences) ? $owner->preferences : [];

        $owner->staffMembers()->each(function (User $staff) use ($countryCode, $ownerPrefs, $allowedLocales) {
            $prefs = is_array($staff->preferences) ? $staff->preferences : [];
            $prefs['country_code'] = $countryCode;
            if (! empty($ownerPrefs['currency'])) {
                $prefs['currency'] = $ownerPrefs['currency'];
            }

            $staff->forceFill([
                'country_code' => $countryCode,
                'preferences' => $prefs,
                'allowed_locales' => $allowedLocales,
            ])->save();
        });
    }

    /**
     * @param  array<int, string>  $requested
     * @return array<int, string>
     */
    private function allowedLocales(array $requested, string $countryCode): array
    {
        $allowed = \App\Support\Locales::codesForCountry($countryCode);
        $selected = array_values(array_unique(array_filter(array_map('strtolower', $requested))));

        if ($selected === []) {
            return $allowed;
        }

        $selected = array_values(array_intersect($selected, $allowed));

        return $selected === [] ? $allowed : $selected;
    }

    public function updateModuleVisibility(Request $request)
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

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

    private function authorizeManager(User|\App\Models\Admin|null $user): void
    {
        abort_unless($user && (($user instanceof \App\Models\Admin) || $user->isSuperAdmin() || $user->isShopOwner()), 403);
    }
}
