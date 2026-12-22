<?php
/** Public portfolio cards. $props: items (rows from App\Repos\PublicProfile::items). */
$items = $props['items'] ?? [];
?>
<ul class="portfolio-grid">
  <?php foreach ($items as $it): [$w, $h] = $it['image_size'] ?? [0, 0]; ?>
  <li class="portfolio-grid__item portfolio-grid__item--<?= e($it['kind']) ?>">
    <?php if ($it['embed']): ?>
      <?= component('video-embed', ['embed' => $it['embed'], 'url' => $it['url'], 'title' => $it['title']]) ?>
    <?php elseif ($it['image_url']): ?>
      <img class="portfolio-grid__img" src="<?= e($it['image_url']) ?>" width="<?= (int) $w ?>" height="<?= (int) $h ?>" alt="<?= e($it['title']) ?>" loading="lazy" decoding="async">
    <?php endif; ?>
    <div class="portfolio-grid__body">
      <p class="portfolio-grid__level portfolio-grid__level--<?= e($it['level']) ?>"><?= e(t('pub.level_' . $it['level'])) ?></p>
      <h3 class="portfolio-grid__title"><?= e($it['title']) ?></h3>
      <?php if ($it['note']): ?><p class="portfolio-grid__note"><?= nl2br(e($it['note'])) ?></p><?php endif; ?>
      <?php if ($it['url'] && !$it['embed']): ?>
      <a class="portfolio-grid__link" href="<?= e($it['url']) ?>" rel="noopener nofollow ugc" target="_blank"><?= e(parse_url($it['url'], PHP_URL_HOST) ?: $it['url']) ?><span class="visually-hidden"> (<?= e(t('pub.new_window')) ?>)</span> <span aria-hidden="true">↗</span></a>
      <?php endif; ?>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
