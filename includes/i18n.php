<?php
declare(strict_types=1);

/**
 * TaskNova — i18n
 * Add a language: drop a new includes/lang/{code}.php returning the same
 * keys as lang/en.php, then add it to AVAILABLE_LOCALES below.
 */
const AVAILABLE_LOCALES = [
    'en' => ['label' => 'English',  'flag' => '🇬🇧'],
    'hi' => ['label' => 'हिंदी',     'flag' => '🇮🇳'],
    'es' => ['label' => 'Español',  'flag' => '🇪🇸'],
    'fr' => ['label' => 'Français', 'flag' => '🇫🇷'],
];

function current_locale(): string
{
    $locale = $_SESSION['user']['locale']
        ?? $_SESSION['locale']
        ?? $_COOKIE['tasknova_locale']
        ?? 'en';
    return isset(AVAILABLE_LOCALES[$locale]) ? $locale : 'en';
}

$GLOBALS['__lang_en'] = require __DIR__ . '/lang/en.php';
$__locale = current_locale();
$GLOBALS['__lang'] = $__locale === 'en' ? $GLOBALS['__lang_en'] : require __DIR__ . "/lang/{$__locale}.php";
unset($__locale);

/** Translate a key, falling back to English then the raw key itself. */
function t(string $key, array $replace = []): string
{
    $str = $GLOBALS['__lang'][$key] ?? $GLOBALS['__lang_en'][$key] ?? $key;
    foreach ($replace as $k => $v) {
        $str = str_replace('{' . $k . '}', (string) $v, $str);
    }
    return $str;
}
