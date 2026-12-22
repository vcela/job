<?php
use App\Core\Auth;
use App\Relocate\Relocate;

$left = number_format(Relocate::leftover($c), 0, ',', ' ') . ' ' . $c['currency'];
$blocks = ['permit', 'language_need', 'register', 'health', 'tax', 'quals'];
?>
<article class="relo-page">
  <header class="relo-hero">
    <div class="relo-hero__intro">
      <p class="eyebrow">[ <?= e(mb_strtoupper(t('relo.eyebrow'))) ?> · <?= e($c['short']) ?> ]</p>
      <h1 class="page-head__title"><?= e(t('relo.detail_h1', ['name' => $c['name']])) ?></h1>
      <p class="page-head__lede"><?= e($c['summary']) ?></p>
      <p class="relo-hero__badges"><span class="relo-hero__access relo-hero__access--<?= e($c['access']) ?>"><?= e(t('relo.access_' . $c['access'])) ?></span><span class="relo-hero__lang"><?= e(t('relo.languages')) ?>: <?= e($c['languages']) ?></span></p>
    </div>
    <section class="relo-hero__facts" aria-labelledby="facts-h">
      <h2 class="relo-hero__facts-title" id="facts-h"><?= e(t('relo.facts_title')) ?> <span class="relo-hero__cur"><?= e($c['currency']) ?></span></h2>
      <dl class="relo-facts">
        <div class="relo-facts__item"><dt><?= e(t('relo.gross')) ?></dt><dd><?= e(money_range($c['gross'][0], $c['gross'][1], $c['currency'])) ?></dd></div>
        <div class="relo-facts__item"><dt><?= e(t('relo.net')) ?></dt><dd><?= e(money_range($c['net'][0], $c['net'][1], $c['currency'])) ?></dd></div>
        <div class="relo-facts__item"><dt><?= e(t('relo.cost', ['city' => $c['capital']])) ?></dt><dd><?= e(money_range($c['cost'][0], $c['cost'][1], $c['currency'])) ?></dd></div>
        <div class="relo-facts__item relo-facts__item--key"><dt><?= e(t('relo.leftover')) ?></dt><dd>≈ <?= e($left) ?></dd></div>
      </dl>
      <p class="relo-note"><?= e(t('relo.estimate')) ?></p>
    </section>
  </header>

  <div class="relo-blocks">
    <?php foreach ($blocks as $key): ?>
    <section class="relo-blocks__item<?= $key === 'permit' ? ' relo-blocks__item--key' : '' ?>" aria-labelledby="b-<?= e($key) ?>">
      <h2 class="relo-blocks__title" id="b-<?= e($key) ?>"><?= e(t('relo.b_' . $key)) ?></h2>
      <p><?= e($c[$key]) ?></p>
    </section>
    <?php endforeach; ?>
  </div>

  <section class="relo-section" aria-labelledby="ch-h">
    <h2 class="relo-section__title" id="ch-h"><?= e(t('relo.checklist')) ?></h2>
    <p class="relo-note"><?= e(t('relo.checklist_note')) ?></p>
    <?= component('relo-checklist', ['c' => $c]) ?>
  </section>

  <section class="relo-section" aria-labelledby="po-h">
    <h2 class="relo-section__title" id="po-h"><?= e(t('relo.portals')) ?></h2>
    <ul class="relo-section__chips">
      <?php foreach ($c['portals'] as $p): $href = Relocate::portalUrl($p, $c['code']); ?><li><?php if ($href): ?><a class="relo-section__chip" href="<?= e($href) ?>" rel="noopener external" target="_blank"><?= e($p) ?><span class="visually-hidden"> (<?= e(t('relo.portal_open')) ?>)</span> <span aria-hidden="true">↗</span></a><?php else: ?><span class="relo-section__chip"><?= e($p) ?></span><?php endif; ?></li><?php endforeach; ?>
    </ul>
  </section>

  <section class="relo-section" aria-labelledby="li-h">
    <h2 class="relo-section__title" id="li-h"><?= e(t('relo.links')) ?></h2>
    <ul class="relo-section__links">
      <?php foreach ($c['links'] as [$label, $href]): ?><li><a href="<?= e($href) ?>" rel="noopener external" target="_blank"><?= e($label) ?><span class="visually-hidden"> <?= e(t('relo.new_tab')) ?></span> ↗</a></li><?php endforeach; ?>
    </ul>
    <p class="relo-note"><?= e(t('relo.updated', ['date' => format_date(Relocate::REVIEWED)])) ?> <?= e(t('relo.disclaimer')) ?></p>
  </section>

  <section class="relo-section" aria-labelledby="ot-h">
    <h2 class="relo-section__title" id="ot-h"><?= e(t('relo.others')) ?></h2>
    <p class="relo-section__lede"><?= e(t('relo.others_lede')) ?></p>
    <?= component('country-tiles', ['countries' => array_values($others), 'grouped' => true, 'heading' => 'h3']) ?>
  </section>

  <div class="card-dark radar-cta">
    <h2 class="radar-cta__title"><?= e(t('relo.cta_title')) ?></h2>
    <p><?= e(t('relo.cta_text')) ?></p>
    <a class="btn btn--accent" href="<?= e(url(Auth::check() ? '/app/relokace' : '/registrace')) ?>"><?= e(t(Auth::check() ? 'relo.cta_app' : 'relo.cta')) ?></a>
  </div>
</article>
