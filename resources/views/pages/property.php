<?php
$property = $property ?? null;
if (!is_array($property)) {
    throw new LogicException('The property view requires a property array.');
}

$statusLabels = ['pending' => 'property.status_pending','published' => 'property.status_published','rejected' => 'property.status_rejected','archived' => 'property.status_archived'];
$image = (string) ($property['image_url'] ?? '');
$safeImage = str_starts_with(strtolower($image), 'https://') ? $image : '';
?>
<section class="page-hero page-hero-compact"><div class="container"><p class="eyebrow"><a href="<?= e(page_url('listings')) ?>"><?= e(__('property.results')) ?></a> / <?= e($property['display_city']) ?></p><h1><?= e($property['display_title']) ?></h1><p><?= e($property['address']) ?></p></div></section>
<section class="section"><div class="container detail-layout">
    <article class="detail-main">
        <div class="detail-image <?= $safeImage ? '' : 'property-image-empty' ?>"><?php if ($safeImage): ?><img src="<?= e($safeImage) ?>" alt="<?= e($property['display_title']) ?>"><?php else: ?><span><?= e(__('property.no_image')) ?></span><?php endif; ?></div>
        <div class="detail-facts"><div><span><?= e(__('common.price')) ?></span><strong <?php if ($property['price'] !== null): ?>data-format-price="<?= (int) $property['price'] ?>"<?php endif; ?>><?= e(format_price($property['price'] === null ? null : (int) $property['price'])) ?></strong></div><div><span><?= e(__('common.area')) ?></span><strong><span data-format-number="<?= e((string) $property['area']) ?>"><?= e(number_format((float) $property['area'], 0)) ?></span> m²</strong></div><div><span><?= e(__('common.bedrooms')) ?></span><strong data-format-number="<?= (int) $property['bedrooms'] ?>"><?= (int) $property['bedrooms'] ?></strong></div><div><span><?= e(__('common.bathrooms')) ?></span><strong data-format-number="<?= (int) $property['bathrooms'] ?>"><?= (int) $property['bathrooms'] ?></strong></div></div>
        <div class="detail-copy"><p class="eyebrow"><?= e(__('common.description')) ?></p><h2><?= e(__('common.details')) ?></h2><p><?= nl2br(e($property['display_description'])) ?></p><p><strong><?= e(__('common.address')) ?>:</strong> <?= e($property['address']) ?>, <?= e($property['display_city']) ?></p><p><strong><?= e(__('common.date')) ?>:</strong> <time datetime="<?= e(date_iso($property['created_at'])) ?>" data-format-date><?= e(date_label($property['created_at'])) ?></time></p>
            <?php if ($property['status'] !== 'published'): ?><span class="status-pill status-<?= e($property['status']) ?>"><?= e(__($statusLabels[$property['status']] ?? 'common.status')) ?></span><?php endif; ?>
        </div>
    </article>
    <aside class="contact-panel"><div class="owner-mini"><span class="owner-avatar"><?= e(mb_strtoupper(mb_substr($property['owner_name'],0,1))) ?></span><div><span><?= e(__('property.owner')) ?></span><strong><?= e($property['owner_name']) ?></strong></div></div>
        <?php if (current_user() && (int) current_user()['id'] === (int) $property['user_id']): ?><a class="button button-outline button-full" href="<?= e(page_url('edit-listing', ['id' => $property['id']])) ?>"><?= e(__('common.edit')) ?></a><?php endif; ?>
        <?php if ($property['status'] === 'published'): ?>
            <form method="post" action="<?= e(page_url('favorite')) ?>" class="favorite-form"><?= csrf_field() ?><input type="hidden" name="property_id" value="<?= (int) $property['id'] ?>"><input type="hidden" name="return_to" value="<?= e(page_url('property',['id'=>$property['id']])) ?>"><button class="button button-outline button-full" type="submit"><?= e($property['is_favorite'] ? __('common.remove') : __('common.save')) ?> <span aria-hidden="true"><?= $property['is_favorite'] ? '♥' : '♡' ?></span></button></form>
            <h2><?= e(__('property.contact')) ?></h2><form method="post" action="<?= e(page_url('inquiry')) ?>" class="stack-form"><?= csrf_field() ?><input type="hidden" name="property_id" value="<?= (int) $property['id'] ?>">
                <label><?= e(__('inquiry.name')) ?><input name="name" required maxlength="120" value="<?= e(current_user()['name'] ?? '') ?>"></label>
                <label><?= e(__('inquiry.email')) ?><input type="email" name="email" required maxlength="190" value="<?= e(current_user()['email'] ?? '') ?>"></label>
                <label><?= e(__('inquiry.phone')) ?><input type="tel" name="phone" required maxlength="30"></label>
                <label><?= e(__('inquiry.message')) ?><textarea name="message" rows="4" required maxlength="3000"></textarea></label>
                <button class="button button-dark button-full" type="submit"><?= e(__('property.contact')) ?> <span>↗</span></button>
            </form>
        <?php endif; ?>
    </aside>
</div></section>
