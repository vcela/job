<?php
$labels = ['searches' => 'Uložená hledání', 'companies' => 'Firmy s kariérním feedem', 'tracker' => 'Připomínky trackeru', 'push' => 'Odeslané push', 'digest' => 'E-mailové souhrny', 'prune' => 'Smazané staré nabídky', 'ms' => 'Doba běhu (ms)', 'skipped' => 'Přeskočeno'];
?>
<header class="admin-head"><div><p class="eyebrow">[ F3 ]</p><h1 class="admin-head__title">Zdroje a upozornění</h1></div></header>

<?php if ($fake): ?><p class="notice">Testovací režim (<code>feeds.fake</code>): zdroje se nevolají, odpovědi jsou z <code>tools/fake/feeds/</code>.</p><?php endif; ?>

<ul class="stat-row">
  <li><strong><?= number_format($counts['jobs'], 0, ',', ' ') ?></strong> nabídek v mezipaměti</li>
  <li><strong><?= $counts['searches'] ?></strong> uložených hledání</li>
  <li><strong><?= $counts['companies'] ?></strong> firem s feedem</li>
  <li><strong><?= $counts['subs'] ?></strong> zařízení s push</li>
  <li><strong><?= $counts['notifications'] ?></strong> upozornění za 7 dní</li>
</ul>

<div class="admin-grid">
  <section class="panel" id="zdroje" aria-labelledby="src-h">
    <h2 class="panel__title" id="src-h">Zdroje nabídek</h2>
    <form method="post" action="<?= e(url('/admin/zdroje')) ?>" class="entity-form">
      <?= csrf_field() ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th scope="col">Zapnuto</th><th scope="col">Zdroj</th><th scope="col">Klíč</th><th scope="col">Poslední test</th></tr></thead>
          <tbody>
          <?php foreach ($sources as $key => $s): $t = $tests[$key] ?? null; ?>
            <tr>
              <td><input type="checkbox" id="src-<?= e($key) ?>" name="enabled[]" value="<?= e($key) ?>"<?= in_array($key, $enabled, true) ? ' checked' : '' ?>></td>
              <td><label for="src-<?= e($key) ?>"><?= e($s->label()) ?></label> <a href="<?= e($s->site()) ?>" target="_blank" rel="noopener noreferrer">↗</a></td>
              <td><?= $s->configured() ? 'OK' : '<span class="notice--error-text">chybí v config.php</span>' ?></td>
              <td>
                <?php if ($t === null): ?>–
                <?php elseif ($t['error']): ?><span class="notice--error-text"><?= e($t['error']) ?></span> (<?= (int) $t['ms'] ?> ms)
                <?php else: ?>nabídek: <?= (int) $t['count'] ?>, <?= (int) $t['ms'] ?> ms<?php if ($t['sample']): ?><br><small><?= e($t['sample']) ?></small><?php endif; ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="entity-form__bar"><button class="btn btn--primary btn--sm" type="submit">Uložit</button></div>
    </form>
    <form method="post" action="<?= e(url('/admin/zdroje/test')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn--accent btn--sm" type="submit">Otestovat všechny zdroje</button>
    </form>
    <p class="panel__text">Test pošle jeden ukázkový dotaz na každý zdroj, který má klíč (i vypnutý). Adzuna a Jooble potřebují klíče v <code>config.php</code> → <code>feeds</code>.</p>
  </section>

  <section class="panel" id="ats" aria-labelledby="ats-h">
    <h2 class="panel__title" id="ats-h">Test kariérní stránky firmy</h2>
    <p class="panel__text">Podporované: <?= e(implode(', ', \App\Feeds\Ats::LABELS)) ?>. Uživatel vloží adresu kariérní stránky k firmě a aplikace si feed najde sama.</p>
    <form method="post" action="<?= e(url('/admin/zdroje/ats')) ?>" class="entity-form">
      <?= csrf_field() ?>
      <?= component('field', ['name' => 'url', 'label' => 'Adresa kariérní stránky', 'type' => 'url', 'value' => $atsTest['url'] ?? '', 'required' => true, 'attrs' => ['placeholder' => 'https://boards.greenhouse.io/firma']]) ?>
      <div class="entity-form__bar"><button class="btn btn--primary btn--sm" type="submit">Otestovat</button></div>
    </form>
    <?php if ($atsTest): ?>
      <?php if (!$atsTest['ats']): ?><p class="notice notice--error">Adresu se nepodařilo přiřadit k žádnému podporovanému systému.</p>
      <?php elseif ($atsTest['error']): ?><p class="notice notice--error"><?= e(\App\Feeds\Ats::LABELS[$atsTest['ats']]) ?> / <?= e($atsTest['slug']) ?>: <?= e($atsTest['error']) ?></p>
      <?php else: ?><p class="notice"><?= e(\App\Feeds\Ats::LABELS[$atsTest['ats']]) ?> / <?= e($atsTest['slug']) ?>: pozic: <?= (int) $atsTest['count'] ?>. <?= e(implode(' · ', $atsTest['sample'])) ?></p><?php endif; ?>
    <?php endif; ?>
    <?php if ($atsErrors): ?>
      <h3 class="panel__sub">Firmy s chybou feedu</h3>
      <ul class="mini-list"><?php foreach ($atsErrors as $c): ?><li class="mini-list__item"><span><?= e($c['name']) ?> (<?= e($c['ats']) ?>/<?= e($c['ats_slug']) ?>)</span><small><?= e($c['ats_error']) ?></small></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </section>

  <section class="panel" id="cron" aria-labelledby="cron-h">
    <h2 class="panel__title" id="cron-h">Cron</h2>
    <p class="panel__text">Poslední běh: <strong><?= e($lastRun !== '' ? $lastRun : 'zatím nikdy') ?></strong>.
      <?php if ($lastRun !== '' && strtotime($lastRun) < time() - 3 * 3600): ?><span class="notice--error-text">Cron neběží déle než 3 hodiny.</span><?php endif; ?></p>
    <?php if ($lastResult): ?>
      <ul class="mini-list"><?php foreach ($lastResult as $k => $v): ?><li class="mini-list__item"><span><?= e($labels[$k] ?? $k) ?></span><strong><?= e(is_scalar($v) ? (string) $v : json_encode($v)) ?></strong></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <p class="panel__text">Nastav na Webglobe cron <strong>každou hodinu</strong>: PHP skript <code>tools/cron.php</code>, nebo URL <code>https://czech-this.com/job/cron/…</code> s klíčem <code>cron_key</code> z <code>config.php</code><?= $cronKey ? '' : ' (zatím nevyplněný)' ?>. Postup je v DEPLOY.md.</p>
    <form method="post" action="<?= e(url('/admin/zdroje/cron')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn--ghost btn--sm" type="submit">Spustit úlohy teď</button>
    </form>
  </section>

  <section class="panel" id="push" aria-labelledby="push-h">
    <h2 class="panel__title" id="push-h">Web push (VAPID)</h2>
    <?php if ($pushReady): ?>
      <p class="panel__text">Klíče jsou vytvořené a uložené v databázi. Uživatelé si push zapínají v Aplikaci → Upozornění.</p>
      <form method="post" action="<?= e(url('/admin/zdroje/vapid')) ?>" class="entity-form">
        <?= csrf_field() ?>
        <label class="field field--check"><input type="checkbox" name="confirm" value="1"> Vytvořit nové klíče (všechna zařízení se budou muset přihlásit znovu)</label>
        <div class="entity-form__bar"><button class="btn btn--danger btn--sm" type="submit">Vytvořit nové klíče</button></div>
      </form>
    <?php else: ?>
      <p class="panel__text">Klíče ještě nejsou. Jedním kliknutím je vytvoříš; soukromý klíč zůstane jen v databázi na serveru.</p>
      <form method="post" action="<?= e(url('/admin/zdroje/vapid')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn--accent btn--sm" type="submit">Vytvořit klíče</button>
      </form>
    <?php endif; ?>
  </section>
</div>
