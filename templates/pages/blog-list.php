<?php use App\Core\Lang; $lang = Lang::current(); ?>
<section class="page-head">
  <p class="eyebrow"><?= icon('blog', 'eyebrow__icon') ?>[ BLOG ]</p>
  <h1 class="page-head__title"><?= e(t('blog.h1')) ?></h1>
  <p class="page-head__lede"><?= e(t('blog.lede')) ?></p>
  <nav class="chips" aria-label="<?= e(t('blog.categories')) ?>">
    <a class="chip" href="<?= e(url('/blog')) ?>"<?= $activeCategory === null ? ' aria-current="page"' : '' ?>><?= e(t('blog.all')) ?></a>
    <?php foreach ($categories as $c): ?>
      <a class="chip" href="<?= e(url('/blog/kategorie/' . $c['slug'])) ?>"<?= $activeCategory === $c['slug'] ? ' aria-current="page"' : '' ?>><?= e($c['name_' . $lang]) ?></a>
    <?php endforeach; ?>
  </nav>
</section>

<?php if (!$featured && !$rest): ?>
  <p class="empty"><?= e(t('blog.empty')) ?></p>
<?php else: ?>
  <?php if ($featured): ?>
    <div class="section section--tight"><?= component('article-card', ['article' => $featured, 'featured' => true, 'heading' => 'h2']) ?></div>
  <?php endif; ?>
  <div class="section section--tight">
    <div class="grid grid--3">
      <?php foreach ($rest as $a): ?><?= component('article-card', ['article' => $a, 'heading' => 'h2']) ?><?php endforeach; ?>
    </div>
  </div>
  <?= component('pagination', ['page' => $page, 'pages' => $pages, 'base' => $base]) ?>
<?php endif; ?>
