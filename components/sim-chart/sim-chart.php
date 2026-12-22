<?php
/** Income per month: three scenarios and staying. $props: result (Simulator::run), money (formatter). */
use App\Guide\Simulator;

$r = $props['result'];
$money = $props['money'];
$w = 720; $h = 300; $l = 64; $right = 120; $top = 16; $bottom = 34;
$pw = $w - $l - $right; $ph = $h - $top - $bottom;
$max = max(1, $r['max']) * 1.1;
$step = (float) (10 ** floor(log10($max / 4)));
foreach ([1, 2, 2.5, 5, 10] as $m) {
    if ($max / ($step * $m) <= 5) { $step *= $m; break; }
}
$x = static fn(int $m): float => round($l + $pw * $m / (Simulator::MONTHS - 1), 1);
$y = static fn(int $v): float => round($top + $ph - $ph * $v / $max, 1);
$series = ['stay' => $r['stay']];
foreach ($r['scenarios'] as $k => $s) { $series[$k] = $s['series']; }
$labels = [];
foreach ($series as $k => $vals) { $labels[$k] = $y($vals[Simulator::MONTHS - 1]); }
asort($labels);
$prev = -INF;
foreach ($labels as $k => $ly) { $labels[$k] = max($ly, $prev + 18); $prev = $labels[$k]; }
$name = static fn(string $k): string => $k === 'stay' ? t('sim.stay') : t('sim.s_' . $k);
?>
<figure class="sim-chart">
  <ul class="sim-legend" aria-label="<?= e(t('sim.legend')) ?>">
    <?php foreach (array_keys($series) as $k): ?><li><span class="sim-legend__line sim-chart__stroke--<?= $k ?>"></span><?= e($name($k)) ?></li><?php endforeach; ?>
  </ul>
  <svg class="sim-chart__svg" viewBox="0 0 <?= $w ?> <?= $h ?>" role="img" aria-labelledby="sim-chart-desc">
    <desc id="sim-chart-desc"><?= e(t('sim.chart_desc')) ?></desc>
    <?php for ($v = 0; $v <= $max; $v += $step): ?>
    <line class="sim-chart__grid" x1="<?= $l ?>" x2="<?= $l + $pw ?>" y1="<?= $y((int) $v) ?>" y2="<?= $y((int) $v) ?>"/>
    <text class="sim-chart__tick" x="<?= $l - 8 ?>" y="<?= $y((int) $v) + 4 ?>" text-anchor="end"><?= e(number_format($v / 1000, $step < 1000 ? 1 : 0, ',', ' ')) ?>k</text>
    <?php endfor; ?>
    <?php foreach ([0, 6, 12, 18, 24, 30, 35] as $m): ?>
    <text class="sim-chart__tick" x="<?= $x($m) ?>" y="<?= $h - 12 ?>" text-anchor="middle"><?= $m + 1 ?></text>
    <?php endforeach; ?>
    <text class="sim-chart__tick" x="<?= $l + $pw ?>" y="<?= $h ?>" text-anchor="end"><?= e(t('sim.axis_month')) ?></text>
    <?php foreach ($series as $k => $vals): $pts = []; foreach ($vals as $m => $v) { $pts[] = $x($m) . ',' . $y($v); } ?>
    <polyline class="sim-chart__line sim-chart__stroke--<?= $k ?>" points="<?= implode(' ', $pts) ?>"/>
    <text class="sim-chart__label" x="<?= $l + $pw + 8 ?>" y="<?= $labels[$k] + 4 ?>"><?= e($name($k)) ?></text>
    <?php endforeach; ?>
    <?php foreach ($r['stay'] as $m => $_): ?>
    <rect class="sim-chart__hit" x="<?= $x($m) - $pw / 70 ?>" y="<?= $top ?>" width="<?= round($pw / 35, 1) ?>" height="<?= $ph ?>"><title><?= e(t('sim.month_n', ['n' => $m + 1])) ?>&#10;<?php foreach ($series as $k => $vals): ?><?= e($name($k) . ': ' . $money($vals[$m])) ?>&#10;<?php endforeach; ?></title></rect>
    <?php endforeach; ?>
  </svg>
  <details class="sim-chart__table">
    <summary><?= e(t('sim.table')) ?></summary>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th scope="col"><?= e(t('sim.axis_month')) ?></th><?php foreach (array_keys($series) as $k): ?><th scope="col"><?= e($name($k)) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ([0, 3, 6, 9, 12, 18, 24, 30, 35] as $m): ?>
          <tr><th scope="row"><?= $m + 1 ?></th><?php foreach ($series as $vals): ?><td><?= e($money($vals[$m])) ?></td><?php endforeach; ?></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </details>
</figure>
