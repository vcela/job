<?php
// Props: exp [lo, hi] on a 1–5 scale, size (sm|md).
[$lo, $hi] = $props['exp'];
$label = $lo === $hi ? t('radar.exposure_one', ['lo' => $lo]) : t('radar.exposure_val', ['lo' => $lo, 'hi' => $hi]);
?>
<span class="exposure exposure--<?= e($props['size'] ?? 'sm') ?>">
  <span class="exposure__dots" aria-hidden="true">
    <?php for ($i = 1; $i <= 5; $i++): ?><span class="exposure__dot<?= $i <= $lo ? ' exposure__dot--on' : ($i <= $hi ? ' exposure__dot--range' : '') ?>"></span><?php endfor; ?>
  </span>
  <span class="exposure__text"><?= e($label) ?></span>
</span>
