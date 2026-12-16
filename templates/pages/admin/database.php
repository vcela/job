<header class="admin-head"><div><p class="eyebrow">[ DATABÁZE ]</p><h1 class="admin-head__title">Migrace databáze</h1></div></header>
<section class="panel">
  <?php if ($pending): ?>
    <p class="panel__text">Čeká na provedení: <?= e(implode(', ', $pending)) ?></p>
    <form method="post"><?= csrf_field() ?><button class="btn btn--accent btn--sm" type="submit">Provést migrace</button></form>
  <?php else: ?>
    <p class="panel__text">Databáze je aktuální.</p>
  <?php endif; ?>
</section>
