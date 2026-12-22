<?php
use App\Core\Csrf;
use App\Guide\Simulator;

$money = static fn(int $v): string => number_format($v, 0, ',', "\u{202F}") . "\u{00A0}" . $in['currency'];
$months = static fn(?int $m): string => $m === null ? t('sim.never') : t('sim.months', ['n' => $m]);
?>
<div class="sim-result" data-sim-result aria-live="polite">
<?php if ($result === null): ?>
  <div class="panel sim-empty">
    <?= icon('simulator', 'sim-empty__icon') ?>
    <p class="panel__text"><?= e(t('sim.pick')) ?></p>
  </div>
<?php else: $p = $result['profession']; ?>
  <div class="sim-summary panel panel--dark">
    <p class="eyebrow eyebrow--on-dark">[ <?= e(mb_strtoupper(t('sim.to'))) ?> ]</p>
    <h2 class="sim-summary__title"><?= e($p['name']) ?></h2>
    <p class="sim-summary__text"><?= e(t('sim.summary', ['h' => $result['hours_needed'], 'skill' => $p['skill'], 'target' => $money($result['target'])])) ?></p>
    <?php if ($result['stay_trend'] === 'decline' || $result['stay_trend'] === 'transform'): ?>
    <p class="sim-summary__risk"><?= icon('radar', 'sim-summary__risk-icon') ?><?= e(t('sim.stay_' . $result['stay_trend'], ['name' => $result['from_name']])) ?></p>
    <?php endif; ?>
  </div>

  <ul class="sim-cards" role="list">
    <?php foreach ($result['scenarios'] as $key => $s): ?>
    <li class="sim-card sim-card--<?= e($key) ?>">
      <h3 class="sim-card__title"><span class="sim-card__dot" aria-hidden="true"></span><?= e(t('sim.s_' . $key)) ?></h3>
      <p class="sim-card__lede"><?= e(t('sim.s_' . $key . '_p')) ?></p>
      <dl class="sim-card__facts">
        <div><dt><?= e(t('sim.f_switch')) ?></dt><dd><?= e($months($s['switch'] < Simulator::MONTHS ? $s['switch'] : null)) ?></dd></div>
        <div><dt><?= e(t('sim.f_min')) ?></dt><dd><?= e($money($s['min'])) ?></dd></div>
        <div><dt><?= e(t('sim.f_reserve')) ?></dt><dd class="<?= $s['reserve_ok'] ? 'sim-ok' : 'sim-warn' ?>"><span class="sim-flag" aria-hidden="true"><?= $s['reserve_ok'] ? '✓' : '!' ?></span><?= e($s['reserve_used'] > 0 ? t($s['reserve_ok'] ? 'sim.reserve_ok' : 'sim.reserve_short', ['v' => $money($s['reserve_used'])]) : t('sim.reserve_none')) ?></dd></div>
        <div><dt><?= e(t('sim.f_even')) ?></dt><dd><?= e($months($s['even'])) ?></dd></div>
      </dl>
      <ol class="sim-phases" aria-label="<?= e(t('sim.phases')) ?>">
        <?php foreach ($s['phases'] as [$phase, $start, $len]): if ($len < 1) { continue; } ?>
        <li class="sim-phases__seg sim-phases__seg--<?= e($phase) ?> sim-span-<?= (int) min(Simulator::MONTHS, $len) ?>"><span class="visually-hidden"><?= e(t('sim.ph_' . $phase)) ?>: <?= e(t('sim.from_month', ['a' => $start + 1, 'b' => min(Simulator::MONTHS, $start + $len)])) ?></span></li>
        <?php endforeach; ?>
      </ol>
      <form method="post" action="<?= e(url('/app/simulator/cil')) ?>" class="sim-card__form">
        <?= Csrf::field() ?>
        <?php foreach (['to', 'from', 'income', 'target', 'expenses', 'reserve', 'hours'] as $f): ?><input type="hidden" name="<?= $f ?>" value="<?= e((string) $in[$f]) ?>"><?php endforeach; ?>
        <input type="hidden" name="scenario" value="<?= e($key) ?>">
        <button class="btn btn--ghost btn--sm" type="submit"><?= icon('cil', 'btn__icon') ?><?= e(t('sim.to_goal')) ?></button>
      </form>
    </li>
    <?php endforeach; ?>
  </ul>
  <ul class="sim-legend sim-legend--phases" aria-hidden="true">
    <?php foreach (['learn', 'side', 'part', 'full'] as $ph): ?><li><span class="sim-legend__swatch sim-phases__seg--<?= $ph ?>"></span><?= e(t('sim.ph_' . $ph)) ?></li><?php endforeach; ?>
  </ul>

  <section class="panel sim-chart-panel" aria-labelledby="sim-chart-h">
    <h2 class="panel__title" id="sim-chart-h"><?= e(t('sim.chart')) ?></h2>
    <?= component('sim-chart', ['result' => $result, 'money' => $money]) ?>
    <p class="field__hint"><?= e(t('sim.disclaimer')) ?></p>
  </section>
<?php endif; ?>
</div>
