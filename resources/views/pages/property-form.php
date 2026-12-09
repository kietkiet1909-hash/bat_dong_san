<?php
$title = $title ?? __('property.create');
$property = isset($property) && is_array($property) ? $property : [];
?>
<section class="page-hero page-hero-compact"><div class="container"><p class="eyebrow"><?= e(__('nav.sell')) ?></p><h1><?= e($title) ?></h1><p><?= e(__('form.property_saved')) ?></p></div></section>
<section class="section"><div class="container narrow-container"><form method="post" class="form-card stack-form"><?= csrf_field() ?>
    <?php if (!empty($errors)): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <label><?= e(__('property.title')) ?><input name="title" required maxlength="180" value="<?= e($property['title'] ?? '') ?>"></label>
    <label><?= e(__('common.description')) ?><textarea name="description" rows="7" required maxlength="10000"><?= e($property['description'] ?? '') ?></textarea></label>
    <div class="form-two"><label><?= e(__('common.type')) ?><select name="listing_type" required><option value="sale" <?= ($property['listing_type'] ?? '') === 'sale' ? 'selected' : '' ?>><?= e(__('common.sale')) ?></option><option value="rent" <?= ($property['listing_type'] ?? '') === 'rent' ? 'selected' : '' ?>><?= e(__('common.rent')) ?></option></select></label>
        <label><?= e(__('common.type')) ?><select name="property_type" required><?php foreach (['apartment','house','land','villa','commercial'] as $kind): ?><option value="<?= e($kind) ?>" <?= ($property['property_type'] ?? 'apartment') === $kind ? 'selected' : '' ?>><?= e(__('property.type_' . $kind)) ?></option><?php endforeach; ?></select></label></div>
    <div class="form-two"><label><?= e(__('common.price')) ?> (VND)<input name="price" type="number" min="0" step="1000000" value="<?= e($property['price'] ?? '') ?>" placeholder="<?= e(__('property.contact_for_price')) ?>"></label><label><?= e(__('common.area')) ?> (m²)<input name="area" type="number" min="1" max="1000000" step="0.01" required value="<?= e($property['area'] ?? '') ?>"></label></div>
    <div class="form-two"><label><?= e(__('common.bedrooms')) ?><input name="bedrooms" type="number" min="0" max="50" value="<?= e($property['bedrooms'] ?? 0) ?>"></label><label><?= e(__('common.bathrooms')) ?><input name="bathrooms" type="number" min="0" max="50" value="<?= e($property['bathrooms'] ?? 0) ?>"></label></div>
    <label><?= e(__('common.address')) ?><input name="address" required maxlength="255" value="<?= e($property['address'] ?? '') ?>"></label>
    <label><?= e(__('common.city')) ?><input name="city" required maxlength="100" value="<?= e($property['city'] ?? '') ?>"></label>
    <label><?= e(__('property.image_url')) ?><input name="image_url" type="url" maxlength="500" placeholder="https://..." value="<?= e($property['image_url'] ?? '') ?>"></label>
    <div class="form-actions"><a class="button button-outline" href="<?= e(page_url('my-listings')) ?>"><?= e(__('common.cancel')) ?></a><button type="submit" class="button button-dark"><?= e(__('common.submit')) ?> <span>↗</span></button></div>
</form></div></section>
