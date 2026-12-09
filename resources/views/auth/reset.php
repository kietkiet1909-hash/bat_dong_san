<?php
$resetToken = isset($token) && is_string($token) ? $token : '';
?>
<section class="auth-section auth-section-simple"><div class="auth-card"><p class="eyebrow"><?= e(APP_NAME) ?></p><h1><?= e(__('auth.reset_title')) ?></h1>
    <?php if (!empty($errors)): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <form method="post" class="stack-form"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($resetToken) ?>"><label><?= e(__('auth.password')) ?><input type="password" name="password" autocomplete="new-password" minlength="10" required></label><label><?= e(__('auth.password_confirm')) ?><input type="password" name="password_confirmation" autocomplete="new-password" minlength="10" required></label><button class="button button-dark button-full" type="submit"><?= e(__('auth.reset_title')) ?></button></form>
</div></section>
