<?php $labels = ['draft' => 'Koncept', 'scheduled' => 'Naplánováno', 'published' => 'Zveřejněno']; ?>
<header class="admin-head">
  <div><p class="eyebrow">[ ČLÁNKY ]</p><h1 class="admin-head__title">Články</h1></div>
  <div class="admin-head__actions">
    <?php if (glob(ROOT . '/content/blog/*.json')): ?>
    <form method="post" action="<?= e(url('/admin/clanky/import')) ?>"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Zveřejnit připravené články</button></form>
    <?php endif; ?>
    <a class="btn btn--accent btn--sm" href="<?= e(url('/admin/clanky/novy')) ?>">Nový článek</a>
  </div>
</header>
<nav class="chips" aria-label="Filtr stavu">
  <a class="chip" href="<?= e(url('/admin/clanky')) ?>"<?= $status === null ? ' aria-current="page"' : '' ?>>Vše</a>
  <?php foreach ($labels as $k => $l): ?><a class="chip" href="<?= e(url('/admin/clanky')) ?>?stav=<?= e($k) ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?>
</nav>
<section class="panel">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th scope="col">Titulek</th><th scope="col">Jazyk</th><th scope="col">Kategorie</th><th scope="col">Stav</th><th scope="col">Zveřejnění</th><th scope="col"><span class="visually-hidden">Akce</span></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $a): ?>
        <tr>
          <td><a href="<?= e(url('/admin/clanky/' . $a['id'])) ?>"><?= e($a['title']) ?></a></td>
          <td><?= e(strtoupper($a['lang'])) ?></td>
          <td><?= e($a['category_cs'] ?? '') ?></td>
          <td><span class="badge badge--<?= e($a['status']) ?>"><?= e($labels[$a['status']]) ?></span></td>
          <td><?= e(format_date($a['published_at'], 'cs')) ?></td>
          <td><?php if ($a['status'] !== 'draft'): ?><a href="<?= e(url('/blog/' . $a['slug'], $a['lang'])) ?>" target="_blank" rel="noopener">Zobrazit<span class="visually-hidden"> článek <?= e($a['title']) ?></span></a><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6">Zatím žádné články.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
