<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return APP_BASE_PATH . ($path === '' ? '/' : '/' . $path);
}

function cookie_path(string $path): string
{
    $segments = array_filter(explode('/', trim($path, '/')), static fn (string $segment): bool => $segment !== '');

    return '/' . implode('/', array_map(
        static fn (string $segment): string => rawurlencode(rawurldecode($segment)),
        $segments,
    ));
}

function absolute_url(string $path): string
{
    if (APP_URL !== '') {
        $origin = (string) (parse_url(APP_URL, PHP_URL_SCHEME) . '://' . parse_url(APP_URL, PHP_URL_HOST));
        $port = parse_url(APP_URL, PHP_URL_PORT);
        return $origin . ($port ? ':' . $port : '') . $path;
    }
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    if (APP_ENV === 'development' && preg_match('/^(localhost|127\.0\.0\.1)(:\d{1,5})?$/', $host)) {
        return 'http://' . $host . $path;
    }
    return 'https://localhost' . $path;
}

function page_url(string $page, array $params = []): string
{
    return url('index.php') . '?' . http_build_query(['page' => $page] + $params);
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $viewFile = APP_ROOT . '/resources/views/' . $view . '.php';
    if (!is_file($viewFile)) {
        throw new RuntimeException('View not found: ' . $view);
    }
    require APP_ROOT . '/resources/views/layouts/header.php';
    require $viewFile;
    require APP_ROOT . '/resources/views/layouts/footer.php';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($message) ? $message : null;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    CsrfMiddleware::verify();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_auth(): array
{
    return AuthMiddleware::requireUser();
}

function require_admin(): array
{
    return AuthMiddleware::requireAdmin();
}

function input_string(string $key, int $maxLength = 255): string
{
    $value = trim(request_string($_POST, $key));
    return mb_substr($value, 0, $maxLength);
}

function request_string(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) || is_int($value) || is_float($value) ? (string) $value : '';
}

function request_int(array $source, string $key, int $default = 0): int
{
    $value = request_string($source, $key);
    return preg_match('/^\d+$/', $value) ? (int) $value : $default;
}

function format_price(?int $price): string
{
    if (!$price) {
        return __('property.contact_for_price');
    }
    return number_format($price / 1_000_000_000, $price >= 1_000_000_000 ? 1 : 2, ',', '.') . ' ' . __('common.billion');
}

function current_locale(): string
{
    return ['vi' => 'vi-VN', 'en' => 'en-US', 'ja' => 'ja-JP'][getCurrentLanguage()] ?? 'vi-VN';
}

function is_local_development_request(): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return APP_ENV === 'development'
        && in_array($remoteAddress, ['127.0.0.1', '::1'], true)
        && (bool) preg_match('/^(localhost|127\.0\.0\.1)(:\d{1,5})?$/', $host);
}

function date_iso(string $value): string
{
    return (new DateTimeImmutable($value, new DateTimeZone('UTC')))->format(DATE_ATOM);
}

function date_label(string $value): string
{
    return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone(date_default_timezone_get()))
        ->format('d/m/Y');
}

function frontend_translations(): array
{
    return [
        'common.confirm_delete' => __('js.confirm_delete'),
        'common.saved' => __('js.saved'),
        'common.error' => __('js.error'),
        'common.copied' => __('js.copied'),
        'common.billion' => __('common.billion'),
    ];
}
