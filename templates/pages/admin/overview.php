<header class="admin-head">
  <div>
    <p class="eyebrow">[ PŘEHLED ]</p>
    <h1 class="admin-head__title">Jak se Job Ikigai daří</h1>
  </div>
  <a class="btn btn--accent btn--sm" href="<?= e(url('/admin/clanky/novy')) ?>">Nový článek</a>
</header>
<div class="grid grid--4">
  <?= component('stat-tile', ['value' => number_format($stats['users'], 0, ',', ' '), 'label' => 'registrovaných uživatelů', 'icon' => 'uzivatele', 'dark' => true]) ?>
  <?= component('stat-tile', ['value' => number_format($stats['new30'], 0, ',', ' '), 'label' => 'nových za 30 dní', 'icon' => 'profil-verejny']) ?>
  <?= component('stat-tile', ['value' => number_format($stats['active7'], 0, ',', ' '), 'label' => 'aktivních za 7 dní', 'icon' => 'radar']) ?>
  <?= component('stat-tile', ['value' => $stats['published'] . ' / ' . $stats['drafts'], 'label' => 'článků zveřejněno / koncepty', 'icon' => 'blog']) ?>
</div>
<div class="admin-grid">
  <section class="panel">
    <h2 class="panel__title">Registrace za 30 dní</h2>
    <?= component('bar-chart', ['data' => array_map(static fn($r) => ['label' => $r['d'], 'n' => $r['n']], $series), 'caption' => 'Počet nových účtů po dnech (UTC). Ověřených e-mailů celkem: ' . $stats['verified'] . '.']) ?>
  </section>
  <section class="panel">
    <h2 class="panel__title">Návštěvnost</h2>
    <p class="panel__text">Statistiky návštěvnosti napojíme z tvého modulu „Statistiky návštěvnosti“.</p>
    <a class="btn btn--ghost btn--sm" href="<?= e(url('/admin/navstevnost')) ?>">Otevřít</a>
  </section>
</div>
<section class="panel">
  <h2 class="panel__title">Nové registrace</h2>
  <?php if ($recent): ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th scope="col">E-mail</th><th scope="col">Jméno</th><th scope="col">Registrace</th><th scope="col">Ověřeno</th><th scope="col">Poslední přihlášení</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $u): ?>
        <tr><td><?= e($u['email']) ?></td><td><?= e($u['name']) ?></td><td><?= e(format_date($u['created_at'], 'cs')) ?></td><td><?= $u['verified_at'] ? 'ano' : 'ne' ?></td><td><?= e(format_date($u['last_login_at'], 'cs')) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="empty">Zatím žádní uživatelé.</p><?php endif; ?>
</section>
