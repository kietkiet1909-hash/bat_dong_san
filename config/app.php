<?php
declare(strict_types=1);

$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $value = trim(trim($value), "\"'");
        if (getenv(trim($key)) === false) {
            putenv(trim($key) . '=' . $value);
            $_ENV[trim($key)] = $value;
        }
    }
}

date_default_timezone_set((string) (getenv('APP_TIMEZONE') ?: 'Asia/Ho_Chi_Minh'));
define('APP_ROOT', dirname(__DIR__));
define('APP_ENV', (string) (getenv('APP_ENV') ?: 'development'));
define('APP_NAME', (string) (getenv('APP_NAME') ?: 'An Cư Realty'));
$scriptDirectory = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
$scriptDirectory = $scriptDirectory === '/' || $scriptDirectory === '.' ? '' : rtrim($scriptDirectory, '/');
$configuredUrl = rtrim((string) (getenv('APP_URL') ?: ''), '/');
define('APP_URL', $configuredUrl);
define('APP_BASE_PATH', (string) (parse_url($configuredUrl, PHP_URL_PATH) ?: $scriptDirectory));
