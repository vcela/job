<?php
use App\Core\Auth;
use App\Radar\Radar;

$lists = [['ai', 'radar.ai_takes'], ['human', 'radar.human_keeps'], ['learn', 'radar.learn']];
?>
<article class="radar-detail">
  <header class="page-head">
    <p class="eyebrow"><?= icon('radar', 'eyebrow__icon') ?>[ AI RADAR · <?= e(mb_strtoupper(t('radar.c_' . $p['cat']))) ?> ]</p>
    <h1 class="page-head__title"><?= e($p['name']) ?></h1>
    <p class="page-head__lede"><?= e($p['summary']) ?></p>
    <p class="radar-meta"><a href="<?= e(url('/ai-radar')) ?>">← <?= e(t('radar.back')) ?></a></p>
  </header>

  <?php if ($p['about'] !== ''): ?>
  <section class="radar-about" aria-labelledby="about-h">
    <h2 class="radar-about__title" id="about-h"><?= e(t('radar.about')) ?></h2>
    <p class="radar-about__text"><?= e($p['about']) ?></p>
  </section>
  <?php endif; ?>

  <dl class="radar-facts">
    <div class="radar-facts__item radar-facts__item--<?= e($p['trend']) ?>"><dt><?= e(t('radar.trend')) ?></dt><dd><?= e(t('radar.t_' . $p['trend'])) ?></dd></div>
    <div class="radar-facts__item"><dt><?= e(t('radar.exposure')) ?></dt><dd><?= component('exposure', ['exp' => $p['exp'], 'size' => 'md']) ?></dd></div>
    <div class="radar-facts__item"><dt><?= e(t('radar.horizon')) ?></dt><dd><?= e(t('radar.h_' . $p['horizon'])) ?></dd></div>
    <div class="radar-facts__item"><dt><?= e(t('radar.demand')) ?></dt><dd class="radar-card__demand radar-card__demand--<?= e($p['demand']) ?>"><?= e(t('radar.d_' . $p['demand'])) ?></dd></div>
  </dl>
  <p class="radar-detail__trend"><?= e(t('radar.td_' . $p['trend'])) ?></p>

  <div class="radar-lists">
    <?php foreach ($lists as [$key, $label]): ?>
    <section class="radar-lists__col radar-lists__col--<?= e($key) ?>" aria-labelledby="l-<?= e($key) ?>">
      <h2 class="radar-lists__title" id="l-<?= e($key) ?>"><?= e(t($label)) ?></h2>
      <ul class="radar-lists__list">
        <?php foreach ($p[$key] as $item): ?><li><?= e($item) ?></li><?php endforeach; ?>
      </ul>
    </section>
    <?php endforeach; ?>
  </div>

  <?php if ($related): ?>
  <section class="section section--tight radar-group" aria-labelledby="rel-h">
    <h2 class="radar-group__title" id="rel-h"><?= e(t('radar.related')) ?></h2>
    <div class="grid grid--3">
      <?php foreach ($related as $r): ?><?= component('radar-card', ['p' => $r, 'heading' => 'h3']) ?><?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="section section--tight">
    <div class="card-dark radar-cta">
      <h2 class="radar-cta__title"><?= e(t('radar.cta_title')) ?></h2>
      <p><?= e(t('radar.cta_text')) ?></p>
      <a class="btn btn--accent" href="<?= e(url(Auth::check() ? '/app' : '/registrace')) ?>"><?= e(Auth::check() ? t('radar.cta_app') : t('radar.cta')) ?></a>
    </div>
  </section>

  <?= component('radar-method') ?>
</article>
