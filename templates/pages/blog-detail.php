<?php
use App\Core\Lang;
use App\Core\Security;

$a = $article;
$lang = Lang::current();
$cat = $a['category_' . $lang] ?? null;
$url = abs_url('/blog/' . $a['slug']);
?>
<script type="application/ld+json" nonce="<?= e(Security::nonce()) ?>"><?= json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        array_filter([
            '@type' => 'BlogPosting',
            'headline' => $a['title'],
            'description' => $a['perex'],
            'datePublished' => gmdate('c', strtotime($a['published_at'] . ' UTC')),
            'dateModified' => gmdate('c', strtotime($a['updated_at'] . ' UTC')),
            'inLanguage' => $lang,
            'mainEntityOfPage' => $url,
            'image' => $a['cover_path'] ? rtrim((string) App\Core\Config::get('base_url'), '/') . $a['cover_path'] : null,
            'author' => ['@type' => 'Organization', 'name' => 'Czech Th!s', 'url' => 'https://czech-this.com/'],
            'publisher' => ['@type' => 'Organization', 'name' => 'Czech Th!s', 'url' => 'https://czech-this.com/'],
            'keywords' => $tags ? implode(', ', $tags) : null,
        ]),
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Job Ikigai', 'item' => abs_url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => abs_url('/blog')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $a['title']],
            ],
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>

<nav class="breadcrumbs" aria-label="<?= e(t('blog.breadcrumb')) ?>">
  <ol>
    <li><a href="<?= e(url('/')) ?>"><?= e(t('blog.home')) ?></a></li>
    <li><a href="<?= e(url('/blog')) ?>">Blog</a></li>
    <?php if ($cat): ?><li><a href="<?= e(url('/blog/kategorie/' . $a['category_slug'])) ?>"><?= e($cat) ?></a></li><?php endif; ?>
  </ol>
</nav>

<article class="article">
  <header class="article__head">
    <p class="article__meta">
      <?php if ($cat): ?><span class="badge"><?= e($cat) ?></span><?php endif; ?>
      <time datetime="<?= e(substr($a['published_at'], 0, 10)) ?>"><?= e(format_date($a['published_at'])) ?></time>
      · <?= e(t('blog.min', ['n' => $a['reading_minutes']])) ?>
    </p>
    <h1 class="article__title"><?= e($a['title']) ?></h1>
    <p class="article__perex"><?= e($a['perex']) ?></p>
    <?php if (!empty($meta['translations'])): foreach ($meta['translations'] as $l => $href): ?>
      <p><a class="article__translation" href="<?= e($href) ?>" hreflang="<?= e($l) ?>" lang="<?= e($l) ?>"><?= e(t('blog.translation')) ?></a></p>
    <?php endforeach; endif; ?>
  </header>
  <?php if ($a['cover_path']): ?>
    <figure class="article__cover"><img src="<?= e($a['cover_path']) ?>" alt="<?= e($a['cover_alt'] ?? '') ?>" width="1600" height="900" fetchpriority="high"></figure>
  <?php endif; ?>
  <div class="article__layout">
    <div class="prose"><?= $html ?></div>
    <aside class="article__aside">
      <?php if (count($toc) > 1): ?>
        <nav class="toc" aria-label="<?= e(t('blog.toc')) ?>">
          <p class="toc__title"><?= e(t('blog.toc')) ?></p>
          <ol><?php foreach ($toc as $h): ?><li><a href="#<?= e($h['id']) ?>"><?= e($h['text']) ?></a></li><?php endforeach; ?></ol>
        </nav>
      <?php endif; ?>
      <?= component('share', ['url' => $url, 'title' => $a['title']]) ?>
    </aside>
  </div>
  <?php if ($tags): ?>
    <ul class="article__tags" aria-label="<?= e(t('blog.tags')) ?>"><?php foreach ($tags as $tag): ?><li class="chip chip--static">#<?= e($tag) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <aside class="cta-panel cta-panel--compact">
    <h2 class="cta-panel__title"><?= e(t('blog.cta_h')) ?></h2>
    <p class="cta-panel__text"><?= e(t('blog.cta_p')) ?></p>
    <a class="btn btn--primary" href="<?= e(url('/registrace')) ?>"><?= e(t('home.cta_button')) ?></a>
  </aside>
</article>

<?php if ($related): ?>
<section class="section" aria-labelledby="related-h">
  <h2 class="section-head__title section-head__title--spaced" id="related-h"><?= e(t('blog.related')) ?></h2>
  <div class="grid grid--3"><?php foreach ($related as $r): ?><?= component('article-card', ['article' => $r]) ?><?php endforeach; ?></div>
</section>
<?php endif; ?>
