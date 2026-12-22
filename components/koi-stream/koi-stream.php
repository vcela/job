<?php
// Progress as the koi swimming upstream. Props: percent (0-100), label (accessible name), level (0-4), dark.
$pct = max(0, min(100, (int) ($props['percent'] ?? 0)));
?>
<div class="koi-stream<?= !empty($props['dark']) ? ' koi-stream--dark' : '' ?>" role="progressbar" aria-label="<?= e((string) ($props['label'] ?? '')) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>" data-koi-p="<?= $pct ?>">
  <span class="koi-stream__track"><span class="koi-stream__fill"></span></span>
  <?= component('koi', ['level' => $props['level'] ?? 0, 'dark' => !empty($props['dark'])]) ?>
</div>
