<?php
$labels = ['signup' => 'Registrace', 'login' => 'Přihlášení', 'admin_login' => 'Přihlášení do adminu', 'email_verified' => 'Ověření e-mailu', 'article_view' => 'Přečtení článku'];
$top = max(1, ...array_map(static fn($f) => $f['n'], $funnel));
?>
<header class="admin-head">
  <div><p class="eyebrow">[ ANALYTIKA ]</p><h1 class="admin-head__title">Co lidé v Job Ikigai dělají</h1></div>
  <nav class="chips" aria-label="Období">
    <?php foreach ([7, 30, 90, 365] as $d): ?><a class="chip" href="<?= e(url('/admin/analytika')) ?>?dny=<?= $d ?>"<?= $d === $days ? ' aria-current="page"' : '' ?>><?= $d ?> dní</a><?php endforeach; ?>
  </nav>
</header>
<p class="admin-note">Data jsou pseudonymní (bez e-mailů, jmen a IP). Skupiny menší než <?= (int) $min ?> lidí se nezobrazují.</p>
<div class="admin-grid">
  <section class="panel">
    <h2 class="panel__title">Trychtýř</h2>
    <ol class="funnel">
      <?php foreach ($funnel as $f): ?>
        <li class="funnel__step"><span class="funnel__label"><?= e($f['label']) ?></span><progress class="funnel__bar" max="100" value="<?= round(100 * $f['n'] / $top) ?>" aria-hidden="true"></progress><span class="funnel__n"><?= $f['n'] >= $min || $f['n'] === 0 ? (int) $f['n'] : '< ' . $min ?></span></li>
      <?php endforeach; ?>
    </ol>
  </section>
  <section class="panel">
    <h2 class="panel__title">Nejčtenější články</h2>
    <?php if ($topArticles): ?>
      <ol class="rank"><?php foreach ($topArticles as $t): ?><li><span><?= e($t['title']) ?></span><strong><?= (int) $t['n'] ?></strong></li><?php endforeach; ?></ol>
    <?php else: ?><p class="empty">Zatím málo dat.</p><?php endif; ?>
  </section>
</div>
<section class="panel">
  <h2 class="panel__title">Události</h2>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th scope="col">Událost</th><th scope="col">Počet</th><th scope="col">Lidí</th></tr></thead>
      <tbody>
      <?php foreach ($byType as $r): ?>
        <tr><td><?= e($labels[$r['type']] ?? $r['type']) ?></td><td><?= (int) $r['n'] ?></td><td><?= $r['people'] >= $min ? (int) $r['people'] : '< ' . $min ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$byType): ?><tr><td colspan="3">Zatím žádné události.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
