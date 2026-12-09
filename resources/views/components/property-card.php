<?php
$property = $property ?? null;
if (!is_array($property)) {
    throw new LogicException('The property-card component requires a property array.');
}

$typeKey = 'property.type_' . ($property['property_type'] ?? 'apartment');
$image = (string) ($property['image_url'] ?? '');
$safeImage = str_starts_with(strtolower($image), 'https://') ? $image : '';
?>
<article class="property-card">
    <a class="property-image <?= $safeImage ? '' : 'property-image-empty' ?>" href="<?= e(page_url('property', ['id' => $property['id']])) ?>">
        <?php if ($safeImage): ?><img src="<?= e($safeImage) ?>" alt="<?= e($property['display_title'] ?? $property['title']) ?>" loading="lazy"><?php else: ?><span><?= e(__('property.no_image')) ?></span><?php endif; ?>
        <span class="listing-badge"><?= e($property['listing_type'] === 'rent' ? __('common.rent') : __('common.sale')) ?></span>
    </a>
    <div class="property-card-body">
        <div class="property-kicker"><span><?= e(__($typeKey)) ?></span><span><?= e($property['display_city'] ?? $property['city']) ?></span></div>
        <h3><a href="<?= e(page_url('property', ['id' => $property['id']])) ?>"><?= e($property['display_title'] ?? $property['title']) ?></a></h3>
        <p class="property-card-location"><?= e($property['address']) ?></p>
        <div class="property-card-facts"><span data-format-number="<?= e((string) $property['area']) ?>"><?= e(number_format((float) $property['area'], 0)) ?></span> m²<?php if ((int) $property['bedrooms'] > 0): ?><span><span data-format-number="<?= (int) $property['bedrooms'] ?>"><?= (int) $property['bedrooms'] ?></span> <?= e(__('common.bedrooms')) ?></span><?php endif; ?></div>
        <div class="property-card-bottom"><strong <?php if ($property['price'] !== null): ?>data-format-price="<?= (int) $property['price'] ?>"<?php endif; ?>><?= e(format_price($property['price'] === null ? null : (int) $property['price'])) ?></strong><a href="<?= e(page_url('property', ['id' => $property['id']])) ?>" aria-label="<?= e(__('property.view')) ?>">↗</a></div>
    </div>
</article>
