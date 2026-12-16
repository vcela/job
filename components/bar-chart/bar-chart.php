<?php
// Accessible SVG bar chart; data = [['label' => string, 'n' => int], ...]
$data = $props['data'];
$max = max(1, ...array_map(static fn($d) => (int) $d['n'], $data ?: [['n' => 1]]));
$w = 100 / max(1, count($data));
?>
<figure class="bar-chart">
  <svg class="bar-chart__svg" viewBox="0 0 100 40" preserveAspectRatio="none" aria-hidden="true">
    <?php foreach ($data as $i => $d): $h = 38 * ((int) $d['n'] / $max); ?>
      <rect class="bar-chart__bar<?= $i === count($data) - 1 ? ' bar-chart__bar--last' : '' ?>" x="<?= round($i * $w + $w * 0.18, 3) ?>" y="<?= round(40 - $h, 3) ?>" width="<?= round($w * 0.64, 3) ?>" height="<?= round(max($h, 0.4), 3) ?>" rx="0.6"></rect>
    <?php endforeach; ?>
  </svg>
  <figcaption class="bar-chart__caption"><?= e($props['caption']) ?></figcaption>
  <table class="visually-hidden">
    <caption><?= e($props['caption']) ?></caption>
    <?php foreach ($data as $d): ?><tr><th scope="row"><?= e($d['label']) ?></th><td><?= (int) $d['n'] ?></td></tr><?php endforeach; ?>
  </table>
</figure>
