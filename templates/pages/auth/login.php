<section class="auth-card">
  <?php if ($admin): ?><p class="eyebrow"><?= icon('ikigai', 'eyebrow__icon') ?>[ Job Ikigai · ADMIN ]</p><?php endif; ?>
  <h1 class="auth-card__title"><?= e($admin ? 'Administrace' : t('auth.login_title')) ?></h1>
  <form method="post" action="<?= e($admin ? url('/admin/prihlaseni') : url('/prihlaseni')) ?>" class="form">
    <?= csrf_field() ?>
    <?php if (!$admin && $next !== ''): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
    <div class="field">
      <label class="field__label" for="email"><?= e(t('auth.email')) ?></label>
      <input class="field__input" id="email" name="email" type="email" autocomplete="username" required value="<?= old('email') ?>">
    </div>
    <div class="field">
      <label class="field__label" for="password"><?= e(t('auth.password')) ?></label>
      <input class="field__input" id="password" name="password" type="password" autocomplete="current-password" required>
    </div>
    <button class="btn btn--accent btn--block" type="submit"><?= e(t('auth.login_btn')) ?></button>
  </form>
  <?php if (!$admin): ?>
    <?= component('google-button', []) ?>
    <p class="auth-card__alt"><a href="<?= e(url('/zapomenute-heslo')) ?>"><?= e(t('auth.forgot_link')) ?></a></p>
    <p class="auth-card__alt"><?= e(t('auth.no_account')) ?> <a href="<?= e(url('/registrace')) ?>"><?= e(t('nav.start')) ?></a></p>
  <?php endif; ?>
</section>
