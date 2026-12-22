<?php use App\Core\Csrf; ?>
<header class="admin-head">
  <div><p class="eyebrow">[ VEŘEJNÉ PROFILY ]</p><h1 class="admin-head__title">Veřejné profily <span class="admin-head__count"><?= count($profiles) ?></span></h1></div>
</header>
<p class="admin-note">Skrytý profil vrací veřejně 404, i když ho má uživatel zapnutý. Uživatel to vidí ve svém nastavení.</p>

<section class="panel admin-profiles" aria-labelledby="rep-h">
  <h2 class="panel__title" id="rep-h">Otevřená hlášení <span class="admin-head__count"><?= count($reports) ?></span></h2>
  <?php if ($reports): ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th scope="col">Profil</th><th scope="col">Důvod</th><th scope="col">Nahlášeno</th><th scope="col">Akce</th></tr></thead>
      <tbody>
      <?php foreach ($reports as $r): ?>
        <tr>
          <td><?php if ($r['nick']): ?><a href="<?= e(url('/u/' . $r['nick'])) ?>"><?= e($r['nick']) ?></a><?= $r['hidden_by_admin'] ? ' <span class="badge badge--draft">skrytý</span>' : '' ?><?php else: ?>—<?php endif; ?></td>
          <td class="admin-profiles__reason"><?= nl2br(e($r['reason'])) ?></td>
          <td><?= e(format_date($r['created_at'], 'cs')) ?></td>
          <td>
            <div class="admin-profiles__actions">
              <?php if ($r['nick'] && !$r['hidden_by_admin']): ?>
              <form method="post" action="<?= e(url('/admin/profily/' . (int) $r['user_id'] . '/skryt')) ?>"><?= Csrf::field() ?><input type="hidden" name="hide" value="1"><button class="btn btn--danger btn--sm" type="submit">Skrýt profil</button></form>
              <?php endif; ?>
              <form method="post" action="<?= e(url('/admin/profily/hlaseni/' . (int) $r['id'] . '/vyresit')) ?>"><?= Csrf::field() ?><button class="btn btn--ghost btn--sm" type="submit">Vyřízeno</button></form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <p>Žádná otevřená hlášení.</p>
  <?php endif; ?>
</section>

<section class="panel admin-profiles" aria-labelledby="prof-h">
  <h2 class="panel__title" id="prof-h">Všechny profily</h2>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th scope="col">Přezdívka</th><th scope="col">Jméno</th><th scope="col">E-mail</th><th scope="col">Stav</th><th scope="col">Indexace</th><th scope="col">Portfolio</th><th scope="col">Hlášení</th><th scope="col">Změna</th><th scope="col">Akce</th></tr></thead>
      <tbody>
      <?php foreach ($profiles as $p): ?>
        <tr>
          <td><a href="<?= e(url('/u/' . $p['nick'])) ?>"><?= e($p['nick']) ?></a></td>
          <td><?= e($p['display_name']) ?></td>
          <td><?= e($p['email']) ?></td>
          <td><?php if ($p['hidden_by_admin']): ?><span class="badge badge--draft">skrytý adminem</span><?php elseif ($p['enabled']): ?><span class="badge badge--published">veřejný</span><?php else: ?><span class="badge badge--draft">vypnutý</span><?php endif; ?></td>
          <td><?= $p['indexable'] ? 'ano' : 'ne' ?></td>
          <td><?= (int) $p['items'] ?></td>
          <td><?= (int) $p['reports'] ?></td>
          <td><?= e(format_date($p['updated_at'], 'cs')) ?></td>
          <td>
            <form method="post" action="<?= e(url('/admin/profily/' . (int) $p['user_id'] . '/skryt')) ?>"><?= Csrf::field() ?>
              <input type="hidden" name="hide" value="<?= $p['hidden_by_admin'] ? '0' : '1' ?>">
              <button class="btn btn--sm <?= $p['hidden_by_admin'] ? 'btn--ghost' : 'btn--danger' ?>" type="submit"><?= $p['hidden_by_admin'] ? 'Zobrazit' : 'Skrýt' ?><span class="visually-hidden"> <?= e($p['nick']) ?></span></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$profiles): ?><tr><td colspan="9">Zatím nikdo nemá veřejný profil.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
