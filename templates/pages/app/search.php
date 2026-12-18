<?php
$jobs = $result['jobs'] ?? [];
$countryOptions = ['' => t('search.any_country')] + array_slice(country_options(false), 0, null, true);
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('hledani', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('search.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('search.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('search.lede')) ?></p>
</header>

<form class="panel search-form" method="get" action="<?= e(url('/app/hledani')) ?>" role="search">
  <?= component('field', ['name' => 'q', 'label' => t('search.q'), 'value' => $form['q'], 'required' => true, 'class' => 'search-form__q', 'attrs' => ['minlength' => '2', 'maxlength' => '120', 'placeholder' => t('search.q_ph'), 'autocomplete' => 'off']]) ?>
  <?= component('field', ['name' => 'zeme', 'label' => t('search.country'), 'type' => 'select', 'value' => $form['zeme'], 'options' => $countryOptions]) ?>
  <?= component('field', ['name' => 'misto', 'label' => t('search.place'), 'value' => $form['misto'], 'optional' => true, 'attrs' => ['maxlength' => '120']]) ?>
  <label class="field field--check search-form__remote"><input type="checkbox" name="remote" value="1"<?= $form['remote'] === '1' ? ' checked' : '' ?>> <?= e(t('search.remote')) ?></label>
  <div class="search-form__bar"><button class="btn btn--accent" type="submit"><?= e(t('search.go')) ?></button></div>
</form>

<?php if ($limited): ?>
  <p class="notice notice--error" role="alert"><?= e(t('search.limited')) ?></p>
<?php endif; ?>

<?php if ($result !== null): ?>
<section class="search-results" aria-labelledby="res-h">
  <div class="search-results__head">
    <h2 id="res-h"><?= e(t('search.found', ['n' => (string) count($jobs)])) ?></h2>
    <?php if (!$isSaved): ?>
    <form method="post" action="<?= e(url('/app/hledani/hlidat')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="q" value="<?= e($query->q) ?>">
      <input type="hidden" name="zeme" value="<?= e((string) $query->country) ?>">
      <input type="hidden" name="misto" value="<?= e($query->location) ?>">
      <input type="hidden" name="remote" value="<?= $query->remote ? '1' : '' ?>">
      <button class="btn btn--ghost btn--sm" type="submit"><?= icon('notifikace', 'btn__icon') ?><?= e(t('search.watch')) ?></button>
    </form>
    <?php else: ?>
      <span class="badge"><?= e(t('search.is_watched')) ?></span>
    <?php endif; ?>
  </div>
  <p class="search-results__meta">
    <?php if ($result['sources']): ?>
      <?= e(t('search.sources', ['list' => implode(', ', array_map(static fn($k) => $labels[$k] ?? $k, $result['sources']))])) ?>
    <?php else: ?>
      <?= e(t('search.no_sources')) ?>
    <?php endif; ?>
    <?php if ($hasProfile): ?> <?= e(t('search.sorted')) ?><?php else: ?> <a href="<?= e(url('/app/profil')) ?>"><?= e(t('search.fill_profile')) ?></a><?php endif; ?>
  </p>
  <?php if ($result['errors']): ?>
    <p class="notice"><?= e(t('search.some_failed', ['list' => implode(', ', array_map(static fn($k) => $labels[$k] ?? $k, array_keys($result['errors'])))])) ?></p>
  <?php endif; ?>
  <?php if (!$jobs): ?>
    <p class="empty"><?= e(t('search.empty')) ?></p>
  <?php else: ?>
  <ul class="offer-list">
    <?php foreach ($jobs as $j): ?><?= component('offer-card', ['job' => $j, 'labels' => $labels, 'showScore' => $hasProfile]) ?><?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="panel" id="ulozena" aria-labelledby="saved-h">
  <h2 class="panel__title" id="saved-h"><?= e(t('search.saved')) ?></h2>
  <?php if (!$saved): ?>
    <p class="panel__text"><?= e(t('search.saved_empty')) ?></p>
  <?php else: ?>
  <ul class="mini-list">
    <?php foreach ($saved as $s): ?>
    <li class="mini-list__item">
      <a href="<?= e(url('/app/hledani?' . \App\Repos\SavedSearches::params(\App\Repos\SavedSearches::toQuery($s)))) ?>"><?= e($s['name']) ?></a>
      <span class="saved-actions">
        <form method="post" action="<?= e(url('/app/hledani/' . $s['id'] . '/upozorneni')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn--ghost btn--sm" type="submit" aria-pressed="<?= $s['notify'] ? 'true' : 'false' ?>"><?= e($s['notify'] ? t('search.notify_on') : t('search.notify_off')) ?><span class="visually-hidden">: <?= e($s['name']) ?></span></button>
        </form>
        <form method="post" action="<?= e(url('/app/hledani/' . $s['id'] . '/smazat')) ?>" data-confirm="<?= e(t('form.delete_confirm')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn--danger btn--sm" type="submit"><?= e(t('form.delete')) ?><span class="visually-hidden">: <?= e($s['name']) ?></span></button>
        </form>
      </span>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
