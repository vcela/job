<?php
// Props: c (country). Plain list without JS; relo-checklist.js adds checkboxes stored in this browser.
$c = $props['c'];
?>
<div class="relo-checklist" data-relo-checklist="<?= e($c['code']) ?>" data-progress="<?= e(t('relo.progress')) ?>" data-done="<?= e(t('relo.progress_done')) ?>">
  <progress class="relo-checklist__bar" max="<?= count($c['checklist']) ?>" value="0" aria-hidden="true" hidden></progress>
  <p class="relo-checklist__status" role="status" hidden></p>
  <ol class="relo-checklist__list">
    <?php foreach ($c['checklist'] as $item): ?><li class="relo-checklist__item"><span class="relo-checklist__text"><?= e($item) ?></span></li><?php endforeach; ?>
  </ol>
</div>
