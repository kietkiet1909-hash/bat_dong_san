<section class="hero">
    <div class="hero-orb hero-orb-one"></div><div class="hero-orb hero-orb-two"></div>
    <div class="container hero-content">
        <p class="eyebrow"><span class="eyebrow-mark"></span><?= e(__('hero.eyebrow')) ?></p>
        <h1><?= e(__('hero.title')) ?></h1>
        <p class="hero-copy"><?= e(__('hero.subtitle')) ?></p>
        <form class="hero-search" method="get" action="<?= e(url('index.php')) ?>">
            <input type="hidden" name="page" value="listings">
            <label class="sr-only" for="hero-q"><?= e(__('hero.search')) ?></label>
            <span class="search-icon" aria-hidden="true">⌕</span>
            <input id="hero-q" type="search" name="q" placeholder="<?= e(__('hero.search')) ?>" maxlength="100">
            <button type="submit" class="button button-dark"><?= e(__('hero.cta')) ?><span aria-hidden="true">↗</span></button>
        </form>
        <div class="hero-footnote"><span class="hero-dot"></span><?= e(__('home.step3_text')) ?></div>
    </div>
    <div class="hero-stamp" aria-hidden="true"><span>AN CƯ</span><strong>HOME<br>BEGINS</strong><span>EST. 2025</span></div>
</section>
<section class="section section-featured">
    <div class="container">
        <div class="section-heading"><div><p class="eyebrow"><?= e(__('property.results')) ?></p><h2><?= e(__('home.featured')) ?></h2><p><?= e(__('home.featured_intro')) ?></p></div><a class="text-link" href="<?= e(page_url('listings')) ?>"><?= e(__('hero.cta')) ?> <span>↗</span></a></div>
        <?php if ($properties): ?><div class="property-grid"><?php foreach ($properties as $property): ?><?php require APP_ROOT . '/resources/views/components/property-card.php'; ?><?php endforeach; ?></div>
        <?php else: ?><div class="empty-state"><span class="empty-icon">⌂</span><h3><?= e(__('common.empty')) ?></h3><p><?= e(__('home.featured_intro')) ?></p><a class="button button-outline" href="<?= e(page_url('listings')) ?>"><?= e(__('hero.cta')) ?></a></div><?php endif; ?>
    </div>
</section>
<section class="section process-section">
    <div class="container">
        <div class="section-heading"><div><p class="eyebrow">AN CƯ REALTY</p><h2><?= e(__('home.how')) ?></h2></div></div>
        <div class="process-grid">
            <?php foreach ([1,2,3] as $step): ?><article class="process-card"><span class="process-number">0<?= $step ?></span><h3><?= e(__('home.step' . $step)) ?></h3><p><?= e(__('home.step' . $step . '_text')) ?></p></article><?php endforeach; ?>
        </div>
    </div>
</section>
