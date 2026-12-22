<?php
// Props: c (country), heading (h2|h3), target (bool), hint (array|null).
use App\Relocate\Relocate;

$c = $props['c'];
$h = $props['heading'] ?? 'h2';
$hint = $props['hint'] ?? null;
$left = Relocate::leftover($c);
?>
<article class="country-card country-card--<?= e($c['access']) ?><?= !empty($props['target']) ? ' country-card--target' : '' ?>">
  <p class="country-card__stamp" aria-hidden="true"><?= e($c['short']) ?></p>
  <<?= $h ?> class="country-card__title"><a class="country-card__link" href="<?= e(url('/relokace/' . $c['code'])) ?>"><?= e($c['name']) ?></a></<?= $h ?>>
  <p class="country-card__tags">
    <span class="country-card__access"><?= e(t('relo.access_' . $c['access'])) ?></span>
    <?php if (!empty($props['target'])): ?><span class="country-card__mine"><?= e(t('relo.my_target')) ?></span><?php endif; ?>
  </p>
  <p class="country-card__summary"><?= e($c['summary']) ?></p>
  <dl class="country-card__facts">
    <div><dt><?= e(t('relo.net')) ?></dt><dd><?= e(money_range($c['net'][0], $c['net'][1], $c['currency'])) ?></dd></div>
    <div><dt><?= e(t('relo.cost', ['city' => $c['capital']])) ?></dt><dd><?= e(money_range($c['cost'][0], $c['cost'][1], $c['currency'])) ?></dd></div>
    <div><dt><?= e(t('relo.leftover')) ?></dt><dd class="country-card__left">≈ <?= e(number_format($left, 0, ',', ' ') . ' ' . $c['currency']) ?></dd></div>
  </dl>
  <?php if ($hint): ?><p class="country-card__hint country-card__hint--<?= e($hint['verdict']) ?>"><?= e(t('relo.hint_' . $hint['verdict'], ['amount' => number_format($hint['amount'], 0, ',', ' ') . ' ' . $c['currency']])) ?></p><?php endif; ?>
</article>
