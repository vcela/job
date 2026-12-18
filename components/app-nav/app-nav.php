<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Lang;

$active = $props['active'] ?? '';
$other = Lang::current() === 'cs' ? 'en' : 'cs';
$items = [
    ['overview', '/app', 'appnav.overview', 'home'],
    ['profile', '/app/profil', 'appnav.profile', 'about'],
    ['ikigai', '/app/ikigai', 'appnav.ikigai', 'ikigai'],
    ['quizzes', '/app/dotazniky', 'appnav.quizzes', 'dotazniky'],
    ['paths', '/app/cesty', 'appnav.paths', 'cesty'],
    ['goal', '/app/cil', 'appnav.goal', 'cil'],
    ['search', '/app/hledani', 'appnav.search', 'hledani'],
    ['jobs', '/app/nabidky', 'appnav.jobs', 'work'],
    ['companies', '/app/firmy', 'appnav.companies', 'firmy'],
    ['tracker', '/app/tracker', 'appnav.tracker', 'tracker'],
    ['cv', '/app/cv', 'appnav.cv', 'cv'],
    ['notifications', '/app/upozorneni', 'appnav.notifications', 'notifikace'],
    ['radar', '/app/muj-radar', 'appnav.radar', 'radar'],
];
$unread = Auth::id() ? \App\Notify\Notifications::unread((int) Auth::id()) : 0;
$soon = [
    ['appnav.simulator', 'simulator'],
];
?>
<aside class="app-nav">
  <a class="app-nav__brand" href="<?= e(url('/app')) ?>"><?= icon('ikigai', 'app-nav__mark') ?><span>JOB</span></a>
  <nav class="app-nav__nav" aria-label="<?= e(t('appnav.label')) ?>">
    <ul class="app-nav__list">
      <?php foreach ($items as [$key, $href, $label, $ic]): ?>
        <li><a class="app-nav__link" href="<?= e(url($href)) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= icon($ic, 'app-nav__icon') ?><span><?= e(t($label)) ?></span><?php if ($key === 'notifications' && $unread > 0): ?><span class="app-nav__count"><?= $unread > 99 ? '99+' : $unread ?><span class="visually-hidden"> <?= e(t('notify.unread_n')) ?></span></span><?php endif; ?></a></li>
      <?php endforeach; ?>
    </ul>
    <p class="app-nav__group" id="app-nav-soon"><?= e(t('appnav.soon_group')) ?></p>
    <ul class="app-nav__list app-nav__list--soon" aria-labelledby="app-nav-soon">
      <?php foreach ($soon as [$label, $ic]): ?>
        <li class="app-nav__soon"><?= icon($ic, 'app-nav__icon') ?><span><?= e(t($label)) ?></span><span class="app-nav__tag"><?= e(t('appnav.soon')) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </nav>
  <div class="app-nav__foot">
    <a class="app-nav__lang" href="<?= e(url($currentPath ?? '/app', $other)) ?>" hreflang="<?= e($other) ?>" lang="<?= e($other) ?>" aria-label="<?= e(t('nav.lang')) ?>"><?= e(t('nav.lang_code')) ?></a>
    <a class="app-nav__site" href="<?= e(url('/')) ?>"><?= e(t('appnav.web')) ?></a>
    <p class="app-nav__user"><?= e(Auth::user()['email'] ?? '') ?></p>
    <form method="post" action="<?= e(url('/odhlaseni')) ?>"><?= Csrf::field() ?><button class="btn btn--ghost btn--sm" type="submit"><?= e(t('nav.logout')) ?></button></form>
  </div>
</aside>
