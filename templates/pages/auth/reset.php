<section class="auth-card">
  <h1 class="auth-card__title"><?= e(t('auth.reset_title')) ?></h1>
  <form method="post" action="<?= e(url('/nove-heslo/' . $token)) ?>" class="form">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field__label" for="password"><?= e(t('auth.password')) ?></label>
      <input class="field__input" id="password" name="password" type="password" autocomplete="new-password" minlength="10" required aria-describedby="pw-hint">
      <p class="field__hint" id="pw-hint"><?= e(t('auth.password_hint')) ?></p>
    </div>
    <button class="btn btn--accent btn--block" type="submit"><?= e(t('auth.reset_btn')) ?></button>
  </form>
</section>
