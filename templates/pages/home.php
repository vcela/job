<?php
use App\Core\Lang;

$faq = [];
for ($i = 1; $i <= 4; $i++) {
    $faq[] = ['q' => t("home.q$i"), 'a' => t("home.a$i")];
}
?>
<script type="application/ld+json" nonce="<?= e(App\Core\Security::nonce()) ?>"><?= json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebApplication',
            'name' => 'Job Ikigai',
            'url' => abs_url('/'),
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'inLanguage' => Lang::current(),
            'description' => t('home.meta_description'),
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'CZK'],
            'publisher' => ['@type' => 'Organization', 'name' => 'Czech Th!s', 'url' => 'https://czech-this.com/'],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faq),
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>

<section class="hero">
  <div class="hero__glow" aria-hidden="true"></div>
  <div class="hero__text">
    <p class="eyebrow eyebrow--pill"><?= e(mb_strtoupper(t('home.eyebrow'))) ?></p>
    <h1 class="hero__title"><?= e(t('home.h1_a')) ?> <em><?= e(t('home.h1_em')) ?></em> <?= e(t('home.h1_b')) ?></h1>
    <p class="hero__lede"><?= e(t('home.lede')) ?></p>
    <div class="hero__actions">
      <a class="btn btn--accent" href="<?= e(url('/test')) ?>"><?= icon('koi', 'btn__icon') ?><?= e(t('home.cta_primary')) ?></a>
      <a class="btn btn--ghost" href="<?= e(url('/ai-radar')) ?>"><?= icon('radar', 'btn__icon') ?><?= e(t('home.cta_secondary')) ?></a>
    </div>
    <p class="hero__trust"><span class="dot dot--ok" aria-hidden="true"></span><?= e(t('home.trust')) ?></p>
    <dl class="hero__stats">
      <div class="hero__stat"><dt><?= e(t('home.stat_radar')) ?></dt><dd><?= count(App\Radar\Radar::all()) ?></dd></div>
      <div class="hero__stat"><dt><?= e(t('home.stat_countries')) ?></dt><dd><?= count(App\Relocate\Relocate::codes()) ?></dd></div>
      <div class="hero__stat"><dt><?= e(t('home.stat_test')) ?></dt><dd>3<small>min</small></dd></div>
    </dl>
  </div>
  <div class="hero__visual reveal">
    <p class="eyebrow"><?= e(mb_strtoupper(t('home.ikigai_eyebrow'))) ?></p>
    <?= component('ikigai-diagram', ['interactive' => true, 'koi' => true]) ?>
  </div>
</section>

<section class="section" id="smysl" aria-labelledby="smysl-h">
  <?= component('section-head', ['eyebrow' => t('home.meaning_eyebrow'), 'title' => t('home.meaning_h2'), 'id' => 'smysl-h', 'icon' => 'ikigai']) ?>
  <div class="grid grid--3 meaning">
    <?php foreach ([['ikigai', 1], ['radar', 2], ['cil', 3]] as [$ic, $n]): ?>
      <div class="reveal meaning__item"><?= component('feature-card', ['icon' => $ic, 'title' => t("home.m{$n}_t"), 'text' => t("home.m{$n}_d")]) ?></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="section">
  <div class="test-teaser reveal" data-koi-click="jump">
    <div class="test-teaser__text">
      <p class="eyebrow eyebrow--on-dark"><?= e(mb_strtoupper(t('home.test_eyebrow'))) ?></p>
      <h2 class="test-teaser__title"><?= e(t('home.test_h2')) ?></h2>
      <p class="test-teaser__lede"><?= e(t('home.test_p')) ?></p>
      <ul class="test-teaser__types" aria-hidden="true">
        <?php foreach (['R', 'I', 'A', 'S', 'E', 'C'] as $letter): ?><li><?= e(App\Guide\Quizzes::typeName($letter)) ?></li><?php endforeach; ?>
      </ul>
      <a class="btn btn--accent" href="<?= e(url('/test')) ?>"><?= e(t('home.test_cta')) ?></a>
    </div>
    <?= component('koi', ['state' => 'swim', 'dark' => true, 'class' => 'test-teaser__koi']) ?>
  </div>
</section>

<section class="section" id="funkce" aria-labelledby="funkce-h">
  <?= component('section-head', ['eyebrow' => t('home.features_eyebrow'), 'title' => t('home.features_h2'), 'id' => 'funkce-h', 'icon' => 'cesty']) ?>
  <div class="grid grid--3">
    <?php foreach ([['profil-verejny', 1], ['cesty', 2], ['radar', 3], ['firmy', 4], ['simulator', 5], ['tracker', 6]] as [$ic, $n]): ?>
      <?= component('feature-card', ['icon' => $ic, 'title' => t("home.f{$n}_t"), 'text' => t("home.f{$n}_d")]) ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="section radar-teaser" id="radar" aria-labelledby="radar-h">
  <?= component('section-head', ['eyebrow' => 'AI radar', 'title' => t('home.radar_h2'), 'id' => 'radar-h', 'icon' => 'radar', 'lede' => t('home.radar_p')]) ?>
  <?php $radarAll = App\Radar\Radar::all(); $pick = static fn(string $tr): array => array_slice(array_values(array_filter($radarAll, static fn(array $p): bool => $p['trend'] === $tr)), 0, 3); ?>
  <div class="grid grid--3">
    <?php foreach (array_merge($pick('decline'), $pick('grow')) as $rp): ?><?= component('radar-card', ['p' => $rp, 'heading' => 'h3']) ?><?php endforeach; ?>
  </div>
  <a class="btn btn--primary radar-teaser__more" href="<?= e(url('/ai-radar')) ?>"><?= e(t('home.radar_more', ['n' => count($radarAll)])) ?></a>
</section>

<section class="section relo-teaser" id="relokace" aria-labelledby="relo-h">
  <?php $reloAll = App\Relocate\Relocate::all(); $reloPick = array_values(array_filter(array_map(static fn(string $k): ?array => $reloAll[$k] ?? null, ['de', 'at', 'nl', 'ie', 'gb', 'no']))); ?>
  <?= component('section-head', ['eyebrow' => t('home.relo_eyebrow'), 'title' => t('home.relo_h2'), 'id' => 'relo-h', 'icon' => 'relokace', 'lede' => t('home.relo_p', ['n' => count($reloAll)])]) ?>
  <?= component('country-tiles', ['countries' => $reloPick]) ?>
  <a class="btn btn--primary relo-teaser__more" href="<?= e(url('/relokace')) ?>"><?= e(t('home.relo_more', ['n' => count($reloAll)])) ?></a>
</section>

<section class="section" id="kroky" aria-labelledby="kroky-h">
  <?= component('section-head', ['eyebrow' => t('home.steps_eyebrow'), 'title' => t('home.steps_h2'), 'id' => 'kroky-h', 'icon' => 'simulator']) ?>
  <ol class="home-steps">
    <?php foreach ([['ikigai', 1], ['cesty', 2], ['simulator', 3], ['cv', 4]] as [$ic, $n]): ?>
      <li><?= component('feature-card', ['icon' => $ic, 'step' => sprintf('%02d', $n), 'title' => t("home.s{$n}_t"), 'text' => t("home.s{$n}_d")]) ?></li>
    <?php endforeach; ?>
  </ol>
</section>

<section class="section split" id="profil" aria-labelledby="profil-h">
  <div class="split__text">
    <?= component('section-head', ['eyebrow' => t('home.profile_eyebrow'), 'title' => t('home.profile_h2'), 'id' => 'profil-h', 'icon' => 'profil-verejny', 'lede' => t('home.profile_p')]) ?>
    <a class="btn btn--primary" href="<?= e(url('/registrace')) ?>"><?= e(t('home.cta_button')) ?></a>
  </div>
  <div class="split__card card-dark" aria-hidden="true">
    <div class="card-dark__avatar"><?= icon('profil-verejny', 'card-dark__icon') ?></div>
    <?php $cs = Lang::current() === 'cs'; ?>
    <p class="card-dark__name"><?= $cs ? 'Ukázka profilu' : 'Sample profile' ?></p>
    <p class="card-dark__role"><?= $cs ? 'Web developer → foto a drony' : 'Web developer → photo and drones' ?></p>
    <ul class="card-dark__tags"><?php foreach ($cs ? ['Letecké foto', 'Moto video', 'Produktové foto'] : ['Aerial photo', 'Moto video', 'Product photo'] as $tag): ?><li><?= e($tag) ?></li><?php endforeach; ?></ul>
  </div>
</section>

<section class="section" id="blog" aria-labelledby="blog-h">
  <?= component('section-head', ['eyebrow' => t('home.blog_eyebrow'), 'title' => t('home.blog_h2'), 'id' => 'blog-h', 'icon' => 'blog', 'link' => ['href' => url('/blog'), 'label' => t('home.blog_all')]]) ?>
  <?php if ($articles): ?>
    <div class="grid grid--3">
      <?php foreach ($articles as $a): ?><?= component('article-card', ['article' => $a]) ?><?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="empty"><?= e(t('home.blog_empty')) ?></p>
  <?php endif; ?>
</section>

<section class="section section--narrow" id="faq" aria-labelledby="faq-h">
  <?= component('section-head', ['eyebrow' => t('home.faq_eyebrow'), 'title' => t('home.faq_h2'), 'id' => 'faq-h', 'icon' => 'contact']) ?>
  <?= component('faq', ['items' => $faq]) ?>
</section>

<section class="section">
  <div class="cta-panel" data-koi-click="jump">
    <?= component('koi', ['class' => 'cta-panel__koi']) ?>
    <p class="eyebrow eyebrow--on-accent"><?= e(mb_strtoupper(t('home.cta_eyebrow'))) ?></p>
    <h2 class="cta-panel__title"><?= e(t('home.cta_h2')) ?></h2>
    <a class="btn btn--primary" href="<?= e(url('/registrace')) ?>"><?= e(t('home.cta_button')) ?></a>
  </div>
</section>
