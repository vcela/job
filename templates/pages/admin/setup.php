<section class="auth-card">
  <p class="eyebrow">[ INSTALACE ]</p>
  <h1 class="auth-card__title">První administrátor</h1>
  <?php if ($ran): ?><p class="notice">Databáze připravena: <?= e(implode(', ', $ran)) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="flash__item flash__item--error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <?php if (empty($dbFailed)): ?>
  <form method="post" action="<?= e(url('/admin/setup')) ?>?token=<?= e(rawurlencode($token)) ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="field"><label class="field__label" for="email">E-mail</label><input class="field__input" id="email" name="email" type="email" autocomplete="username" required></div>
    <div class="field"><label class="field__label" for="name">Jméno</label><input class="field__input" id="name" name="name" autocomplete="name"></div>
    <div class="field"><label class="field__label" for="password">Heslo (aspoň 12 znaků)</label><input class="field__input" id="password" name="password" type="password" minlength="12" autocomplete="new-password" required></div>
    <button class="btn btn--accent btn--block" type="submit">Vytvořit administrátora</button>
  </form>
  <?php else: ?>
  <p>Zkontroluj přístup k databázi v <code>config.php</code> (host, název, uživatel, heslo) a stránku obnov.</p>
  <?php endif; ?>
</section>
