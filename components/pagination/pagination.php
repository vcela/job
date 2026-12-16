<?php
$page = $props['page'];
$pages = $props['pages'];
$base = $props['base'];
if ($pages < 2) {
    return;
}
$href = static fn(int $p): string => url($base) . ($p > 1 ? '?strana=' . $p : '');
?>
<nav class="pagination" aria-label="<?= e(t('blog.pagination')) ?>">
  <?php if ($page > 1): ?><a class="pagination__step" href="<?= e($href($page - 1)) ?>" rel="prev"><span aria-hidden="true">←</span> <?= e(t('blog.prev')) ?></a><?php endif; ?>
  <ol class="pagination__list">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
      <li><a class="pagination__page" href="<?= e($href($p)) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a></li>
    <?php endfor; ?>
  </ol>
  <?php if ($page < $pages): ?><a class="pagination__step" href="<?= e($href($page + 1)) ?>" rel="next"><?= e(t('blog.next')) ?> <span aria-hidden="true">→</span></a><?php endif; ?>
</nav>
