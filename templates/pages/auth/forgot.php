<section class="auth-card">
  <h1 class="auth-card__title"><?= e(t('auth.forgot_title')) ?></h1>
  <p class="auth-card__lede"><?= e(t('auth.forgot_p')) ?></p>
  <form method="post" action="<?= e(url('/zapomenute-heslo')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field__label" for="email"><?= e(t('auth.email')) ?></label>
      <input class="field__input" id="email" name="email" type="email" autocomplete="email" required>
    </div>
    <button class="btn btn--accent btn--block" type="submit"><?= e(t('auth.forgot_btn')) ?></button>
  </form>
</section>
