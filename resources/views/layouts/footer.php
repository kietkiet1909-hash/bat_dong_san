</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <a class="brand brand-footer" href="<?= e(page_url('home')) ?>"><img src="<?= e(url('public/assets/images/ancu-mark.svg')) ?>" alt="" width="34" height="34"><span>An Cư<span class="brand-light"> Realty</span></span></a>
        <p><?= e(__('footer.tagline')) ?></p>
        <div class="footer-meta"><span>© <?= date('Y') ?> An Cư Realty. <?= e(__('footer.rights')) ?></span><span>Việt Nam · <?= e(getAvailableLanguages()[getCurrentLanguage()]) ?></span></div>
    </div>
</footer>
</body>
</html>
