<?php
use App\Core\Lang;

$a = $props['article'];
$lang = Lang::current();
$featured = $props['featured'] ?? false;
$headingTag = $props['heading'] ?? 'h3';
$cat = $a['category_' . $lang] ?? null;
$href = url('/blog/' . $a['slug']);
?>
<article class="article-card<?= $featured ? ' article-card--featured' : '' ?>">
  <a class="article-card__link" href="<?= e($href) ?>">
    <div class="article-card__media">
      <?php if ($a['cover_path']): ?>
        <img src="<?= e($a['cover_path']) ?>" alt="<?= e($a['cover_alt'] ?? '') ?>" loading="lazy" decoding="async" width="800" height="450">
      <?php else: ?>
        <?= icon('blog', 'article-card__placeholder') ?>
      <?php endif; ?>
    </div>
    <div class="article-card__body">
      <p class="article-card__meta">
        <?php if ($cat): ?><span><?= e($cat) ?></span> · <?php endif; ?>
        <time datetime="<?= e(substr((string) $a['published_at'], 0, 10)) ?>"><?= e(format_date($a['published_at'])) ?></time>
      </p>
      <<?= $headingTag ?> class="article-card__title"><?= e($a['title']) ?></<?= $headingTag ?>>
      <p class="article-card__perex"><?= e($a['perex']) ?></p>
      <span class="article-card__more"><?= e(t('blog.read')) ?> <span aria-hidden="true">→</span></span>
    </div>
  </a>
</article>
