<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config/app.php';
require APP_ROOT . '/app/Helpers/language.php';
require APP_ROOT . '/app/Helpers/functions.php';
require APP_ROOT . '/app/Services/PropertyService.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';

session_start();
$GLOBALS['current_language'] = 'vi';
$checks = 0;
$assert = static function (bool $condition, string $message) use (&$checks): void {
    $checks++;
    if (!$condition) {
        throw new RuntimeException('Failed: ' . $message);
    }
};

$assert(__('nav.login') === 'Đăng nhập', 'Vietnamese translations load');
setLanguage('en', false);
$assert(__('nav.login') === 'Log in', 'English translations load');
$assert(__('auth.welcome_missing') === 'auth.welcome_missing', 'missing keys fall back to the key if absent in all locales');
setLanguage('ja', false);
$assert(__('nav.login') === 'ログイン', 'Japanese translations load');
setLanguage('vi', false);
$assert(__('account.welcome', ['name' => 'An']) === 'Xin chào, An', 'translation parameters interpolate');
$assert(__('missing.key') === 'missing.key', 'unknown translation key has deterministic fallback');
$assert(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'HTML output is escaped');
$assert(cookie_path('/bất động sản') === '/b%E1%BA%A5t%20%C4%91%E1%BB%99ng%20s%E1%BA%A3n', 'cookie path encodes Unicode and spaces for PHP cookie headers');
$assert(request_string(['field' => ['bad']], 'field') === '', 'array input is rejected as a string');
$assert(request_int(['page' => ['bad']], 'page', 3) === 3, 'array input is rejected as an integer');
setLanguage('not-supported', false);
$assert(getCurrentLanguage() === 'vi', 'unsupported language is whitelisted to Vietnamese');
$serverHost = $_SERVER['HTTP_HOST'] ?? null;
$_SERVER['HTTP_HOST'] = 'attacker.example';
$assert(absolute_url('/reset') === 'https://localhost/reset', 'untrusted Host header is not used for absolute links');
if ($serverHost === null) {
    unset($_SERVER['HTTP_HOST']);
} else {
    $_SERVER['HTTP_HOST'] = $serverHost;
}

$property = [
    'title' => 'Nhà ở', 'description' => 'Nội dung', 'address' => 'Đường số 1',
    'city' => 'Hà Nội', 'listing_type' => 'sale', 'property_type' => 'house',
    'price' => null, 'area' => 80.5, 'bedrooms' => 2, 'bathrooms' => 1, 'image_url' => '',
];
$service = new PropertyService();
$assert($service->validate($property) === [], 'valid property data passes validation');
$property['image_url'] = 'javascript:alert(1)';
$assert($service->validate($property) !== [], 'non-HTTPS image URLs are rejected');
$property['image_url'] = '';
$property['bedrooms'] = -1;
$assert($service->validate($property) !== [], 'negative room counts are rejected');

$html = '';
ob_start();
render('pages/home', ['title' => 'An Cu Realty', 'properties' => []]);
$html = (string) ob_get_clean();
$assert(str_starts_with($html, '<!doctype html>') && str_contains($html, '</html>'), 'home view renders a complete HTML document');
$assert(str_contains($html, 'public/assets/css/style.css') && str_contains($html, 'public/assets/js/main.js'), 'rendered layout links the real CSS and JavaScript assets');

$propertyCardFailedClearly = false;
try {
    (static function (): void {
        require APP_ROOT . '/resources/views/components/property-card.php';
    })();
} catch (LogicException $exception) {
    $propertyCardFailedClearly = str_contains($exception->getMessage(), 'requires a property array');
}
$assert($propertyCardFailedClearly, 'property card reports missing property data explicitly');

$propertyCardHtml = '';
ob_start();
render('pages/home', [
    'title' => 'An Cu Realty',
    'properties' => [[
        'id' => 1, 'title' => 'Test property', 'display_title' => 'Test property',
        'listing_type' => 'sale', 'property_type' => 'house', 'city' => 'Hà Nội',
        'display_city' => 'Hà Nội', 'address' => 'Test address', 'area' => 80,
        'bedrooms' => 2, 'price' => null, 'image_url' => '',
    ]],
]);
$propertyCardHtml = (string) ob_get_clean();
$assert(str_contains($propertyCardHtml, 'Test property'), 'home view renders a property card with supplied data');

$listingsHtml = '';
ob_start();
render('pages/listings', [
    'title' => 'Listings',
    'properties' => [],
]);
$listingsHtml = (string) ob_get_clean();
$assert(str_contains($listingsHtml, 'name="q" type="search" value=""'), 'listings view defaults missing filter values');
$assert(str_contains($listingsHtml, __('property.result_count', ['count' => 0])), 'listings view defaults a missing result count');
$assert(!str_contains($listingsHtml, 'Warning: Undefined variable'), 'listings view renders without missing filter, count, page, or page-count variables');

$myListingsHtml = '';
ob_start();
render('pages/my-listings', [
    'title' => 'My listings',
]);
$myListingsHtml = (string) ob_get_clean();
$assert(str_contains($myListingsHtml, __('property.my_listings')), 'my-listings view renders without pagination data');
$assert(!str_contains($myListingsHtml, 'Warning: Undefined variable'), 'my-listings view does not warn when page-count data is missing');

$propertyFormHtml = '';
ob_start();
render('pages/property-form', []);
$propertyFormHtml = (string) ob_get_clean();
$assert(str_contains($propertyFormHtml, e(__('property.create'))), 'property form defaults a missing title');
$assert(!str_contains($propertyFormHtml, 'Warning: Undefined variable'), 'property form renders without view data');

$propertyViewFailedClearly = false;
try {
    (static function (): void {
        require APP_ROOT . '/resources/views/pages/property.php';
    })();
} catch (LogicException $exception) {
    $propertyViewFailedClearly = str_contains($exception->getMessage(), 'requires a property array');
}
$assert($propertyViewFailedClearly, 'property view reports missing property data explicitly');

fwrite(STDOUT, "OK: {$checks} checks passed.\n");
