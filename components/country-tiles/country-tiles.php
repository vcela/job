<?php
// Props: countries (list), heading (h2|h3|null) for group titles; groups countries by region when grouped=true.
use App\Relocate\Relocate;

$countries = $props['countries'] ?? [];
$grouped = !empty($props['grouped']);
$h = $props['heading'] ?? 'h3';
$groups = $grouped ? Relocate::byRegion($countries) : ['' => $countries];
?>
<div class="country-tiles<?= $grouped ? ' country-tiles--grouped' : '' ?>">
  <?php foreach ($groups as $region => $list): if (!$list) { continue; } ?>
  <div class="country-tiles__group">
    <?php if ($region !== ''): ?><<?= $h ?> class="country-tiles__title"><?= e(t('relo.region_' . $region)) ?></<?= $h ?>><?php endif; ?>
    <ul class="country-tiles__list">
      <?php foreach ($list as $c): ?>
      <li class="country-tiles__item country-tiles__item--<?= e($c['access']) ?>">
        <a class="country-tiles__link" href="<?= e(url('/relokace/' . $c['code'])) ?>">
          <span class="country-tiles__stamp" aria-hidden="true"><?= e($c['short']) ?></span>
          <span class="country-tiles__body">
            <span class="country-tiles__name"><?= e($c['name']) ?></span>
            <span class="country-tiles__meta"><?= e(t('relo.access_' . $c['access'])) ?> · <?= e(t('relo.left_short', ['amount' => number_format(Relocate::leftover($c), 0, ',', ' ') . ' ' . $c['currency']])) ?></span>
          </span>
          <span class="country-tiles__arrow" aria-hidden="true">→</span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endforeach; ?>
</div>
