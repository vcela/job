<article class="feature-card<?= !empty($props['step']) ? ' feature-card--step' : '' ?>">
  <div class="feature-card__top">
    <span class="feature-card__tile"><?= icon($props['icon'], 'feature-card__icon') ?></span>
    <?php if (!empty($props['step'])): ?><span class="feature-card__num"><?= e($props['step']) ?></span><?php endif; ?>
  </div>
  <h3 class="feature-card__title"><?= e($props['title']) ?></h3>
  <p class="feature-card__text"><?= e($props['text']) ?></p>
</article>
