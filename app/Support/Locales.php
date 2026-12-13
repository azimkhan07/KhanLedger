<?php

namespace App\Support;

use App\Models\User;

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

    public static function names(): array
    {
        return [
            'en' => 'English',
            'ar' => 'العربية',
            'fr' => 'Français',
            'es' => 'Español',
            'de' => 'Deutsch',
        ];
    }

    public static function label(string $code): string
    {
        return self::names()[$code] ?? strtoupper($code);
    }

    public static function isArabicCountry(?string $code): bool
    {
        return in_array(strtoupper(trim((string) $code)), self::ARABIC_COUNTRIES, true);
    }

    public static function isRtl(?string $locale = null): bool
    {
        return in_array($locale ?: app()->getLocale(), self::RTL, true);
    }

    public static function direction(?string $locale = null): string
    {
        return self::isRtl($locale) ? 'rtl' : 'ltr';
    }

    /**
     * Locales a user is allowed to switch to.
     *
     * Arabic-country owners and everyone in their ownership can only use
     * Arabic + English. Non-Arabic accounts keep the global language set.
     */
    public static function allowedFor(?User $user): array
    {
        if (! $user) {
            return self::SUPPORTED;
        }

        if ($user->isSuperAdmin()) {
            return self::SUPPORTED;
        }

        if (self::isArabicCountry($user->effectiveCountryCode())) {
            return ['en', 'ar'];
        }

        return ['en', 'fr', 'es', 'de'];
    }

    /**
     * Ready-to-render choices: code => [label, flag(emoji)].
     */
    public static function optionsFor(?User $user): array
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
            default => '🌐',
        };
    }

    public static function flagEmoji(?string $code): string
    {
        $code = strtoupper(trim((string) $code));
        if (strlen($code) !== 2 || ! ctype_alpha($code)) {
            return '🌐';
        }

        $first = 0x1F1E6 + (ord($code[0]) - ord('A'));
        $second = 0x1F1E6 + (ord($code[1]) - ord('A'));

        return mb_convert_encoding(pack('N2', $first, $second), 'UTF-8', 'UTF-32BE');
    }
}
