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
        ];
    }

    public static function label(?string $code, string $key): string
    {
        $c = self::get($code);
        return (string) ($c[$key] ?? $key);
    }
}
