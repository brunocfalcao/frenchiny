<?php

declare(strict_types=1);

namespace App\Services\Learning;

/**
 * Supported learning and fallback languages for multi-language practice.
 */
final class LanguageCatalog
{
    public const string DEFAULT_LEARNING = 'fr';

    public const string DEFAULT_FALLBACK = 'en';

    /**
     * @return list<array{code: string, name_en: string, native_name: string, locale: string, flag: string}>
     */
    public static function all(): array
    {
        return [
            ['code' => 'fr', 'name_en' => 'French', 'native_name' => 'Français', 'locale' => 'fr-FR', 'flag' => '🇫🇷'],
            ['code' => 'de', 'name_en' => 'German', 'native_name' => 'Deutsch', 'locale' => 'de-DE', 'flag' => '🇩🇪'],
            ['code' => 'es', 'name_en' => 'Spanish', 'native_name' => 'Español', 'locale' => 'es-ES', 'flag' => '🇪🇸'],
            ['code' => 'it', 'name_en' => 'Italian', 'native_name' => 'Italiano', 'locale' => 'it-IT', 'flag' => '🇮🇹'],
            ['code' => 'pt', 'name_en' => 'Portuguese', 'native_name' => 'Português', 'locale' => 'pt-PT', 'flag' => '🇵🇹'],
            ['code' => 'en', 'name_en' => 'English', 'native_name' => 'English', 'locale' => 'en-US', 'flag' => '🇬🇧'],
        ];
    }

    /** @return list<string> */
    public static function codes(): array
    {
        return array_column(self::all(), 'code');
    }

    public static function isSupported(?string $code): bool
    {
        if ($code === null || trim($code) === '') {
            return false;
        }

        return in_array(strtolower(trim($code)), self::codes(), true);
    }

    public static function normalize(?string $code, string $default): string
    {
        $clean = strtolower(trim((string) $code));

        return self::isSupported($clean) ? $clean : $default;
    }

    /** @return array{code: string, name_en: string, native_name: string, locale: string, flag: string} */
    public static function meta(string $code): array
    {
        $clean = strtolower(trim($code));
        foreach (self::all() as $lang) {
            if ($lang['code'] === $clean) {
                return $lang;
            }
        }

        return self::all()[0];
    }

    public static function nameEn(string $code): string
    {
        return self::meta($code)['name_en'];
    }

    public static function nativeName(string $code): string
    {
        return self::meta($code)['native_name'];
    }
}
