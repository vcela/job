<?php
/** Personal ikigai map. $props: data (circles => items), levels (circle => 0–3), compact (bool). */
use App\Repos\Ikigai;

$data = $props['data'];
$levels = $props['levels'];
$compact = !empty($props['compact']);
$pos = ['love' => [200, 130], 'good_at' => [130, 200], 'world_needs' => [270, 200], 'paid_for' => [200, 270]];
$desc = implode(', ', array_map(static fn($c) => t('ikigai.' . $c . '_t') . ': ' . count($data[$c]), Ikigai::CIRCLES));
?>
<figure class="ikigai-map<?= $compact ? ' ikigai-map--compact' : '' ?>">
  <svg class="ikigai-map__svg" viewBox="0 0 400 400" role="img" aria-label="<?= e(t('dash.map') . '. ' . $desc) ?>">
    <?php foreach (Ikigai::CIRCLES as $c): [$cx, $cy] = $pos[$c]; ?>
    <circle class="ikigai-map__c ikigai-map__c--<?= e(str_replace('_', '-', $c)) ?> ikigai-map__c--l<?= (int) $levels[$c] ?>" cx="<?= $cx ?>" cy="<?= $cy ?>" r="105"></circle>
    <?php endforeach; ?>
    <circle class="ikigai-map__core<?= min($levels) >= 2 ? ' ikigai-map__core--lit' : '' ?>" cx="200" cy="200" r="28"></circle>
    <text class="ikigai-map__core-label<?= min($levels) >= 2 ? ' ikigai-map__core-label--lit' : '' ?>" x="200" y="205" text-anchor="middle">ikigai</text>
  </svg>
  <?php if (!$compact): ?>
  <div class="ikigai-map__lists">
    <?php foreach (Ikigai::CIRCLES as $c): ?>
    <section class="ikigai-map__list ikigai-map__list--<?= e(str_replace('_', '-', $c)) ?>" aria-labelledby="map-<?= e($c) ?>">
      <h3 class="ikigai-map__list-title" id="map-<?= e($c) ?>"><?= e(t('ikigai.' . $c . '_t')) ?> <span class="ikigai-map__n"><?= count($data[$c]) ?></span></h3>
      <?php if ($data[$c]): ?>
      <ul class="ikigai-map__items"><?php foreach ($data[$c] as $item): ?><li><?= e($item) ?></li><?php endforeach; ?></ul>
      <?php else: ?><p class="ikigai-map__empty"><?= e(t('ikigai.empty_circle')) ?></p><?php endif; ?>
    </section>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <ul class="ikigai-map__legend">
    <?php foreach (Ikigai::CIRCLES as $c): ?>
    <li class="ikigai-map__key ikigai-map__key--<?= e(str_replace('_', '-', $c)) ?>"><?= e(t('ikigai.' . $c . '_t')) ?> <span class="ikigai-map__n"><?= count($data[$c]) ?></span></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</figure>
