<?php
$tag = $props['tag'] ?? 'h2';
$id = $props['id'] ?? null;
?>
<div class="section-head<?= !empty($props['link']) ? ' section-head--split' : '' ?>">
  <div class="section-head__text">
    <p class="eyebrow"><?php if (!empty($props['icon'])): ?><?= icon($props['icon'], 'eyebrow__icon') ?><?php endif; ?>[ <?= e(mb_strtoupper($props['eyebrow'])) ?> ]</p>
    <<?= $tag ?> class="section-head__title"<?= $id ? ' id="' . e($id) . '"' : '' ?>><?= e($props['title']) ?></<?= $tag ?>>
    <?php if (!empty($props['lede'])): ?><p class="section-head__lede"><?= e($props['lede']) ?></p><?php endif; ?>
  </div>
  <?php if (!empty($props['link'])): ?>
    <a class="btn btn--ghost btn--sm" href="<?= e($props['link']['href']) ?>"><?= e($props['link']['label']) ?> <span aria-hidden="true">→</span></a>
  <?php endif; ?>
</div>
