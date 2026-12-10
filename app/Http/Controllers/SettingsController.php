<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Support\CountryConfig;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function edit()
    {
        $preferences = auth()->user()->preferences ?? [];
        $countries = CountryConfig::active();
        $allCountries = CountryConfig::all();
        $activeCodes = CountryConfig::activeCodes() ?? array_keys($allCountries);

        return view('settings.edit', compact('preferences', 'countries', 'allCountries', 'activeCodes'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(['en', 'fr', 'es', 'de'])],
            'org_id' => ['nullable', 'string', 'max:50'],
            'country_code' => ['nullable', 'string', 'max:10'],
            'currency' => ['nullable', 'string', 'max:10'],
            'payment_term' => ['nullable', 'string', 'max:50'],
            'app_name' => ['nullable', 'string', 'max:100'],
            'app_logo' => ['nullable', 'image', 'max:1024'],
        ]);

        $user = $request->user();
        $prefs = $data;
        unset($prefs['app_name'], $prefs['app_logo']);
        $user->preferences = array_merge($user->preferences ?? [], $prefs);
        $user->save();

        if ($request->user()->isSuperAdmin()) {
            if ($request->filled('app_name')) {
                AppSetting::setValue('app_name', $data['app_name']);
            }
            if ($request->hasFile('app_logo')) {
                $file = $request->file('app_logo');
                $name = 'logo-'.time().'.'.$file->getClientOriginalExtension();
                $file->move(public_path('assets/img'), $name);
                AppSetting::setValue('app_logo', 'assets/img/'.$name);
            }
        }

        $request->session()->put('locale', $data['locale']);

        return back()->with('success', 'Settings updated successfully.');
    }

    public function updateCountries(Request $request)
    {
        $data = $request->validate([
            'active_countries' => ['nullable', 'array'],
            'active_countries.*' => ['string', 'max:10'],
        ]);
        $active = array_values(array_unique(array_map('strtoupper', $data['active_countries'] ?? [])));
        if (!in_array('OTHER', $active, true)) $active[] = 'OTHER';
        AppSetting::setValue('active_countries', $active);

        return back()->with('success', 'Country availability updated.');
    }

    public function storeCountry(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', 'alpha_num'],
            'name' => ['required', 'string', 'max:100'],
            'currency' => ['nullable', 'string', 'max:10'],
            'tax_mode' => ['required', Rule::in(['vat', 'gst'])],
            'tax_rate_label' => ['nullable', 'string', 'max:50'],
            'tax_id_label' => ['nullable', 'string', 'max:80'],
            'tax_no_label' => ['nullable', 'string', 'max:80'],
            'business_id_label' => ['nullable', 'string', 'max:80'],
            'bank_code_label' => ['nullable', 'string', 'max:80'],
            'bank_account_label' => ['nullable', 'string', 'max:80'],
            'flag_file' => ['nullable', 'image', 'max:512'],
        ]);

        $code = strtoupper($data['code']);
        $flag = strtolower($code).'.png';

        if ($request->hasFile('flag_file')) {
            $request->file('flag_file')->move(public_path('assets/img/flags'), $flag);
        } elseif ($request->filled('flag_data_url')) {
            // optional future
        }

        $custom = CountryConfig::custom();
        $custom[$code] = [
            'name' => $data['name'],
            'currency' => $data['currency'] ?: 'USD',
            'tax_id_label' => $data['tax_id_label'] ?: 'Tax ID',
            'tax_no_label' => $data['tax_no_label'] ?: 'Tax Registration No.',
            'business_id_label' => $data['business_id_label'] ?: 'Business Reg. No.',
            'tax_rate_label' => $data['tax_rate_label'] ?: ($data['tax_mode'] === 'gst' ? 'GST Rate %' : 'VAT/Tax %'),
            'tax_mode' => $data['tax_mode'],
            'tax_components' => $data['tax_mode'] === 'gst'
                ? [['key'=>'cgst','label'=>'CGST %'],['key'=>'sgst','label'=>'SGST %']]
                : [['key'=>'vat','label'=>$data['tax_rate_label'] ?: 'Tax %']],
            'bank_code_label' => $data['bank_code_label'] ?: 'SWIFT / Bank Code',
            'bank_account_label' => $data['bank_account_label'] ?: 'IBAN / Account No.',
            'flag' => $flag,
            'active' => true,
        ];
        AppSetting::setValue('custom_countries', $custom);

        // auto-activate
        $active = CountryConfig::activeCodes() ?? array_keys(CountryConfig::all());
        if (!in_array($code, $active, true)) { $active[] = $code; AppSetting::setValue('active_countries', array_values(array_unique($active))); }

        return back()->with('success', 'Country saved.');
    }

    public function deleteCountry(string $code)
    {
        $code = strtoupper($code);
        $custom = CountryConfig::custom();
        unset($custom[$code]);
        AppSetting::setValue('custom_countries', $custom);
        $active = array_values(array_filter(CountryConfig::activeCodes() ?? [], fn($c) => strtoupper($c) !== $code));
        if ($active) AppSetting::setValue('active_countries', $active);
        return back()->with('success', 'Custom country removed.');
    }
}
