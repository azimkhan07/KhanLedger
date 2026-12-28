<?php

namespace App\Support;

use App\Models\Country;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CountryConfig
{
    /**
     * All countries stored in the database, keyed by code.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        $rows = self::rows();

        if ($rows->isEmpty()) {
            return self::configFallback();
        }

        $out = [];

        foreach ($rows as $row) {
            $out[$row->code] = [
                'code' => $row->code,
                'name' => $row->name,
                'currency' => $row->currency,
                'financial_year_start' => $row->financial_year_start ?: '01-01',
                'tax_mode' => $row->tax_mode,
                'tax_rate_label' => $row->tax_rate_label,
                'tax_id_label' => $row->tax_id_label,
                'tax_no_label' => $row->tax_no_label,
                'business_id_label' => $row->business_id_label,
                'bank_code_label' => $row->bank_code_label,
                'bank_account_label' => $row->bank_account_label,
                'flag' => $row->flag ?: strtolower($row->code).'.png',
                'tax_components' => is_array($row->tax_components) ? $row->tax_components : [],
                'active' => (bool) $row->active,
            ];
        }

        return $out;
    }

    /**
     * Only countries marked active. OTHER is always kept as a fallback.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function active(): array
    {
        $all = self::all();
        $out = array_filter($all, fn ($country) => ($country['active'] ?? true) !== false);

        if (! isset($out['OTHER']) && isset($all['OTHER'])) {
            $out['OTHER'] = $all['OTHER'];
        }

        return $out ?: $all;
    }

    /**
     * @return list<string>
     */
    public static function activeCodes(): array
    {
        return array_keys(self::active());
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function optionsFor(?User $user = null): array
    {
        return self::active();
    }

    /**
     * @return array<string, mixed>
     */
    public static function get(?string $code): array
    {
        $all = self::all();
        $code = strtoupper(trim((string) $code));

        return $all[$code] ?? $all['OTHER'] ?? self::defaultCountry();
    }

    public static function label(?string $code, string $key): string
    {
        $country = self::get($code);

        return (string) ($country[$key] ?? $key);
    }

    public static function taxComponents(?string $code): array
    {
        $country = self::get($code);

        return is_array($country['tax_components'] ?? null)
            ? $country['tax_components']
            : [['key' => 'vat', 'label' => $country['tax_rate_label'] ?? 'Tax %']];
    }

    public static function bankCodeLabel(?string $code): string
    {
        return self::label($code, 'bank_code_label');
    }

    public static function flag(?string $code): string
    {
        $country = self::get($code);

        return $country['flag'] ?? (strtolower(trim((string) $code)).'.png');
    }

    public static function financialYearStart(?string $code): string
    {
        $value = (string) (self::get($code)['financial_year_start'] ?? '01-01');

        return preg_match('/^\d{2}-\d{2}$/', $value) ? $value : '01-01';
    }

    public static function financialYearBounds(?string $code, ?Carbon $on = null): array
    {
        $on = $on ?: now();
        [$day, $month] = array_map('intval', explode('-', self::financialYearStart($code)));
        $year = (int) $on->year;
        $start = Carbon::create($year, $month, $day)->startOfDay();

        if ($on->copy()->startOfDay()->lt($start)) {
            $year -= 1;
            $start = Carbon::create($year, $month, $day)->startOfDay();
        }

        $end = Carbon::create($year + 1, $month, $day)->startOfDay()->subDay();
        $country = self::get($code);

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'label' => $start->format('d M Y').' – '.$end->format('d M Y'),
            'short_label' => 'FY '.$year.'-'.substr((string) ($year + 1), -2).' · '.$country['name'],
        ];
    }

    public static function reportRange(?string $code, ?string $from, ?string $to): array
    {
        $fy = self::financialYearBounds($code);
        $inRange = filled($from) || filled($to);

        return [
            'from' => $from ?: ($inRange ? null : $fy['from']),
            'to' => $to ?: ($inRange ? null : $fy['to']),
            'fy' => $fy,
        ];
    }

    /**
     * @return Collection<int, Country>
     */
    private static function rows(): Collection
    {
        try {
            if (! Schema::hasTable('countries')) {
                return collect();
            }

            return Country::query()
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Static seed data, only used before the countries table exists.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function configFallback(): array
    {
        $base = config('countries', []);

        foreach ($base as $code => &$country) {
            $country['code'] = $code;
            $country['flag'] = $country['flag'] ?? strtolower($code).'.png';
            $country['active'] = (bool) ($country['active'] ?? true);
        }

        unset($country);

        return $base;
    }

    /**
     * @return array<string, mixed>
     */
    private static function defaultCountry(): array
    {
        return [
            'code' => 'OTHER',
            'name' => 'Global',
            'tax_id_label' => 'VAT / Tax ID',
            'tax_no_label' => 'Tax Registration No.',
            'business_id_label' => 'Business Registration No.',
            'tax_rate_label' => 'Tax Rate %',
            'currency' => 'USD',
            'financial_year_start' => '01-01',
            'tax_mode' => 'vat',
            'tax_components' => [['key' => 'vat', 'label' => 'Tax %']],
            'bank_code_label' => 'SWIFT / Bank Code',
            'bank_account_label' => 'IBAN / Account No.',
            'flag' => 'us.png',
            'active' => true,
        ];
    }
}
