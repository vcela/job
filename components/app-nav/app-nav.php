<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Lang;

$active = $props['active'] ?? '';
$other = Lang::current() === 'cs' ? 'en' : 'cs';
$groups = [
    'appnav.g_me' => [
        ['overview', '/app', 'appnav.overview', 'home'],
        ['profile', '/app/profil', 'appnav.profile', 'about'],
        ['ikigai', '/app/ikigai', 'appnav.ikigai', 'ikigai'],
        ['quizzes', '/app/dotazniky', 'appnav.quizzes', 'dotazniky'],
    ],
    'appnav.g_direction' => [
        ['paths', '/app/cesty', 'appnav.paths', 'cesty'],
        ['simulator', '/app/simulator', 'appnav.simulator', 'simulator'],
        ['goal', '/app/cil', 'appnav.goal', 'cil'],
        ['radar', '/app/muj-radar', 'appnav.radar', 'radar'],
        ['relokace', '/app/relokace', 'appnav.relocate', 'home'],
    ],
    'appnav.g_search' => [
        ['search', '/app/hledani', 'appnav.search', 'hledani'],
        ['jobs', '/app/nabidky', 'appnav.jobs', 'work'],
        ['companies', '/app/firmy', 'appnav.companies', 'firmy'],
        ['tracker', '/app/tracker', 'appnav.tracker', 'tracker'],
    ],
    'appnav.g_show' => [
        ['cv', '/app/cv', 'appnav.cv', 'cv'],
        ['aidocs', '/app/prizpusobit', 'appnav.aidocs', 'cv'],
        ['public', '/app/verejny-profil', 'appnav.public', 'profil-verejny'],
        ['notifications', '/app/upozorneni', 'appnav.notifications', 'notifikace'],
        ['account', '/app/ucet', 'appnav.account', 'uzivatele'],
    ],
];
$unread = Auth::id() ? \App\Notify\Notifications::unread((int) Auth::id()) : 0;
?>
<aside class="app-nav">
  <a class="app-nav__brand" href="<?= e(url('/app')) ?>"><?= icon('koi', 'app-nav__mark') ?><span>Job <b class="app-nav__brand-accent">Ikigai</b></span></a>
  <nav class="app-nav__nav" aria-label="<?= e(t('appnav.label')) ?>">
    <?php foreach ($groups as $group => $items): $gid = 'app-nav-' . substr(md5($group), 0, 6); ?>
    <p class="app-nav__group" id="<?= $gid ?>"><?= e(t($group)) ?></p>
    <ul class="app-nav__list" aria-labelledby="<?= $gid ?>">
      <?php foreach ($items as [$key, $href, $label, $ic]): ?>
        <li><a class="app-nav__link" href="<?= e(url($href)) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= icon($ic, 'app-nav__icon') ?><span><?= e(t($label)) ?></span><?php if ($key === 'notifications' && $unread > 0): ?><span class="app-nav__count"><?= $unread > 99 ? '99+' : $unread ?><span class="visually-hidden"> <?= e(t('notify.unread_n')) ?></span></span><?php endif; ?></a></li>
      <?php endforeach; ?>
    </ul>
    <?php endforeach; ?>
  </nav>
  <div class="app-nav__foot">
    <a class="app-nav__lang" href="<?= e(url($currentPath ?? '/app', $other)) ?>" hreflang="<?= e($other) ?>" lang="<?= e($other) ?>" aria-label="<?= e(t('nav.lang')) ?>"><?= e(t('nav.lang_code')) ?></a>
    <a class="app-nav__site" href="<?= e(url('/')) ?>"><?= e(t('appnav.web')) ?></a>
    <p class="app-nav__user"><?= e(Auth::user()['email'] ?? '') ?></p>
    <form method="post" action="<?= e(url('/odhlaseni')) ?>"><?= Csrf::field() ?><button class="btn btn--ghost btn--sm" type="submit"><?= e(t('nav.logout')) ?></button></form>
  </div>
</aside>
