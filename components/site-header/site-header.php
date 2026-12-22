<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Lang;

$app = $props['app'] ?? false;
$other = Lang::current() === 'cs' ? 'en' : 'cs';
$home = url('/');
?>
<header class="site-header" data-site-header>
  <div class="site-header__inner">
    <a class="site-header__brand" href="<?= e($home) ?>" aria-label="Job Ikigai – <?= e(t('brand.tagline')) ?>">
      <?= icon('koi', 'site-header__mark') ?>
      <span class="site-header__word">Job Ikigai</span>
      <span class="site-header__sub">/ czech-this</span>
    </a>
    <button class="site-header__toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
      <span class="site-header__burger" aria-hidden="true"></span>
      <span class="visually-hidden" data-label-open="<?= e(t('nav.menu')) ?>" data-label-close="<?= e(t('nav.close')) ?>"><?= e(t('nav.menu')) ?></span>
    </button>
    <nav class="site-header__nav" id="site-nav" aria-label="<?= e(t('nav.main')) ?>" data-nav>
      <ul class="site-header__list">
        <?php if (!$app): ?>
        <li><a class="site-header__link" href="<?= e($home) ?>#funkce"><?= icon('cesty', 'site-header__icon') ?><?= e(t('nav.features')) ?></a></li>
        <li><a class="site-header__link" href="<?= e(url('/ai-radar')) ?>"<?= str_starts_with($currentPath ?? '', '/ai-radar') ? ' aria-current="page"' : '' ?>><?= icon('radar', 'site-header__icon') ?><?= e(t('nav.radar')) ?></a></li>
        <li><a class="site-header__link" href="<?= e(url('/relokace')) ?>"<?= str_starts_with($currentPath ?? '', '/relokace') ? ' aria-current="page"' : '' ?>><?= icon('relokace', 'site-header__icon') ?><?= e(t('nav.relocate')) ?></a></li>
        <li><a class="site-header__link" href="<?= e($home) ?>#profil"><?= icon('profil-verejny', 'site-header__icon') ?><?= e(t('nav.profile')) ?></a></li>
        <?php endif; ?>
        <li><a class="site-header__link" href="<?= e(url('/blog')) ?>"<?= str_starts_with($currentPath ?? '', '/blog') ? ' aria-current="page"' : '' ?>><?= icon('blog', 'site-header__icon') ?><?= e(t('nav.blog')) ?></a></li>
        <?php if (!$app): ?>
        <li><a class="site-header__link" href="<?= e($home) ?>#faq"><?= icon('contact', 'site-header__icon') ?><?= e(t('nav.faq')) ?></a></li>
        <?php endif; ?>
      </ul>
      <div class="site-header__actions">
        <a class="site-header__lang" href="<?= e($langSwitch ?? url($currentPath ?? '/', $other)) ?>" hreflang="<?= e($other) ?>" lang="<?= e($other) ?>" aria-label="<?= e(t('nav.lang')) ?>"><?= e(t('nav.lang_code')) ?></a>
        <?php if (Auth::check()): ?>
          <?php if (!$app): ?><a class="btn btn--primary btn--sm" href="<?= e(url('/app')) ?>"><?= e(t('nav.app')) ?></a><?php endif; ?>
          <form method="post" action="<?= e(url('/odhlaseni')) ?>" class="site-header__logout">
            <?= Csrf::field() ?>
            <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('nav.logout')) ?></button>
          </form>
        <?php else: ?>
          <a class="btn btn--ghost btn--sm" href="<?= e(url('/prihlaseni')) ?>"><?= e(t('nav.login')) ?></a>
          <a class="btn btn--accent btn--sm" href="<?= e(url('/registrace')) ?>"><?= e(t('nav.start')) ?></a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</header>
