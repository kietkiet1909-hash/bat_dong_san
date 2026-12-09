<?php
declare(strict_types=1);
require __DIR__ . '/config/app.php';
require __DIR__ . '/app/Helpers/functions.php';

header('Content-Type: text/plain; charset=UTF-8');
$base = rtrim(APP_BASE_PATH, '/');
echo "User-agent: *\nAllow: /\n";
foreach (['app','config','database','languages','resources','storage','bin','routes'] as $directory) {
    echo 'Disallow: ' . $base . '/' . $directory . "/\n";
}
echo 'Sitemap: ' . absolute_url(url('sitemap.php')) . "\n";
