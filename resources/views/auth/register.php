<section class="auth-section"><div class="auth-decoration"><span>AN CƯ</span><strong>MAKE<br>ROOM FOR<br>WHAT'S NEXT</strong></div><div class="auth-card"><p class="eyebrow"><?= e(APP_NAME) ?></p><h1><?= e(__('auth.register_title')) ?></h1>
    <?php if (!empty($errors)): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <form method="post" class="stack-form"><?= csrf_field() ?>
        <label><?= e(__('auth.name')) ?><input name="name" autocomplete="name" maxlength="120" required value="<?= e(input_string('name', 120)) ?>"></label>
        <label><?= e(__('auth.email')) ?><input type="email" name="email" autocomplete="email" maxlength="190" required value="<?= e(input_string('email', 190)) ?>"></label>
        <label><?= e(__('auth.password')) ?><span class="password-field"><input type="password" name="password" autocomplete="new-password" minlength="10" required><button type="button" class="password-toggle" aria-label="<?= e(__('common.show_password')) ?>" data-password-toggle>◉</button></span></label>
        <label><?= e(__('auth.password_confirm')) ?><input type="password" name="password_confirmation" autocomplete="new-password" minlength="10" required></label>
        <button type="submit" class="button button-dark button-full"><?= e(__('auth.register_button')) ?> <span>↗</span></button>
    </form>
    <p class="auth-switch"><?= e(__('auth.have_account')) ?> <a href="<?= e(page_url('login')) ?>"><?= e(__('nav.login')) ?></a></p>
</div></section>
