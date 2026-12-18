<?php

declare(strict_types=1);

namespace App\I18n;

use App\Security\SessionManager;

class Translator
{
    private const SUPPORTED = ['pl', 'en'];

    /** @var array<string, string> */
    private static array $messages = [];
    private static ?string $loadedLang = null;

    public static function getLocale(): string
    {
        SessionManager::start();
        $lang = $_SESSION['lang'] ?? 'pl';
        return in_array($lang, self::SUPPORTED, true) ? $lang : 'pl';
    }

    public static function setLocale(string $lang): void
    {
        SessionManager::start();
        if (in_array($lang, self::SUPPORTED, true)) {
            $_SESSION['lang'] = $lang;
            self::$loadedLang = null;
        }
    }

    public static function trans(string $key): string
    {
        $locale = self::getLocale();
        if (self::$loadedLang !== $locale) {
            $file = __DIR__ . '/../../lang/' . $locale . '.php';
            $loaded = file_exists($file) ? require $file : [];
            self::$messages = is_array($loaded) ? $loaded : [];
            self::$loadedLang = $locale;
        }

        return self::$messages[$key] ?? $key;
    }
}
