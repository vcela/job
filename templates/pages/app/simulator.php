<?php
$sel = static fn(bool $on): string => $on ? ' selected' : '';
$num = static fn(string $name, int $value, string $hint = '') => [$name, $value, $hint];
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('simulator', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('sim.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('sim.h1')) ?></h1>
  <p class="page-intro__lede"><?= e(t('sim.lede')) ?></p>
</header>

<div class="sim-layout">
  <form class="panel sim-form" method="get" action="<?= e(url('/app/simulator')) ?>" data-sim-form>
    <h2 class="panel__title"><?= e(t('sim.inputs')) ?></h2>
    <div class="field">
      <label class="field__label" for="sim-to"><?= e(t('sim.to')) ?></label>
      <select class="field__input" id="sim-to" name="to" required>
        <option value=""><?= e(t('sim.choose')) ?></option>
        <?php foreach ($names as $slug => $n): ?><option value="<?= e($slug) ?>"<?= $sel($in['to'] === $slug) ?>><?= e($n) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label class="field__label" for="sim-from"><?= e(t('sim.from')) ?></label>
      <select class="field__input" id="sim-from" name="from">
        <option value=""><?= e(t('sim.from_unknown')) ?></option>
        <?php foreach ($names as $slug => $n): ?><option value="<?= e($slug) ?>"<?= $sel($in['from'] === $slug) ?>><?= e($n) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="field sim-range">
      <label class="field__label" for="sim-hours"><?= e(t('sim.hours')) ?> <output class="sim-range__out" for="sim-hours" data-sim-out="hours"><?= (int) $in['hours'] ?></output> h</label>
      <input class="sim-range__input" type="range" id="sim-hours" name="hours" min="1" max="40" step="1" value="<?= (int) $in['hours'] ?>">
    </div>
    <?php foreach ([['income', 'sim.income'], ['target', 'sim.target'], ['expenses', 'sim.expenses'], ['reserve', 'sim.reserve']] as [$f, $label]): ?>
    <div class="field">
      <label class="field__label" for="sim-<?= $f ?>"><?= e(t($label, ['c' => $in['currency']])) ?></label>
      <input class="field__input" id="sim-<?= $f ?>" name="<?= $f ?>" inputmode="numeric" pattern="[0-9 ]*" maxlength="10" value="<?= $f === 'target' && $in['target'] === 0 ? '' : (int) $in[$f] ?>"<?= $f === 'target' ? ' placeholder="' . e(t('sim.target_auto')) . '"' : '' ?>>
    </div>
    <?php endforeach; ?>
    <button class="btn btn--accent sim-form__submit" type="submit" data-sim-submit><?= e(t('sim.run')) ?></button>
    <p class="field__hint"><?= e(t('sim.private')) ?></p>
  </form>

  <?php require ROOT . '/templates/partials/sim-result.php'; ?>
</div>
