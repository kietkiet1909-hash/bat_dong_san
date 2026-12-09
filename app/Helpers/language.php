<?php
declare(strict_types=1);

function getAvailableLanguages(): array
{
    return ['vi' => 'Tiếng Việt', 'en' => 'English', 'ja' => '日本語'];
}

function getCurrentLanguage(): string
{
    return (string) ($GLOBALS['current_language'] ?? 'vi');
}

function setLanguage(string $lang, bool $explicit = true): void
{
    if (!array_key_exists($lang, getAvailableLanguages())) {
        $lang = 'vi';
    }
    $GLOBALS['current_language'] = $lang;
    $_SESSION['language'] = $lang;
    if ($explicit) {
        $_SESSION['language_explicit'] = true;
        setcookie('site_language', $lang, [
            'expires' => time() + 60 * 60 * 24 * 365,
            'path' => cookie_path(APP_BASE_PATH),
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

function initialize_language(): void
{
    $available = getAvailableLanguages();
    $requested = $_GET['lang'] ?? null;
    if (is_string($requested) && isset($available[$requested])) {
        setLanguage($requested);
        return;
    }
    if (!empty($_SESSION['language_explicit']) && isset($available[$_SESSION['language'] ?? ''])) {
        setLanguage((string) $_SESSION['language'], false);
        return;
    }
    $cookieLanguage = $_COOKIE['site_language'] ?? null;
    if (is_string($cookieLanguage) && isset($available[$cookieLanguage])) {
        setLanguage($cookieLanguage, false);
        return;
    }
    $userLanguage = current_user()['language'] ?? null;
    if (is_string($userLanguage) && isset($available[$userLanguage])) {
        setLanguage($userLanguage, false);
        return;
    }
    $browserLanguages = strtolower((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
    $lang = str_starts_with($browserLanguages, 'ja') ? 'ja' : (str_starts_with($browserLanguages, 'en') ? 'en' : 'vi');
    setLanguage($lang, false);
}

function __(string $key, array $params = []): string
{
    static $translations = [];
    $language = getCurrentLanguage();
    if (!isset($translations[$language])) {
        $file = APP_ROOT . '/languages/' . $language . '.php';
        $translations[$language] = is_file($file) ? require $file : [];
    }
    if (!isset($translations['vi'])) {
        $translations['vi'] = require APP_ROOT . '/languages/vi.php';
    }
    $text = $translations[$language][$key] ?? $translations['vi'][$key] ?? $key;
    foreach ($params as $name => $value) {
        $text = str_replace(':' . $name, (string) $value, $text);
    }
    return $text;
}
