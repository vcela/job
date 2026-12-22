<?php
use App\Core\Auth;
use App\Core\Csrf;

$active = $props['active'] ?? '';
$items = [
    ['overview', '/admin', 'Přehled', 'home'],
    ['traffic', '/admin/navstevnost', 'Návštěvnost', 'statistiky'],
    ['users', '/admin/uzivatele', 'Uživatelé', 'uzivatele'],
    ['profiles', '/admin/profily', 'Veřejné profily', 'profil-verejny'],
    ['analytics', '/admin/analytika', 'Analytika', 'radar'],
    ['articles', '/admin/clanky', 'Články', 'blog'],
    ['ai', '/admin/ai', 'AI a náklady', 'cv'],
    ['feeds', '/admin/zdroje', 'Zdroje a upozornění', 'notifikace'],
    ['database', '/admin/databaze', 'Databáze', 'tracker'],
];
?>
<aside class="admin-nav" data-admin-nav>
  <a class="admin-nav__brand" href="<?= e(url('/admin')) ?>"><?= icon('koi', 'admin-nav__mark') ?><span>Job Ikigai <small>admin</small></span></a>
  <nav aria-label="Administrace">
    <ul class="admin-nav__list">
      <?php foreach ($items as [$key, $href, $label, $ic]): ?>
        <li><a class="admin-nav__link" href="<?= e(url($href)) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= icon($ic, 'admin-nav__icon') ?><span><?= e($label) ?></span></a></li>
      <?php endforeach; ?>
    </ul>
  </nav>
  <div class="admin-nav__foot">
    <a class="admin-nav__site" href="<?= e(url('/')) ?>">Zobrazit web <span aria-hidden="true">↗</span></a>
    <p class="admin-nav__user"><?= e(Auth::user()['email'] ?? '') ?></p>
    <form method="post" action="<?= e(url('/odhlaseni')) ?>"><?= Csrf::field() ?><button class="btn btn--ghost btn--sm" type="submit">Odhlásit</button></form>
  </div>
</aside>
