<section class="auth-card">
  <h1 class="auth-card__title"><?= e(t('auth.register_title')) ?></h1>
  <p class="auth-card__lede"><?= e(t('auth.register_p')) ?></p>
  <form method="post" action="<?= e(url('/registrace')) ?>" class="form" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label class="field__label" for="email"><?= e(t('auth.email')) ?></label>
      <input class="field__input" id="email" name="email" type="email" autocomplete="email" required value="<?= old('email') ?>">
    </div>
    <div class="field">
      <label class="field__label" for="name"><?= e(t('auth.name')) ?></label>
      <input class="field__input" id="name" name="name" type="text" autocomplete="given-name" aria-describedby="name-hint" value="<?= old('name') ?>">
      <p class="field__hint" id="name-hint"><?= e(t('auth.name_hint')) ?></p>
    </div>
    <div class="field">
      <label class="field__label" for="password"><?= e(t('auth.password')) ?></label>
      <input class="field__input" id="password" name="password" type="password" autocomplete="new-password" minlength="10" required aria-describedby="pw-hint">
      <p class="field__hint" id="pw-hint"><?= e(t('auth.password_hint')) ?></p>
    </div>
    <div class="field field--hp" aria-hidden="true">
      <label for="website">Web</label>
      <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
    </div>
    <div class="field field--check">
      <input id="terms" name="terms" type="checkbox" value="1" required>
      <label for="terms"><?= t('auth.terms', ['terms' => e(url('/podminky')), 'privacy' => e(url('/soukromi'))]) ?></label>
    </div>
    <button class="btn btn--accent btn--block" type="submit"><?= e(t('auth.register_btn')) ?></button>
  </form>
  <?= component('google-button', ['label' => t('account.google_register'), 'note' => t('auth.terms_google', ['terms' => e(url('/podminky')), 'privacy' => e(url('/soukromi'))])]) ?>
  <p class="auth-card__alt"><?= e(t('auth.have_account')) ?> <a href="<?= e(url('/prihlaseni')) ?>"><?= e(t('nav.login')) ?></a></p>
</section>
