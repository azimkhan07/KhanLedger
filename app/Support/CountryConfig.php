<?php

namespace App\Support;

class CountryConfig
{
    public static function all(): array
    {
        return config('countries', []);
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
}
