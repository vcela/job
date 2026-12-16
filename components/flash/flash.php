<?php $items = $props['items'] ?? []; if (!$items) { return; } ?>
<div class="flash" role="status" aria-live="polite">
  <?php foreach ($items as $f): ?>
    <p class="flash__item flash__item--<?= e($f['type'] ?: 'info') ?>"><?= e($f['message']) ?></p>
  <?php endforeach; ?>
</div>
