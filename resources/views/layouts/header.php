<?php
$flashMessage = take_flash();
$currentUser = current_user();
$pageTitle = isset($title) && $title !== '' ? $title : APP_NAME;
$languageQuery = $_GET;
$canonicalQuery = $_GET;
unset($canonicalQuery['lang']);
$canonicalPath = url('index.php') . ($canonicalQuery ? '?' . http_build_query($canonicalQuery) : '');
?>
<!doctype html>
<html lang="<?= e(getCurrentLanguage()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e(__('meta.description')) ?>">
    <meta name="theme-color" content="#f7f5f0">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e(__('meta.description')) ?>">
    <meta property="og:type" content="website">
    <link rel="canonical" href="<?= e(absolute_url($canonicalPath)) ?>">
    <?php foreach (getAvailableLanguages() as $code => $_label): ?>
        <link rel="alternate" hreflang="<?= e($code) ?>" href="<?= e(absolute_url(url('index.php') . '?' . http_build_query(array_merge($languageQuery, ['lang' => $code])))) ?>">
    <?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= e(absolute_url(url('index.php') . '?' . http_build_query(array_merge($canonicalQuery, ['lang' => 'vi'])))) ?>">
    <link rel="icon" href="<?= e(url('public/assets/images/ancu-mark.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(url('public/assets/css/style.css')) ?>">
    <?php if (str_starts_with(request_string($_GET, 'page'), 'admin')): ?>
        <link rel="stylesheet" href="<?= e(url('public/assets/css/admin.css')) ?>">
    <?php endif; ?>
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <script nonce="<?= e($GLOBALS['csp_nonce'] ?? '') ?>">
        window.AnCu = Object.freeze({
            baseUrl: <?= json_encode(url(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
            translations: <?= json_encode(frontend_translations(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>
        });
    </script>
    <script src="<?= e(url('public/assets/js/main.js')) ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main-content"><?= e(__('common.skip_content')) ?></a>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(page_url('home')) ?>" aria-label="<?= e(APP_NAME) ?> — <?= e(__('nav.home')) ?>">
            <img src="<?= e(url('public/assets/images/ancu-mark.svg')) ?>" alt="" width="38" height="38">
            <span>An Cư<span class="brand-light"> Realty</span></span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="<?= e(__('nav.menu')) ?>">
            <span></span><span></span><span></span>
        </button>
        <nav class="primary-nav" id="primary-nav" aria-label="<?= e(__('common.primary_navigation')) ?>">
            <a href="<?= e(page_url('listings', ['type' => 'sale'])) ?>"><?= e(__('nav.buy')) ?></a>
            <a href="<?= e(page_url('listings', ['type' => 'rent'])) ?>"><?= e(__('nav.rent')) ?></a>
            <?php if ($currentUser): ?>
                <a href="<?= e(page_url('create-listing')) ?>"><?= e(__('nav.sell')) ?></a>
                <a href="<?= e(page_url('favorites')) ?>"><?= e(__('nav.saved')) ?></a>
                <a href="<?= e(page_url('account')) ?>"><?= e(__('nav.account')) ?></a>
                <?php if (($currentUser['role'] ?? '') === 'admin'): ?><a href="<?= e(page_url('admin')) ?>"><?= e(__('nav.admin')) ?></a><?php endif; ?>
                <form action="<?= e(page_url('logout')) ?>" method="post" class="nav-logout"><?= csrf_field() ?><button class="link-button" type="submit"><?= e(__('nav.logout')) ?></button></form>
            <?php else: ?>
                <a href="<?= e(page_url('login')) ?>"><?= e(__('nav.login')) ?></a>
                <a class="button button-small button-dark" href="<?= e(page_url('register')) ?>"><?= e(__('nav.register')) ?></a>
            <?php endif; ?>
            <label class="language-picker">
                <span class="sr-only"><?= e(__('common.language')) ?></span>
                <select aria-label="<?= e(__('common.language')) ?>" data-language-switch>
                    <?php foreach (getAvailableLanguages() as $code => $label): ?>
                        <option value="<?= e(url('index.php') . '?' . http_build_query(array_merge($languageQuery, ['lang' => $code]))) ?>" <?= getCurrentLanguage() === $code ? 'selected' : '' ?>><?= e(strtoupper($code)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </nav>
    </div>
</header>
<?php if ($flashMessage): ?>
    <div class="container flash-wrap">
        <div class="alert alert-<?= e($flashMessage['type']) ?>" role="<?= $flashMessage['type'] === 'error' ? 'alert' : 'status' ?>" data-toast>
            <span><?= e($flashMessage['message']) ?></span><button type="button" class="alert-close" aria-label="<?= e(__('common.close')) ?>">×</button>
        </div>
    </div>
<?php endif; ?>
<main id="main-content">
