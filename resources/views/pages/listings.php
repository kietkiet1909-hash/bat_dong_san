<?php
$filters = array_merge(
    ['q' => '', 'type' => '', 'kind' => '', 'min_price' => '', 'max_price' => ''],
    isset($filters) && is_array($filters) ? $filters : [],
);
$count = max(0, (int) ($count ?? 0));
$page = max(1, (int) ($page ?? 1));
$pageCount = max(1, (int) ($pageCount ?? 1));
?>
<section class="page-hero page-hero-compact"><div class="container"><p class="eyebrow"><?= e(__('nav.home')) ?> / <?= e(__('property.results')) ?></p><h1><?= e(__('property.results')) ?></h1><p><?= e(__('property.result_count', ['count' => $count])) ?></p></div></section>
<section class="section"><div class="container listings-layout">
    <aside class="filter-panel"><h2><?= e(__('common.filter')) ?></h2>
        <form method="get" action="<?= e(url('index.php')) ?>" class="filter-form">
            <input type="hidden" name="page" value="listings">
            <label><?= e(__('common.search')) ?><input name="q" type="search" value="<?= e($filters['q']) ?>" placeholder="<?= e(__('hero.search')) ?>" maxlength="100"></label>
            <label><?= e(__('common.type')) ?><select name="type"><option value=""><?= e(__('common.all')) ?></option><option value="sale" <?= $filters['type'] === 'sale' ? 'selected' : '' ?>><?= e(__('common.sale')) ?></option><option value="rent" <?= $filters['type'] === 'rent' ? 'selected' : '' ?>><?= e(__('common.rent')) ?></option></select></label>
            <label><?= e(__('common.type')) ?><select name="kind"><option value=""><?= e(__('common.all')) ?></option><?php foreach (['apartment','house','land','villa','commercial'] as $kind): ?><option value="<?= e($kind) ?>" <?= $filters['kind'] === $kind ? 'selected' : '' ?>><?= e(__('property.type_' . $kind)) ?></option><?php endforeach; ?></select></label>
            <div class="filter-price"><label><?= e(__('property.price_from')) ?><input name="min_price" type="number" min="0" step="1000000" value="<?= e($filters['min_price']) ?>"></label><label><?= e(__('property.price_to')) ?><input name="max_price" type="number" min="0" step="1000000" value="<?= e($filters['max_price']) ?>"></label></div>
            <button class="button button-dark button-full" type="submit"><?= e(__('common.search')) ?> <span>↗</span></button>
        </form>
    </aside>
    <div class="listing-results"><?php if ($properties): ?><div class="property-grid"><?php foreach ($properties as $property): ?><?php require APP_ROOT . '/resources/views/components/property-card.php'; ?><?php endforeach; ?></div>
        <?php else: ?><div class="empty-state"><span class="empty-icon">⌂</span><h2><?= e(__('common.empty')) ?></h2><p><?= e(__('property.result_count', ['count' => 0])) ?></p><a class="text-link" href="<?= e(page_url('listings')) ?>"><?= e(__('common.all')) ?></a></div><?php endif; ?>
        <?php if ($pageCount > 1): ?><nav class="pagination" aria-label="Pagination"><?php if ($page > 1): ?><a href="<?= e(page_url('listings', array_merge($filters, ['p' => $page - 1]))) ?>"><?= e(__('common.previous')) ?></a><?php endif; ?><span><?= $page ?> / <?= $pageCount ?></span><?php if ($page < $pageCount): ?><a href="<?= e(page_url('listings', array_merge($filters, ['p' => $page + 1]))) ?>"><?= e(__('common.next')) ?></a><?php endif; ?></nav><?php endif; ?>
    </div>
</div></section>
