<?php
// Bubble chart: x = relative pay band (1–5), y = fun for you (0–100), r = future outlook.
$W = 720; $H = 440; $L = 56; $R = 24; $T = 20; $B = 52;
$pw = $W - $L - $R; $ph = $H - $T - $B;
$x = static fn(float $pay): float => $L + ($pay - 0.5) / 5 * $pw;
$y = static fn(float $fun): float => $T + (1 - $fun / 100) * $ph;
$r = static fn(int $future): float => 6 + $future / 100 * 12;
$all = $points;
if ($current) { $all[] = $current; }
// Spread bubbles that share a pay band so they do not sit on top of each other.
$seen = [];
$jitter = [];
foreach ($all as $i => $p) {
    $k = $p['pay'] . ':' . (int) round($p['fun'] / 8);
    $n = $seen[$k] = ($seen[$k] ?? -1) + 1;
    $jitter[$i] = $n === 0 ? 0 : (($n % 2 ? 1 : -1) * (int) ceil($n / 2) * 0.22);
}
$bands = ['close', 'hybrid', 'outside', 'current'];
// Direct labels only where they do not collide; the rest are named in the tooltip and the table.
$placed = [];
$showLabel = [];
$order = array_keys($all);
usort($order, static fn($a, $b) => ($all[$b]['band'] === 'current') <=> ($all[$a]['band'] === 'current') ?: $all[$b]['match'] <=> $all[$a]['match']);
foreach ($order as $i) {
    $p = $all[$i];
    $lx = $x($p['pay'] + $jitter[$i]);
    $ly = $y($p['fun']) - $r($p['future']) - 5;
    $w = min(22, mb_strlen($p['name'])) * 6.4;
    $ok = true;
    foreach ($placed as [$px, $py, $pw2]) {
        if (abs($px - $lx) < ($w + $pw2) / 2 + 6 && abs($py - $ly) < 16) {
            $ok = false;
            break;
        }
    }
    foreach ($all as $j => $q) {
        $qx = $x($q['pay'] + $jitter[$j]);
        $qy = $y($q['fun']);
        if ($j !== $i && abs($qx - $lx) < $w / 2 + $r($q['future']) && $ly > $qy - $r($q['future']) - 8 && $ly < $qy + $r($q['future']) + 8) {
            $ok = false;
            break;
        }
    }
    if ($ok) {
        $placed[] = [$lx, $ly, $w];
        $showLabel[$i] = true;
    }
}
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('cesty', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('paths.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('matrix.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('matrix.lede')) ?> <a href="<?= e(url('/app/cesty')) ?>">← <?= e(t('form.back')) ?></a></p>
</header>

<?php if (!$hasRiasec): ?><p class="notice"><?= e(t('matrix.need_quiz')) ?> <a href="<?= e(url('/app/dotazniky/discover')) ?>"><?= e(t('paths.do_discover')) ?></a></p><?php endif; ?>

<?php if (!$all): ?>
  <p class="empty"><?= e(t('paths.empty')) ?></p>
<?php else: ?>
<figure class="panel matrix">
  <ul class="matrix__legend">
    <?php foreach ($bands as $b): if ($b === 'current' && !$current) { continue; } ?>
    <li><span class="matrix__key matrix__key--<?= e($b) ?>" aria-hidden="true"></span><?= e($b === 'current' ? t('matrix.current') : t('paths.band_' . $b)) ?></li>
    <?php endforeach; ?>
    <li class="matrix__size"><?= e(t('matrix.size')) ?></li>
  </ul>
  <svg class="matrix__svg" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-labelledby="mx-title mx-desc">
    <title id="mx-title"><?= e(t('matrix.title')) ?></title>
    <desc id="mx-desc"><?= e(t('matrix.desc')) ?></desc>
    <?php foreach ([0, 25, 50, 75, 100] as $g): ?>
      <line class="matrix__grid" x1="<?= $L ?>" x2="<?= $W - $R ?>" y1="<?= $y($g) ?>" y2="<?= $y($g) ?>"></line>
      <text class="matrix__tick" x="<?= $L - 8 ?>" y="<?= $y($g) + 4 ?>" text-anchor="end"><?= $g ?></text>
    <?php endforeach; ?>
    <?php for ($i = 1; $i <= 5; $i++): ?>
      <text class="matrix__tick" x="<?= $x($i) ?>" y="<?= $H - $B + 20 ?>" text-anchor="middle"><?= str_repeat('●', $i) ?></text>
    <?php endfor; ?>
    <text class="matrix__axis" x="<?= $L + $pw / 2 ?>" y="<?= $H - 8 ?>" text-anchor="middle"><?= e(t('matrix.x')) ?></text>
    <text class="matrix__axis" transform="translate(16 <?= $T + $ph / 2 ?>) rotate(-90)" text-anchor="middle"><?= e(t('matrix.y')) ?></text>
    <text class="matrix__quad" x="<?= $W - $R - 6 ?>" y="<?= $T + 16 ?>" text-anchor="end"><?= e(t('matrix.sweet')) ?></text>
    <?php foreach ($all as $i => $p): $cx = $x($p['pay'] + $jitter[$i]); $cy = $y($p['fun']); ?>
    <a href="<?= e(url('/ai-radar/' . $p['slug'])) ?>" class="matrix__point">
      <title><?= e($p['name'] . ' · ' . t('matrix.tip', ['fun' => (string) $p['fun'], 'future' => (string) $p['future'], 'match' => (string) $p['match']])) ?></title>
      <?php if ($p['band'] === 'current'): ?>
        <rect class="matrix__dot matrix__dot--current" x="<?= $cx - $r($p['future']) ?>" y="<?= $cy - $r($p['future']) ?>" width="<?= 2 * $r($p['future']) ?>" height="<?= 2 * $r($p['future']) ?>" rx="3"></rect>
      <?php else: ?>
        <circle class="matrix__dot matrix__dot--<?= e($p['band']) ?>" cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r($p['future']) ?>"></circle>
      <?php endif; ?>
      <?php if (!empty($showLabel[$i])): ?><text class="matrix__label" x="<?= $cx ?>" y="<?= $cy - $r($p['future']) - 5 ?>" text-anchor="middle"><?= e(mb_strimwidth(preg_replace('/\/\S*/u', '', $p['name']), 0, 22, '…')) ?></text><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </svg>
  <figcaption class="matrix__note"><?= e(t('matrix.note')) ?></figcaption>
</figure>

<details class="panel matrix-table">
  <summary class="add-box__summary"><?= e(t('matrix.table')) ?></summary>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th scope="col"><?= e(t('matrix.col_name')) ?></th><th scope="col"><?= e(t('matrix.col_band')) ?></th><th scope="col"><?= e(t('matrix.x')) ?></th><th scope="col"><?= e(t('matrix.y')) ?></th><th scope="col"><?= e(t('matrix.col_future')) ?></th><th scope="col"><?= e(t('paths.match')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($all as $p): ?>
        <tr><th scope="row"><?= e($p['name']) ?></th><td><?= e($p['band'] === 'current' ? t('matrix.current') : t('paths.band_' . $p['band'])) ?></td><td><?= (int) $p['pay'] ?>/5</td><td><?= (int) $p['fun'] ?></td><td><?= (int) $p['future'] ?></td><td><?= (int) $p['match'] ?> %</td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</details>
<?php endif; ?>
