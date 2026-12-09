<?php
declare(strict_types=1);

require __DIR__ . '/config/app.php';
require __DIR__ . '/config/database.php';
require APP_ROOT . '/app/Helpers/language.php';
require APP_ROOT . '/app/Helpers/functions.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php-errors.log');
error_reporting(E_ALL);
if (!is_dir(APP_ROOT . '/storage/logs')) {
    mkdir(APP_ROOT . '/storage/logs', 0770, true);
}
$GLOBALS['csp_nonce'] = base64_encode(random_bytes(18));
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . $GLOBALS['csp_nonce'] . "'; style-src 'self'; img-src 'self' https: data:; form-action 'self'; base-uri 'self'; frame-ancestors 'self'; object-src 'none'");
session_name('ancu_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => cookie_path(APP_BASE_PATH),
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_start();

foreach (['User', 'Property', 'Inquiry'] as $model) {
    require APP_ROOT . '/app/Models/' . $model . '.php';
}
require APP_ROOT . '/app/Middleware/AuthMiddleware.php';
require APP_ROOT . '/app/Middleware/CsrfMiddleware.php';
require APP_ROOT . '/app/Services/PropertyService.php';
require APP_ROOT . '/app/Services/SmtpMailer.php';
foreach (['AuthController', 'ListingController', 'AccountController', 'AdminController'] as $controller) {
    require APP_ROOT . '/app/Controllers/' . $controller . '.php';
}

try {
    initialize_language();
    db();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
    }

    $users = new User(db());
    $properties = new Property(db());
    $inquiries = new Inquiry(db());
    $auth = new AuthController($users);
    $listing = new ListingController($properties, $inquiries, new PropertyService());
    $account = new AccountController($users, $properties, $inquiries);
    $admin = new AdminController($users, $properties);

    $buildRoutes = require APP_ROOT . '/routes/web.php';
    $routes = $buildRoutes($listing, $auth, $account, $admin);
    $route = request_string($_GET, 'page') ?: 'home';
    if (!isset($routes[$route])) {
        http_response_code(404);
        render('errors/404', ['title' => __('error.404_title')]);
    } elseif (in_array($route, ['logout','delete-listing','favorite','inquiry','admin-listing-status','admin-user-status','change-password'], true) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        render('errors/405', ['title' => __('error.404_title')]);
    } else {
        [$object, $method] = $routes[$route];
        $object->{$method}();
    }
} catch (Throwable $exception) {
    error_log((string) $exception);
    http_response_code(500);
    render('errors/500', ['title' => __('error.server_title')]);
}
