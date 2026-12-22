<section class="auth-card">
  <p class="eyebrow"><?= icon('koi', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('account.2fa_short'))) ?> ]</p>
  <h1 class="auth-card__title"><?= e(t('account.2fa_login_title')) ?></h1>
  <p class="auth-card__lede"><?= e(t('account.2fa_login_p')) ?></p>
  <form method="post" action="<?= e(url('/prihlaseni/overeni')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="field">
      <label class="field__label" for="code"><?= e(t('account.2fa_code')) ?></label>
      <input class="field__input field__input--code" id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="14" required autofocus aria-describedby="code-hint">
      <p class="field__hint" id="code-hint"><?= e(t('account.2fa_login_hint')) ?></p>
    </div>
    <button class="btn btn--accent btn--block" type="submit"><?= e(t('account.2fa_verify')) ?></button>
  </form>
  <p class="auth-card__alt"><a href="<?= e(url('/prihlaseni')) ?>"><?= e(t('account.2fa_back')) ?></a></p>
</section>
