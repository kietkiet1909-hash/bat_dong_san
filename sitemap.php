<?php
declare(strict_types=1);

require __DIR__ . '/config/app.php';
require __DIR__ . '/config/database.php';
require __DIR__ . '/app/Helpers/language.php';
require __DIR__ . '/app/Helpers/functions.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php-errors.log');
if (!is_dir(APP_ROOT . '/storage/logs')) {
    mkdir(APP_ROOT . '/storage/logs', 0770, true);
}
try {
    $stmt = db()->query("SELECT id,updated_at FROM properties WHERE status='published' ORDER BY updated_at DESC LIMIT 5000");
} catch (Throwable $exception) {
    error_log((string) $exception);
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Sitemap temporarily unavailable.';
    exit;
}
header('Content-Type: application/xml; charset=UTF-8');
$languages = array_keys(getAvailableLanguages());
$urls = [];
foreach ($languages as $language) {
    $urls[] = ['path' => page_url('home', ['lang' => $language]), 'lastmod' => date('Y-m-d')];
    $urls[] = ['path' => page_url('listings', ['lang' => $language]), 'lastmod' => date('Y-m-d')];
}
foreach ($stmt->fetchAll() as $property) {
    foreach ($languages as $language) {
        $urls[] = [
            'path' => page_url('property', ['id' => (int) $property['id'], 'lang' => $language]),
            'lastmod' => date('Y-m-d', strtotime((string) $property['updated_at'])),
        ];
    }
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $item) {
    echo '  <url><loc>' . htmlspecialchars(absolute_url($item['path']), ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc><lastmod>' . $item['lastmod'] . '</lastmod></url>' . "\n";
}
echo '</urlset>';
