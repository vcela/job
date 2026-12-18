<header class="page-intro">
  <p class="eyebrow"><?= icon('radar', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('myradar.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('myradar.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('myradar.lede')) ?> <a href="<?= e(url('/ai-radar')) ?>"><?= e(t('myradar.all')) ?></a></p>
</header>

<form class="panel myradar-pick" method="post" action="<?= e(url('/app/muj-radar')) ?>">
  <?= csrf_field() ?>
  <?= component('field', ['name' => 'slug', 'label' => t('myradar.which'), 'type' => 'select', 'value' => $prof['slug'] ?? '', 'options' => $options]) ?>
  <div class="entity-form__bar"><button class="btn btn--primary btn--sm" type="submit"><?= e(t('form.save')) ?></button></div>
</form>

<?php if ($prof): ?>
<div class="detail-grid">
  <section class="panel" aria-labelledby="out-h">
    <h2 class="panel__title" id="out-h"><?= e(t('myradar.outlook', ['name' => $prof['name']])) ?></h2>
    <?= component('exposure', ['exp' => $prof['exp']]) ?>
    <p class="panel__text"><?= e($prof['summary']) ?></p>
    <p class="radar-meta"><strong><?= e(t('radar.t_' . $prof['trend'])) ?></strong> · <?= e(t('radar.h_' . $prof['horizon'])) ?></p>
    <h3 class="panel__sub"><?= e(t('myradar.have')) ?></h3>
    <?php if ($have): ?><ul class="check-list check-list--ok"><?php foreach ($have as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul>
    <?php else: ?><p class="panel__text"><?= e(t('myradar.have_none')) ?></p><?php endif; ?>
    <h3 class="panel__sub"><?= e(t('myradar.missing')) ?></h3>
    <?php if ($missing): ?><ul class="check-list"><?php foreach ($missing as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
    <?php else: ?><p class="panel__text"><?= e(t('myradar.missing_none')) ?></p><?php endif; ?>
    <a class="btn btn--ghost btn--sm" href="<?= e(url('/ai-radar/' . $prof['slug'])) ?>"><?= e(t('myradar.detail')) ?></a>
  </section>
  <div class="detail-grid__side">
    <section class="panel panel--dark" aria-labelledby="ai-h">
      <h2 class="panel__title" id="ai-h"><?= e(t('myradar.ai_takes')) ?></h2>
      <ul class="check-list check-list--dark"><?php foreach ($prof['ai'] as $a): ?><li><?= e($a) ?></li><?php endforeach; ?></ul>
    </section>
    <?php if ($safer): ?>
    <section class="panel" aria-labelledby="safe-h">
      <h2 class="panel__title" id="safe-h"><?= e(t('myradar.safer')) ?></h2>
      <ul class="mini-list"><?php foreach ($safer as $s): ?><li class="mini-list__item"><a href="<?= e(url('/ai-radar/' . $s['slug'])) ?>"><?= e($s['name']) ?></a><span class="badge"><?= e(t('radar.t_' . $s['trend'])) ?></span></li><?php endforeach; ?></ul>
      <a class="btn btn--accent btn--sm" href="<?= e(url('/app/cesty')) ?>"><?= e(t('myradar.to_paths')) ?></a>
    </section>
    <?php endif; ?>
    <?php if ($goalProf && $goalProf['slug'] !== $prof['slug']): ?>
    <section class="panel" aria-labelledby="goalr-h">
      <h2 class="panel__title" id="goalr-h"><?= e(t('myradar.goal', ['name' => $goalProf['name']])) ?></h2>
      <?= component('exposure', ['exp' => $goalProf['exp']]) ?>
      <p class="radar-meta"><strong><?= e(t('radar.t_' . $goalProf['trend'])) ?></strong></p>
    </section>
    <?php endif; ?>
  </div>
</div>
<?php else: ?>
  <p class="empty"><?= e(t('myradar.empty')) ?></p>
<?php endif; ?>
