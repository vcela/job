<header class="page-intro">
  <p class="eyebrow"><?= icon('cv', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('aidocs.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('aidocs.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('aidocs.lede')) ?></p>
</header>

<?php if (!$hasKey): ?>
  <div class="panel">
    <p class="notice"><?= e(t('aidocs.unavailable')) ?></p>
    <a class="btn btn--ghost btn--sm" href="<?= e(url('/app/cv')) ?>"><?= e(t('aidocs.cv_link')) ?></a>
  </div>
<?php elseif (!$hasProfile): ?>
  <div class="panel">
    <p class="notice"><?= e(t('aidocs.no_profile')) ?></p>
    <a class="btn btn--accent btn--sm" href="<?= e(url('/app/profil')) ?>"><?= e(t('aidocs.fill_profile')) ?></a>
  </div>
<?php else: ?>
  <?= component('ai-form', ['form' => $form, 'jobs' => $jobs]) ?>
<?php endif; ?>

<section class="panel" aria-labelledby="aidocs-history">
  <h2 class="panel__title" id="aidocs-history"><?= e(t('aidocs.history')) ?></h2>
  <?php if (!$docs): ?>
    <p class="panel__text"><?= e(t('aidocs.history_empty')) ?></p>
  <?php else: ?>
    <ul class="mini-list">
      <?php foreach ($docs as $d): ?>
        <li class="mini-list__item">
          <a href="<?= e(url('/app/prizpusobit/' . $d['id'])) ?>"><?= e($d['title']) ?></a>
          <span class="badge"><?= e(t('aidocs.kind_' . $d['kind'])) ?></span>
          <time datetime="<?= e(str_replace(' ', 'T', $d['created_at'])) ?>Z"><?= e(format_date($d['created_at'])) ?></time>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
