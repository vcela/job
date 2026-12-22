<?php
use App\Relocate\Relocate;

$cur = $me['currency'];
$range = static fn(array $c, string $k): string => money_range($c[$k][0], $c[$k][1], $c['currency']);
$conv = static function (array $c, string $k) use ($cur): string {
    if ($c['currency'] === $cur) {
        return '';
    }
    return '≈ ' . money_range(Relocate::convert($c[$k][0], $c['currency'], $cur), Relocate::convert($c[$k][1], $c['currency'], $cur), $cur);
};
$one = static fn(int $n, string $currency): string => number_format($n, 0, ',', ' ') . ' ' . $currency;
$pair = [$a, $b];
?>
<div class="relo-page relo-page--app">
  <header class="page-intro">
    <p class="eyebrow">[ <?= e(mb_strtoupper(t('relo.eyebrow'))) ?> ]</p>
    <h1 class="page-intro__title"><?= e(t('relo.app_h1')) ?></h1>
    <p class="page-intro__lede"><?= e(t($me['targets'] ? 'relo.app_lede' : 'relo.app_lede_empty')) ?></p>
  </header>
  <?php if (!$me['targets'] || $me['min_salary'] === null): ?>
  <p><a class="btn btn--ghost btn--sm" href="<?= e(url('/app/profil')) ?>"><?= e(t('relo.fill_profile')) ?></a></p>
  <?php endif; ?>

  <section class="panel relo-section" aria-labelledby="cmp-h">
    <h2 class="panel__title" id="cmp-h"><?= e(t('relo.compare')) ?></h2>
    <form class="relo-pick" method="get" action="<?= e(url('/app/relokace')) ?>">
      <?php foreach (['a' => $a, 'b' => $b] as $name => $sel): ?>
      <div class="field">
        <label class="field__label" for="relo-<?= $name ?>"><?= e(t('relo.pick_' . $name)) ?></label>
        <select class="field__input" id="relo-<?= $name ?>" name="<?= $name ?>">
          <?php foreach ($countries as $code => $c): ?><option value="<?= e($code) ?>"<?= $code === $sel['code'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <?php endforeach; ?>
      <button class="btn btn--primary" type="submit"><?= e(t('relo.compare_run')) ?></button>
    </form>

    <div class="relo-compare">
      <div class="relo-compare__head">
        <span class="relo-compare__key" aria-hidden="true"></span>
        <?php foreach ($pair as $c): ?><h3 class="relo-compare__val"><a href="<?= e(url('/relokace/' . $c['code'])) ?>"><?= e($c['name']) ?></a></h3><?php endforeach; ?>
      </div>
      <dl>
        <div class="relo-compare__row">
          <dt class="relo-compare__key"><?= e(t('relo.access')) ?></dt>
          <?php foreach ($pair as $c): ?><dd class="relo-compare__val"><span class="visually-hidden"><?= e($c['name']) ?>: </span><?= e(t('relo.access_' . $c['access'])) ?></dd><?php endforeach; ?>
        </div>
        <?php foreach (['net' => 'relo.net', 'cost' => 'relo.cost_capital'] as $k => $label): ?>
        <div class="relo-compare__row">
          <dt class="relo-compare__key"><?= e(t($label)) ?></dt>
          <?php foreach ($pair as $c): ?><dd class="relo-compare__val"><span class="visually-hidden"><?= e($c['name']) ?>: </span><?= e($range($c, $k)) ?><span class="relo-compare__sub"><?= e($conv($c, $k)) ?></span></dd><?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <div class="relo-compare__row">
          <dt class="relo-compare__key"><?= e(t('relo.leftover')) ?></dt>
          <?php foreach ($pair as $c): $left = Relocate::leftover($c); ?><dd class="relo-compare__val"><span class="visually-hidden"><?= e($c['name']) ?>: </span><strong>≈ <?= e($one($left, $c['currency'])) ?></strong><?php if ($c['currency'] !== $cur): ?><span class="relo-compare__sub">≈ <?= e($one(Relocate::convert($left, $c['currency'], $cur), $cur)) ?></span><?php endif; ?></dd><?php endforeach; ?>
        </div>
        <?php if ($me['hints']): ?>
        <div class="relo-compare__row">
          <dt class="relo-compare__key"><?= e(t('relo.your_min')) ?></dt>
          <?php foreach ($pair as $c): $h = $me['hints'][$c['code']]; ?><dd class="relo-compare__val"><span class="visually-hidden"><?= e($c['name']) ?>: </span><?= e(t('relo.hint_' . $h['verdict'], ['amount' => $one($h['amount'], $c['currency'])])) ?></dd><?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php foreach (['languages' => 'relo.languages', 'language_need' => 'relo.b_language_need', 'permit' => 'relo.b_permit', 'health' => 'relo.b_health', 'tax' => 'relo.b_tax'] as $k => $label): ?>
        <div class="relo-compare__row">
          <dt class="relo-compare__key"><?= e(t($label)) ?></dt>
          <?php foreach ($pair as $c): ?><dd class="relo-compare__val"><span class="visually-hidden"><?= e($c['name']) ?>: </span><?= e($c[$k]) ?></dd><?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </dl>
    </div>
    <p class="relo-note"><?= e(t('relo.estimate')) ?> <?= e(t('relo.rates')) ?></p>
  </section>

  <section class="relo-section" aria-labelledby="ck-h">
    <h2 class="relo-section__title" id="ck-h"><?= e(t('relo.checklist')) ?></h2>
    <p class="relo-note"><?= e(t('relo.checklist_note')) ?></p>
    <div class="relo-lists">
      <?php foreach ($a['code'] === $b['code'] ? [$a] : $pair as $c): ?>
      <div class="panel relo-section">
        <h3 class="panel__title"><?= e($c['name']) ?></h3>
        <?= component('relo-checklist', ['c' => $c]) ?>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="relo-section" aria-labelledby="all-h">
    <h2 class="relo-section__title" id="all-h"><?= e(t('relo.countries')) ?></h2>
    <div class="grid grid--3">
      <?php foreach ($countries as $code => $c): ?><?= component('country-card', ['c' => $c, 'heading' => 'h3', 'target' => in_array($code, $me['targets'], true), 'hint' => $me['hints'][$code] ?? null]) ?><?php endforeach; ?>
    </div>
    <p class="relo-note"><?= e(t('relo.updated', ['date' => format_date(Relocate::REVIEWED)])) ?> <?= e(t('relo.disclaimer')) ?></p>
  </section>
</div>
