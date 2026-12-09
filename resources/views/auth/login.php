<section class="auth-section"><div class="auth-decoration"><span>AN CƯ</span><strong>YOUR<br>PLACE<br>TO BEGIN</strong></div><div class="auth-card"><p class="eyebrow"><?= e(APP_NAME) ?></p><h1><?= e(__('auth.login_title')) ?></h1>
    <form method="post" class="stack-form"><?= csrf_field() ?>
        <label><?= e(__('auth.email')) ?><input type="email" name="email" autocomplete="email" maxlength="190" required autofocus></label>
        <label><?= e(__('auth.password')) ?><span class="password-field"><input type="password" name="password" autocomplete="current-password" required><button type="button" class="password-toggle" aria-label="<?= e(__('common.show_password')) ?>" data-password-toggle>◉</button></span></label>
        <div class="form-meta"><a href="<?= e(page_url('forgot')) ?>"><?= e(__('auth.forgot')) ?></a></div>
        <button type="submit" class="button button-dark button-full"><?= e(__('auth.login_button')) ?> <span>↗</span></button>
    </form>
    <p class="auth-switch"><?= e(__('auth.no_account')) ?> <a href="<?= e(page_url('register')) ?>"><?= e(__('nav.register')) ?></a></p>
</div></section>
