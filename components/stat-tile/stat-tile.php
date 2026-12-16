<div class="stat-tile<?= !empty($props['dark']) ? ' stat-tile--dark' : '' ?>">
  <?php if (!empty($props['icon'])): ?><?= icon($props['icon'], 'stat-tile__icon') ?><?php endif; ?>
  <p class="stat-tile__value"><?= e($props['value']) ?></p>
  <p class="stat-tile__label"><?= e($props['label']) ?></p>
</div>
