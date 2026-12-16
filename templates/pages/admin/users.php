<header class="admin-head">
  <div><p class="eyebrow">[ UŽIVATELÉ ]</p><h1 class="admin-head__title">Uživatelé <span class="admin-head__count"><?= (int) $total ?></span></h1></div>
  <form class="admin-search" method="get" action="<?= e(url('/admin/uzivatele')) ?>" role="search">
    <label class="visually-hidden" for="q">Hledat e-mail nebo jméno</label>
    <input class="field__input" id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Hledat e-mail nebo jméno">
    <button class="btn btn--ghost btn--sm" type="submit">Hledat</button>
  </form>
</header>
<p class="admin-note">Jazyk rozhraní: <?php foreach ($byLocale as $i => $l): ?><?= $i ? ', ' : '' ?><?= e(strtoupper($l['locale'])) ?> <?= (int) $l['n'] ?><?php endforeach; ?></p>
<section class="panel">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th scope="col">E-mail</th><th scope="col">Jméno</th><th scope="col">Role</th><th scope="col">Jazyk</th><th scope="col">Registrace</th><th scope="col">Ověřeno</th><th scope="col">Poslední přihlášení</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $u): ?>
        <tr><td><?= e($u['email']) ?></td><td><?= e($u['name']) ?></td><td><?= e($u['role']) ?></td><td><?= e(strtoupper($u['locale'])) ?></td><td><?= e(format_date($u['created_at'], 'cs')) ?></td><td><?= $u['verified_at'] ? 'ano' : 'ne' ?></td><td><?= e(format_date($u['last_login_at'], 'cs')) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7">Nic nenalezeno.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?= component('pagination', ['page' => $page, 'pages' => $pages, 'base' => '/admin/uzivatele']) ?>
