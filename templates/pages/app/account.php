<?php
$hasPassword = (int) $acct['password_set'] === 1;
$identity = static function () use ($hasPassword, $acct): string {
    static $i = 0;
    $i++;
    if ($hasPassword) {
        return '<div class="field"><label class="field__label" for="pw-' . $i . '">' . e(t('account.current_password')) . '</label>'
            . '<input class="field__input" id="pw-' . $i . '" name="password" type="password" autocomplete="current-password" required></div>';
    }
    return '<div class="field"><label class="field__label" for="em-' . $i . '">' . e(t('account.confirm_email', ['email' => $acct['email']])) . '</label>'
        . '<input class="field__input" id="em-' . $i . '" name="confirm_email" type="email" autocomplete="off" required></div>';
};
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('uzivatele', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('account.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('account.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('account.lede', ['email' => $acct['email']])) ?></p>
</header>

<div class="account">
  <section class="panel account__panel" id="s-2fa" aria-labelledby="h-2fa">
    <h2 class="panel__title" id="h-2fa"><?= e(t('account.2fa_title')) ?></h2>
    <?php if ($acct['totp_enabled_at'] !== null): ?>
      <p class="account__status account__status--on"><?= e(t('account.2fa_is_on', ['date' => format_date($acct['totp_enabled_at'])])) ?></p>
      <?php if ($codes): ?>
        <div class="account__codes" role="status">
          <p class="panel__text"><strong><?= e(t('account.codes_once')) ?></strong></p>
          <ul class="account__code-list">
            <?php foreach ($codes as $c): ?><li><code><?= e($c) ?></code></li><?php endforeach; ?>
          </ul>
        </div>
      <?php else: ?>
        <p class="panel__text"><?= e(t('account.codes_left', ['n' => $recoveryLeft])) ?></p>
      <?php endif; ?>
      <details class="account__more">
        <summary><?= e(t('account.codes_new')) ?></summary>
        <form method="post" action="<?= e(url('/app/ucet/2fa/kody')) ?>" class="form">
          <?= csrf_field() ?>
          <?= $identity() ?>
          <button class="btn btn--ghost" type="submit"><?= e(t('account.codes_new_btn')) ?></button>
        </form>
      </details>
      <details class="account__more">
        <summary><?= e(t('account.2fa_disable')) ?></summary>
        <form method="post" action="<?= e(url('/app/ucet/2fa/vypnout')) ?>" class="form">
          <?= csrf_field() ?>
          <?= $identity() ?>
          <div class="field">
            <label class="field__label" for="off-code"><?= e(t('account.2fa_code')) ?></label>
            <input class="field__input field__input--code" id="off-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required>
          </div>
          <button class="btn btn--danger" type="submit"><?= e(t('account.2fa_disable_btn')) ?></button>
        </form>
      </details>
    <?php elseif ($setup): ?>
      <ol class="account__steps">
        <li><?= e(t('account.2fa_step1')) ?></li>
        <li><?= e(t('account.2fa_step2')) ?></li>
        <li><?= e(t('account.2fa_step3')) ?></li>
      </ol>
      <div class="account__qr">
        <?= \App\Core\Qr::svg($setup['uri'], t('account.2fa_qr_label'), 'qr account__qr-code') ?>
        <p class="panel__text"><?= e(t('account.2fa_manual')) ?><br><code class="account__secret"><?= e(trim(chunk_split($setup['secret'], 4, ' '))) ?></code></p>
      </div>
      <form method="post" action="<?= e(url('/app/ucet/2fa/zapnout')) ?>" class="form account__inline">
        <?= csrf_field() ?>
        <div class="field">
          <label class="field__label" for="on-code"><?= e(t('account.2fa_code')) ?></label>
          <input class="field__input field__input--code" id="on-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required>
        </div>
        <button class="btn btn--accent" type="submit"><?= e(t('account.2fa_enable_btn')) ?></button>
      </form>
    <?php else: ?>
      <p class="panel__text"><?= e(t('account.2fa_why')) ?></p>
      <a class="btn btn--accent" href="<?= e(url('/app/ucet') . '?2fa=nastavit#s-2fa') ?>"><?= e(t('account.2fa_start')) ?></a>
    <?php endif; ?>
  </section>

  <section class="panel account__panel" id="s-password" aria-labelledby="h-password">
    <h2 class="panel__title" id="h-password"><?= e(t($hasPassword ? 'account.password_title' : 'account.password_set_title')) ?></h2>
    <?php if (!$hasPassword): ?><p class="panel__text"><?= e(t('account.password_set_p')) ?></p><?php endif; ?>
    <form method="post" action="<?= e(url('/app/ucet/heslo')) ?>" class="form">
      <?= csrf_field() ?>
      <?php if ($hasPassword): ?><?= $identity() ?><?php endif; ?>
      <div class="field">
        <label class="field__label" for="new-pw"><?= e(t('account.new_password')) ?></label>
        <input class="field__input" id="new-pw" name="new_password" type="password" autocomplete="new-password" minlength="10" required aria-describedby="new-pw-hint">
        <p class="field__hint" id="new-pw-hint"><?= e(t('auth.password_hint')) ?></p>
      </div>
      <button class="btn btn--primary" type="submit"><?= e(t('account.password_btn')) ?></button>
    </form>
  </section>

  <?php if ($googleEnabled || $acct['google_sub'] !== null): ?>
  <section class="panel account__panel" id="s-google" aria-labelledby="h-google">
    <h2 class="panel__title" id="h-google"><?= e(t('account.google_title')) ?></h2>
    <?php if ($acct['google_sub'] !== null): ?>
      <p class="account__status account__status--on"><?= e(t('account.google_is_linked')) ?></p>
      <?php if ($hasPassword): ?>
      <form method="post" action="<?= e(url('/app/ucet/google/odpojit')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn--ghost" type="submit"><?= e(t('account.google_unlink')) ?></button>
      </form>
      <?php else: ?><p class="panel__text"><?= e(t('account.google_need_password')) ?></p><?php endif; ?>
    <?php else: ?>
      <p class="panel__text"><?= e(t('account.google_p')) ?></p>
      <a class="btn btn--ghost" href="<?= e(url('/prihlaseni/google')) ?>"><?= e(t('account.google_link')) ?></a>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <section class="panel account__panel" id="s-data" aria-labelledby="h-data">
    <h2 class="panel__title" id="h-data"><?= e(t('account.export_title')) ?></h2>
    <p class="panel__text"><?= e(t('account.export_p')) ?></p>
    <a class="btn btn--ghost" href="<?= e(url('/app/ucet/export')) ?>" download><?= e(t('account.export_btn')) ?></a>
  </section>

  <section class="panel account__panel account__panel--danger" id="s-delete" aria-labelledby="h-delete">
    <h2 class="panel__title" id="h-delete"><?= e(t('account.delete_title')) ?></h2>
    <?php if ($lastAdmin): ?>
      <p class="panel__text"><?= e(t('account.delete_last_admin')) ?></p>
    <?php else: ?>
      <p class="panel__text"><?= e(t('account.delete_p')) ?></p>
      <details class="account__more">
        <summary><?= e(t('account.delete_open')) ?></summary>
        <form method="post" action="<?= e(url('/app/ucet/smazat')) ?>" class="form">
          <?= csrf_field() ?>
          <?= $identity() ?>
          <div class="field field--check">
            <input id="really" name="really" type="checkbox" value="1" required>
            <label for="really"><?= e(t('account.delete_confirm')) ?></label>
          </div>
          <button class="btn btn--danger" type="submit"><?= e(t('account.delete_btn')) ?></button>
        </form>
      </details>
    <?php endif; ?>
  </section>
</div>
