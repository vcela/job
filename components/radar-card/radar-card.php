<?php
// Props: p (profession), heading (h2|h3).
$p = $props['p'];
$h = $props['heading'] ?? 'h3';
?>
<article class="radar-card radar-card--<?= e($p['trend']) ?>">
  <p class="radar-card__cat"><?= e(t('radar.c_' . $p['cat'])) ?></p>
  <<?= $h ?> class="radar-card__title"><a class="radar-card__link" href="<?= e(url('/ai-radar/' . $p['slug'])) ?>"><?= e($p['name']) ?></a></<?= $h ?>>
  <p class="radar-card__summary"><?= e($p['summary']) ?></p>
  <dl class="radar-card__facts">
    <div><dt><?= e(t('radar.exposure')) ?></dt><dd><?= component('exposure', ['exp' => $p['exp']]) ?></dd></div>
    <div><dt><?= e(t('radar.horizon')) ?></dt><dd><?= e(t('radar.h_' . $p['horizon'])) ?></dd></div>
    <div><dt><?= e(t('radar.demand')) ?></dt><dd class="radar-card__demand radar-card__demand--<?= e($p['demand']) ?>"><?= e(t('radar.d_' . $p['demand'])) ?></dd></div>
  </dl>
</article>
