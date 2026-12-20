<?php

namespace App\Support;

use App\Models\Language;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\QueryException;

class Locales
{
    public const SUPPORTED = ['en', 'fr', 'es', 'de', 'ar'];

    public const RTL = ['ar'];

    /**
     * Countries whose owners/staff are restricted to Arabic + English only.
     */
    public const ARABIC_COUNTRIES = [
        'SA', 'AE', 'EG', 'QA', 'KW', 'BH', 'OM', 'JO', 'LB', 'IQ',
        'SY', 'YE', 'LY', 'TN', 'DZ', 'MA', 'SD', 'PS', 'MR', 'KM',
        'DJ', 'SO',
    ];

    /**
     * @return array<string, array{code: string, name: string, label: string, direction: string}>
     */
    public static function activeLanguages(): array
    {
        $rows = [];

        try {
            $rows = Language::query()
                ->where('active', true)
                ->orderBy('sort_order')
                ->get(['code', 'name', 'native_name', 'direction'])
                ->keyBy('code')
                ->all();
        } catch (QueryException) {
            // Fall back to built-in defaults before migrations run.
        }

        $out = [];
        foreach (self::SUPPORTED as $code) {
            $row = $rows[$code] ?? null;
            $name = $row['name'] ?? self::names()[$code] ?? strtoupper($code);
            $out[$code] = [
                'code' => $code,
                'name' => $name,
                'label' => $row['native_name'] ?: $name,
                'direction' => $row['direction'] ?? (in_array($code, self::RTL, true) ? 'rtl' : 'ltr'),
            ];
        }

        foreach ($rows as $code => $row) {
            if (isset($out[$code])) {
                continue;
            }

            $name = $row['name'] ?? strtoupper($code);
            $out[$code] = [
                'code' => $code,
                'name' => $name,
                'label' => $row['native_name'] ?: $name,
                'direction' => $row['direction'] ?? 'ltr',
            ];
        }

        return $out;
    }

    public static function supported(): array
    {
        return array_keys(self::activeLanguages());
    }

    public static function activeCodes(): array
    {
        return self::supported();
    }

    public static function names(): array
    {
        return [
            'en' => 'English',
            'ar' => 'Ø§Ù„Ø¹Ø±Ø¨ÙŠØ©',
            'fr' => 'FranÃ§ais',
            'es' => 'EspaÃ±ol',
            'de' => 'Deutsch',
        ];
    }

    public static function label(string $code): string
    {
        return self::activeLanguages()[$code]['label'] ?? self::names()[$code] ?? strtoupper($code);
    }

    public static function isArabicCountry(?string $code): bool
    {
        return in_array(strtoupper(trim((string) $code)), self::ARABIC_COUNTRIES, true);
    }

    public static function isRtl(?string $locale = null): bool
    {
        $locale = $locale ?: app()->getLocale();

        return (self::activeLanguages()[$locale]['direction'] ?? 'ltr') === 'rtl';
    }

    public static function direction(?string $locale = null): string
    {
        return self::isRtl($locale) ? 'rtl' : 'ltr';
    }

    /**
     * Language codes mapped to a country by the admin.
     *
     * @return list<string>
     */
    public static function codesForCountry(?string $countryCode): array
    {
        $countryCode = strtoupper(trim((string) $countryCode));

        if ($countryCode === '') {
            return self::activeCodes();
        }

        try {
            $codes = Language::query()
                ->join('country_language', 'country_language.language_id', '=', 'languages.id')
                ->join('countries', 'countries.id', '=', 'country_language.country_id')
                ->where('countries.code', $countryCode)
                ->where('countries.active', true)
                ->where('languages.active', true)
                ->orderBy('languages.sort_order')
                ->pluck('languages.code')
                ->all();
        } catch (QueryException) {
            return [];
        }

        return array_values(array_unique(array_map('strtolower', $codes)));
    }

    /**
     * Locales a user is allowed to switch to.
     *
     * Admin-defined per-user/country mappings take precedence. Built-in
     * country rules are used until a mapping is configured.
     */
    public static function allowedFor(User|Admin|null $user): array
    {
        $active = self::activeCodes();

        if (! $user) {
            return $active;
        }

        $allowed = [];
        $userCodes = $user->allowed_locales;

        if (is_array($userCodes) && $userCodes !== []) {
            $allowed = array_values(array_intersect($userCodes, $active));
        }

        $mapped = self::codesForCountry($user->effectiveCountryCode());

        if ($mapped !== []) {
            $allowed = $allowed === [] ? $mapped : array_values(array_intersect($allowed, $mapped));
        }

        if ($allowed !== []) {
            return $allowed;
        }

        $country = $user->effectiveCountryCode();

        if (self::isArabicCountry($country)) {
            return array_values(array_intersect(['en', 'ar'], $active));
        }

        if ($user->isSuperAdmin()) {
            return $active;
        }

        return array_values(array_intersect(['en', 'fr', 'es', 'de'], $active));
    }

    /**
     * Ready-to-render choices: code => [label, flag(emoji)].
     */
    public static function optionsFor(User|Admin|null $user): array
    {
        $out = [];
        foreach (self::allowedFor($user) as $code) {
            $out[$code] = [
                'code' => $code,
                'label' => self::label($code),
                'flag' => self::localeFlag($code),
            ];
        }

        return $out;
    }

    /**
     * Friendly flag for a language option (not a country selector).
     */
    public static function localeFlag(string $locale): string
    {
        return match ($locale) {
            'en' => self::flagEmoji('GB'),
            'ar' => self::flagEmoji('SA'),
            'fr' => self::flagEmoji('FR'),
            'es' => self::flagEmoji('ES'),
            'de' => self::flagEmoji('DE'),
            default => 'ðŸŒ',
        };
    }

    public static function flagEmoji(?string $code): string
    {
        $code = strtoupper(trim((string) $code));
        if (strlen($code) !== 2 || ! ctype_alpha($code)) {
            return 'ðŸŒ';
        }

        $first = 0x1F1E6 + (ord($code[0]) - ord('A'));
        $second = 0x1F1E6 + (ord($code[1]) - ord('A'));

        return mb_convert_encoding(pack('N2', $first, $second), 'UTF-8', 'UTF-32BE');
    }
}

