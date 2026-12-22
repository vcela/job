<?php
// Career type result: two leading types, score bars and fitting professions. Props: scores, code, fits.
use App\Guide\Quizzes;

$scores = $props['scores'];
$lead = str_split(substr((string) $props['code'], 0, 2));
?>
<div class="type-card">
  <div class="type-card__lead">
    <?php foreach ($lead as $letter): [$name, $desc] = Quizzes::type($letter); ?>
    <div class="type-card__type">
      <p class="type-card__letter" aria-hidden="true"><?= e($letter) ?></p>
      <h3 class="type-card__name"><?= e($name) ?></h3>
      <p class="type-card__desc"><?= e($desc) ?></p>
    </div>
    <?php endforeach; ?>
  </div>
  <ul class="bars type-card__bars">
    <?php foreach ($scores as $letter => $v): ?>
    <li class="bars__row">
      <span class="bars__label"><?= e(Quizzes::typeName((string) $letter)) ?></span>
      <span class="bars__track"><span class="bars__fill bars__fill--<?= (int) round($v / 10) * 10 ?>"></span></span>
      <span class="bars__value"><?= (int) $v ?> %</span>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php if (!empty($props['fits'])): ?>
  <h3 class="type-card__h"><?= e(t('test.fits')) ?></h3>
  <ul class="type-card__fits">
    <?php foreach ($props['fits'] as $f): ?>
    <li><a class="chip type-card__fit type-card__fit--<?= e($f['trend']) ?>" href="<?= e(url('/ai-radar/' . $f['slug'])) ?>"><?= e($f['name']) ?></a></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</div>
