<?php
use App\Core\Auth;
use App\Radar\Radar;

$shown = array_sum(array_map('count', $groups));
?>
<section class="page-head">
  <p class="eyebrow"><?= icon('radar', 'eyebrow__icon') ?>[ AI RADAR ]</p>
  <h1 class="page-head__title"><?= e(t('radar.h1')) ?></h1>
  <p class="page-head__lede"><?= e(t('radar.lede')) ?></p>
  <p class="radar-meta"><?= e(t('radar.count', ['n' => $total, 'date' => format_date(Radar::REVIEWED)])) ?> · <a href="#metodika"><?= e(t('radar.method_title')) ?></a></p>
</section>

<form class="radar-filter" method="get" action="<?= e(url('/ai-radar')) ?>" role="search" aria-label="<?= e(t('radar.filter')) ?>">
  <div class="field radar-filter__q">
    <label class="field__label" for="rq"><?= e(t('radar.search')) ?></label>
    <input class="field__input" id="rq" name="q" type="search" maxlength="60" value="<?= e($q) ?>">
  </div>
  <div class="field">
    <label class="field__label" for="robor"><?= e(t('radar.cat')) ?></label>
    <select class="field__input" id="robor" name="obor">
      <option value=""><?= e(t('radar.all')) ?></option>
      <?php foreach (Radar::CATEGORIES as $c): ?><option value="<?= e($c) ?>"<?= $cat === $c ? ' selected' : '' ?>><?= e(t('radar.c_' . $c)) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="field">
    <label class="field__label" for="rvyhled"><?= e(t('radar.trend')) ?></label>
    <select class="field__input" id="rvyhled" name="vyhled">
      <option value=""><?= e(t('radar.all')) ?></option>
      <?php foreach (Radar::TRENDS as $tr): ?><option value="<?= e($tr) ?>"<?= $trend === $tr ? ' selected' : '' ?>><?= e(t('radar.t_' . $tr)) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="radar-filter__actions">
    <button class="btn btn--primary" type="submit"><?= e(t('radar.apply')) ?></button>
    <?php if ($filtered): ?><a class="btn btn--ghost" href="<?= e(url('/ai-radar')) ?>"><?= e(t('radar.reset')) ?></a><?php endif; ?>
  </div>
</form>

<?php $catCounts = array_count_values(array_column(Radar::all(), 'cat')); ?>
<nav class="radar-chips" aria-label="<?= e(t('radar.chips')) ?>">
  <ul class="radar-chips__list">
    <?php foreach (Radar::CATEGORIES as $c): if (empty($catCounts[$c])) continue; ?>
    <li><a class="chip radar-chips__chip<?= $cat === $c ? ' chip--accent' : '' ?>" href="<?= e(url('/ai-radar') . '?obor=' . $c) ?>"<?= $cat === $c ? ' aria-current="page"' : '' ?>><?= e(t('radar.c_' . $c)) ?> <span class="radar-chips__n"><?= (int) $catCounts[$c] ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</nav>

<?php if ($shown === 0): ?>
  <p class="empty"><?= e(t('radar.none')) ?></p>
<?php endif; ?>

<?php foreach ($groups as $tr => $items): if (!$items) continue; ?>
<section class="section section--tight radar-group" aria-labelledby="g-<?= e($tr) ?>">
  <div class="radar-group__head">
    <h2 class="radar-group__title radar-group__title--<?= e($tr) ?>" id="g-<?= e($tr) ?>"><?= e(t('radar.t_' . $tr)) ?> <span class="radar-group__n"><?= count($items) ?></span></h2>
    <p class="radar-group__desc"><?= e(t('radar.td_' . $tr)) ?></p>
  </div>
  <div class="grid grid--3">
    <?php foreach ($items as $p): ?><?= component('radar-card', ['p' => $p, 'heading' => 'h3']) ?><?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>

<?= component('radar-method') ?>

<section class="section section--tight">
  <div class="card-dark radar-cta">
    <h2 class="radar-cta__title"><?= e(t('radar.cta_title')) ?></h2>
    <p><?= e(t('radar.cta_text')) ?></p>
    <?php if (Auth::check()): ?>
      <a class="btn btn--accent" href="<?= e(url('/app')) ?>"><?= e(t('radar.cta_app')) ?></a>
    <?php else: ?>
      <a class="btn btn--accent" href="<?= e(url('/registrace')) ?>"><?= e(t('radar.cta')) ?></a>
    <?php endif; ?>
  </div>
</section>
