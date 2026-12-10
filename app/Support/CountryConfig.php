<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Schema;

class CountryConfig
{
    public static function all(): array
    {
        $base = config('countries', []);
        $custom = self::custom();
        $merged = array_merge($base, $custom);
        // ensure flag/code metadata
        foreach ($merged as $code => &$cfg) {
            $cfg['code'] = $code;
            $cfg['flag'] = $cfg['flag'] ?? strtolower($code).'.png';
            $cfg['active'] = (bool) ($cfg['active'] ?? true);
        }
        return $merged;
    }

    public static function custom(): array
    {
        try {
            if (!Schema::hasTable('app_settings')) return [];
        } catch (\Throwable $e) { return []; }
        $saved = AppSetting::getValue('custom_countries', []);
        return is_array($saved) ? $saved : [];
    }

    public static function active(): array
    {
        $all = self::all();
        $allowed = self::activeCodes();
        if ($allowed === null) {
            return array_filter($all, fn ($c) => ($c['active'] ?? true) !== false);
        }
        $out = [];
        foreach ($allowed as $code) {
            $code = strtoupper(trim((string)$code));
            if (isset($all[$code])) $out[$code] = $all[$code];
        }
        // always keep OTHER as fallback
        if (!isset($out['OTHER']) && isset($all['OTHER'])) $out['OTHER'] = $all['OTHER'];
        return $out ?: $all;
    }

    public static function activeCodes(): ?array
    {
        try {
            if (!Schema::hasTable('app_settings')) return null;
        } catch (\Throwable $e) { return null; }
        $saved = AppSetting::getValue('active_countries', null);
        if ($saved === null) return null; // null = all active by default
        return is_array($saved) ? array_values(array_map('strtoupper', $saved)) : null;
    }

    public static function optionsFor(?\App\Models\User $user = null): array
    {
        // staff sees active countries; admin-manageable. For now same as active().
        return self::active();
    }

    public static function get(?string $code): array
    {
        $all = self::all();
        $code = strtoupper(trim((string) $code));
        return $all[$code] ?? $all['OTHER'] ?? [
            'name' => 'Global',
            'tax_id_label' => 'VAT / Tax ID',
            'tax_no_label' => 'Tax Registration No.',
            'business_id_label' => 'Business Registration No.',
            'tax_rate_label' => 'Tax Rate %',
            'currency' => 'USD',
            'tax_mode' => 'vat',
            'tax_components' => [['key'=>'vat','label'=>'Tax %']],
            'bank_code_label' => 'SWIFT / Bank Code',
            'bank_account_label' => 'IBAN / Account No.',
            'flag' => 'us.png',
        ];
    }

    public static function label(?string $code, string $key): string
    {
        $c = self::get($code);
        return (string) ($c[$key] ?? $key);
    }

    public static function taxComponents(?string $code): array
    {
        $c = self::get($code);
        return is_array($c['tax_components'] ?? null) ? $c['tax_components'] : [['key'=>'vat','label'=>$c['tax_rate_label'] ?? 'Tax %']];
    }

    public static function bankCodeLabel(?string $code): string
    {
        return self::label($code, 'bank_code_label');
    }

    public static function flag(?string $code): string
    {
        $c = self::get($code);
        $flag = $c['flag'] ?? (strtolower(trim((string)$code)).'.png');
        return $flag;
    }
}
