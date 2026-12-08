<?php

namespace App\Support;

class PhoneNumberNormalizer
{
    /**
     * Curated country dial metadata prioritized for Egypt, Saudi Arabia, GCC, MENA, and global markets.
     *
     * @return array<int, array{iso: string, dial: string, flag: string, name_ar: string, name_en: string}>
     */
    public static function countries(): array
    {
        return [
            ['iso' => 'eg', 'dial' => '20', 'flag' => '🇪🇬', 'name_ar' => 'مصر', 'name_en' => 'Egypt'],
            ['iso' => 'sa', 'dial' => '966', 'flag' => '🇸🇦', 'name_ar' => 'السعودية', 'name_en' => 'Saudi Arabia'],
            ['iso' => 'ae', 'dial' => '971', 'flag' => '🇦🇪', 'name_ar' => 'الإمارات', 'name_en' => 'United Arab Emirates'],
            ['iso' => 'kw', 'dial' => '965', 'flag' => '🇰🇼', 'name_ar' => 'الكويت', 'name_en' => 'Kuwait'],
            ['iso' => 'qa', 'dial' => '974', 'flag' => '🇶🇦', 'name_ar' => 'قطر', 'name_en' => 'Qatar'],
            ['iso' => 'bh', 'dial' => '973', 'flag' => '🇧🇭', 'name_ar' => 'البحرين', 'name_en' => 'Bahrain'],
            ['iso' => 'om', 'dial' => '968', 'flag' => '🇴🇲', 'name_ar' => 'عُمان', 'name_en' => 'Oman'],
            ['iso' => 'jo', 'dial' => '962', 'flag' => '🇯🇴', 'name_ar' => 'الأردن', 'name_en' => 'Jordan'],
            ['iso' => 'lb', 'dial' => '961', 'flag' => '🇱🇧', 'name_ar' => 'لبنان', 'name_en' => 'Lebanon'],
            ['iso' => 'iq', 'dial' => '964', 'flag' => '🇮🇶', 'name_ar' => 'العراق', 'name_en' => 'Iraq'],
            ['iso' => 'ps', 'dial' => '970', 'flag' => '🇵🇸', 'name_ar' => 'فلسطين', 'name_en' => 'Palestine'],
            ['iso' => 'sy', 'dial' => '963', 'flag' => '🇸🇾', 'name_ar' => 'سوريا', 'name_en' => 'Syria'],
            ['iso' => 'ye', 'dial' => '967', 'flag' => '🇾🇪', 'name_ar' => 'اليمن', 'name_en' => 'Yemen'],
            ['iso' => 'sd', 'dial' => '249', 'flag' => '🇸🇩', 'name_ar' => 'السودان', 'name_en' => 'Sudan'],
            ['iso' => 'ly', 'dial' => '218', 'flag' => '🇱🇾', 'name_ar' => 'ليبيا', 'name_en' => 'Libya'],
            ['iso' => 'tn', 'dial' => '216', 'flag' => '🇹🇳', 'name_ar' => 'تونس', 'name_en' => 'Tunisia'],
            ['iso' => 'dz', 'dial' => '213', 'flag' => '🇩🇿', 'name_ar' => 'الجزائر', 'name_en' => 'Algeria'],
            ['iso' => 'ma', 'dial' => '212', 'flag' => '🇲🇦', 'name_ar' => 'المغرب', 'name_en' => 'Morocco'],
            ['iso' => 'tr', 'dial' => '90', 'flag' => '🇹🇷', 'name_ar' => 'تركيا', 'name_en' => 'Turkey'],
            ['iso' => 'us', 'dial' => '1', 'flag' => '🇺🇸', 'name_ar' => 'الولايات المتحدة', 'name_en' => 'United States'],
            ['iso' => 'gb', 'dial' => '44', 'flag' => '🇬🇧', 'name_ar' => 'المملكة المتحدة', 'name_en' => 'United Kingdom'],
            ['iso' => 'de', 'dial' => '49', 'flag' => '🇩🇪', 'name_ar' => 'ألمانيا', 'name_en' => 'Germany'],
            ['iso' => 'fr', 'dial' => '33', 'flag' => '🇫🇷', 'name_ar' => 'فرنسا', 'name_en' => 'France'],
            ['iso' => 'it', 'dial' => '39', 'flag' => '🇮🇹', 'name_ar' => 'إيطاليا', 'name_en' => 'Italy'],
            ['iso' => 'es', 'dial' => '34', 'flag' => '🇪🇸', 'name_ar' => 'إسبانيا', 'name_en' => 'Spain'],
            ['iso' => 'in', 'dial' => '91', 'flag' => '🇮🇳', 'name_ar' => 'الهند', 'name_en' => 'India'],
            ['iso' => 'pk', 'dial' => '92', 'flag' => '🇵🇰', 'name_ar' => 'باكستان', 'name_en' => 'Pakistan'],
            ['iso' => 'bd', 'dial' => '880', 'flag' => '🇧🇩', 'name_ar' => 'بنغلاديش', 'name_en' => 'Bangladesh'],
            ['iso' => 'my', 'dial' => '60', 'flag' => '🇲🇾', 'name_ar' => 'ماليزيا', 'name_en' => 'Malaysia'],
            ['iso' => 'id', 'dial' => '62', 'flag' => '🇮🇩', 'name_ar' => 'إندونيسيا', 'name_en' => 'Indonesia'],
        ];
    }

    /**
     * Convert Arabic-Indic (٠-٩) and Extended Arabic-Indic (۰-۹) digits to ASCII 0-9.
     */
    public static function normalizeDigits(string $input): string
    {
        $map = [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ];

        return strtr($input, $map);
    }

    /**
     * Resolve default numeric dial code from active store region ISO code.
     */
    public static function defaultDialCodeForRegion(?string $regionCode, string $fallback = '20'): string
    {
        return match (strtoupper(trim((string) $regionCode))) {
            'SA' => '966',
            'EG' => '20',
            default => ltrim($fallback, '+') ?: '20',
        };
    }

    /**
     * Convert a numeric country dial code (e.g. '20', '+966') into its ISO-2 code.
     */
    public static function isoFromDialCode(?string $dialCode, string $fallback = 'eg'): string
    {
        $clean = preg_replace('/\D+/', '', self::normalizeDigits((string) $dialCode)) ?? '';

        foreach (self::countries() as $country) {
            if ($country['dial'] === $clean) {
                return $country['iso'];
            }
        }

        return strtolower($fallback);
    }

    /**
     * Parse raw phone input, auto-detecting international prefixes (+ / 00) and
     * returning normalized components and database lookup candidates.
     *
     * @return array{
     *     dial_code: string,
     *     iso2: string,
     *     national: string,
     *     e164: string,
     *     detected_international: bool,
     *     candidates: array<int, string>
     * }
     */
    public static function parse(string $rawInput, ?string $defaultDialCode = '20'): array
    {
        $normalized = trim(self::normalizeDigits($rawInput));
        $compact = preg_replace('/[\s\-\(\)\.]+/', '', $normalized) ?? '';
        $fallbackDial = preg_replace('/\D+/', '', self::normalizeDigits((string) ($defaultDialCode ?: '20'))) ?: '20';

        $detectedInternational = false;
        $dialCode = $fallbackDial;
        $national = preg_replace('/\D+/', '', $compact) ?? '';

        if (str_starts_with($compact, '+') || str_starts_with($compact, '00')) {
            $stripped = str_starts_with($compact, '+')
                ? substr($compact, 1)
                : substr($compact, 2);
            $digits = preg_replace('/\D+/', '', $stripped) ?? '';

            $matchedDial = self::matchLongestDialCode($digits);
            if ($matchedDial !== null) {
                $detectedInternational = true;
                $dialCode = $matchedDial;
                $national = substr($digits, strlen($matchedDial));
            } else {
                $national = $digits;
            }
        } elseif ($national !== '' && str_starts_with($national, $fallbackDial) && strlen($national) >= strlen($fallbackDial) + 8) {
            $detectedInternational = true;
            $national = substr($national, strlen($fallbackDial));
        }

        $nationalNoZero = ltrim($national, '0');
        $e164 = $nationalNoZero !== '' ? '+' . $dialCode . $nationalNoZero : '';

        $candidates = array_values(array_unique(array_filter([
            $compact,
            $national,
            $nationalNoZero,
            $nationalNoZero !== '' ? '0' . $nationalNoZero : '',
            $nationalNoZero !== '' ? $dialCode . $nationalNoZero : '',
            $e164,
        ], static fn (string $v): bool => $v !== '')));

        return [
            'dial_code' => $dialCode,
            'iso2' => self::isoFromDialCode($dialCode),
            'national' => $national,
            'e164' => $e164,
            'detected_international' => $detectedInternational,
            'candidates' => $candidates,
        ];
    }

    /**
     * Check whether an arbitrary login identifier looks like a phone number (local or international).
     */
    public static function looksLikePhone(string $rawInput): bool
    {
        $normalized = trim(self::normalizeDigits($rawInput));
        if ($normalized === '' || str_contains($normalized, '@')) {
            return false;
        }

        return (bool) preg_match('/^[\+]?[\d\s\-\(\)\.]{7,20}$/', $normalized);
    }

    /**
     * Match the longest known country dial code prefix from a digit-only string.
     */
    private static function matchLongestDialCode(string $digits): ?string
    {
        $dials = array_map(static fn (array $c): string => $c['dial'], self::countries());
        usort($dials, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        foreach ($dials as $dial) {
            if (str_starts_with($digits, $dial) && strlen($digits) > strlen($dial) + 4) {
                return $dial;
            }
        }

        return null;
    }
}
