<?php
$usd = static fn($v): string => '$' . number_format((float) $v, (float) $v > 0 && (float) $v < 1 ? 4 : 2, ',', ' ');
$budget = (float) $settings['monthly_budget'];
$pct = $budget > 0 ? min(100, (int) round($spend / $budget * 100)) : 100;
?>
<header class="admin-head"><div><p class="eyebrow">[ AI ]</p><h1 class="admin-head__title">AI a náklady</h1></div></header>

<div class="admin-grid">
  <section class="panel" aria-labelledby="ai-month">
    <h2 class="panel__title" id="ai-month">Tento měsíc</h2>
    <p class="ai-spend"><strong><?= e($usd($spend)) ?></strong> z rozpočtu <?= e($usd($budget)) ?></p>
    <div class="meter">
      <progress class="meter__bar" max="100" value="<?= $pct ?>" aria-labelledby="ai-month-l"></progress>
      <span class="meter__label" id="ai-month-l">Vyčerpáno <?= $pct ?> %. Po dosažení rozpočtu se AI funkce do konce měsíce vypnou.</span>
    </div>
    <?php if (\App\Ai\OpenAi::fake()): ?>
      <p class="notice">Testovací režim (<code>openai.fake</code>): AI se nevolá, odpovědi jsou ukázkové.</p>
    <?php elseif (!$hasKey): ?>
      <p class="notice notice--error">V <code>config.php</code> chybí <code>openai.api_key</code>. AI funkce jsou do té doby pro uživatele nedostupné.</p>
    <?php else: ?>
      <p class="panel__text">Klíč OpenAI je nastavený v <code>config.php</code>.</p>
    <?php endif; ?>
    <?php if ($byFeature): ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th scope="col">Funkce</th><th scope="col">Volání</th><th scope="col">Chyby</th><th scope="col">Tokeny vstup / výstup</th><th scope="col">Cena</th></tr></thead>
        <tbody>
          <?php foreach ($byFeature as $r): ?>
          <tr><td><?= e(['cv_import' => 'Import CV', 'own_ideas' => 'Nápady na projekt', 'cv_tailor' => 'CV na míru', 'cover_letter' => 'Motivační dopis'][$r['feature']] ?? $r['feature']) ?></td><td><?= (int) $r['calls'] ?></td><td><?= (int) $r['errors'] ?></td><td><?= e(number_format((int) $r['tin'], 0, ',', ' ')) ?> / <?= e(number_format((int) $r['tout'], 0, ',', ' ')) ?></td><td><?= e($usd($r['cost'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <p class="panel__text">Tento měsíc zatím žádné volání.</p>
    <?php endif; ?>
  </section>

  <section class="panel" aria-labelledby="ai-set">
    <h2 class="panel__title" id="ai-set">Nastavení</h2>
    <form class="form" method="post" action="<?= e(url('/admin/ai')) ?>">
      <?= csrf_field() ?>
      <div class="field field--check">
        <input id="ai-enabled" type="checkbox" name="enabled" value="1"<?= $settings['enabled'] === '1' ? ' checked' : '' ?>>
        <label for="ai-enabled">AI funkce zapnuté</label>
      </div>
      <?= component('field', ['name' => 'model', 'id' => 'ai-model', 'label' => 'Model OpenAI', 'value' => $settings['model'], 'hint' => 'Model musí podporovat strukturovaný výstup a čtení PDF (vstup obrázků).', 'attrs' => ['maxlength' => 60, 'spellcheck' => 'false']]) ?>
      <?= component('field', ['name' => 'price_in', 'id' => 'ai-pin', 'label' => 'Cena vstupu ($ za 1M tokenů)', 'value' => $settings['price_in'], 'attrs' => ['inputmode' => 'decimal']]) ?>
      <?= component('field', ['name' => 'price_out', 'id' => 'ai-pout', 'label' => 'Cena výstupu ($ za 1M tokenů)', 'value' => $settings['price_out'], 'hint' => 'Podle ceníku OpenAI pro zvolený model. Slouží k odhadu nákladů a hlídání rozpočtu.', 'attrs' => ['inputmode' => 'decimal']]) ?>
      <?= component('field', ['name' => 'monthly_budget', 'id' => 'ai-budget', 'label' => 'Měsíční rozpočet ($)', 'value' => $settings['monthly_budget'], 'attrs' => ['inputmode' => 'decimal']]) ?>
      <?= component('field', ['name' => 'cv_daily_limit', 'id' => 'ai-cv', 'label' => 'Importů CV na uživatele a den', 'value' => $settings['cv_daily_limit'], 'attrs' => ['inputmode' => 'numeric']]) ?>
      <?= component('field', ['name' => 'ideas_daily_limit', 'id' => 'ai-ideas', 'label' => 'Návrhů vlastního projektu na uživatele a den', 'value' => $settings['ideas_daily_limit'], 'attrs' => ['inputmode' => 'numeric']]) ?>
      <?= component('field', ['name' => 'tailor_daily_limit', 'id' => 'ai-tailor', 'label' => 'CV na míru na uživatele a den', 'value' => $settings['tailor_daily_limit'], 'attrs' => ['inputmode' => 'numeric']]) ?>
      <?= component('field', ['name' => 'letter_daily_limit', 'id' => 'ai-letter', 'label' => 'Motivačních dopisů na uživatele a den', 'value' => $settings['letter_daily_limit'], 'attrs' => ['inputmode' => 'numeric']]) ?>
      <div><button class="btn btn--accent btn--sm" type="submit">Uložit</button></div>
    </form>
  </section>
</div>

<?php if ($byMonth): ?>
<section class="panel" aria-labelledby="ai-hist">
  <h2 class="panel__title" id="ai-hist">Po měsících</h2>
  <div class="table-wrap"><table class="table">
    <thead><tr><th scope="col">Měsíc</th><th scope="col">Volání</th><th scope="col">Cena</th></tr></thead>
    <tbody><?php foreach ($byMonth as $r): ?><tr><td><?= e($r['m']) ?></td><td><?= (int) $r['calls'] ?></td><td><?= e($usd($r['cost'])) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</section>
<?php endif; ?>

<?php if ($errors): ?>
<section class="panel" aria-labelledby="ai-err">
  <h2 class="panel__title" id="ai-err">Poslední chyby</h2>
  <div class="table-wrap"><table class="table">
    <thead><tr><th scope="col">Kdy (UTC)</th><th scope="col">Funkce</th><th scope="col">Model</th><th scope="col">Chyba</th></tr></thead>
    <tbody><?php foreach ($errors as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['feature']) ?></td><td><?= e($r['model']) ?></td><td><?= e((string) $r['error']) ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
</section>
<?php endif; ?>
