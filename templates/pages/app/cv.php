<header class="page-intro">
  <p class="eyebrow"><?= icon('cv', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('cv.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('cv.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('cv.lede')) ?></p>
</header>

<?= component('cvdoc-card') ?>

<?php if ($error): ?><p class="notice notice--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<?php if (!$available): ?>
  <p class="empty"><?= e(t('cv.unavailable')) ?></p>
<?php else: ?>
<div class="detail-grid">
  <section class="panel" aria-labelledby="cv-h">
    <h2 class="panel__title" id="cv-h"><?= e(t('cv.upload_title')) ?></h2>
    <form class="entity-form cv-form" method="post" action="<?= e(url('/app/cv')) ?>" enctype="multipart/form-data" data-cv-form>
      <?= csrf_field() ?>
      <div class="field">
        <label class="field__label" for="cv-file"><?= e(t('cv.file')) ?></label>
        <input class="field__input cv-form__file" id="cv-file" name="cv" type="file" accept=".pdf,.docx,.txt,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain" aria-describedby="cv-file-hint">
        <p class="field__hint" id="cv-file-hint"><?= e(t('cv.file_hint')) ?></p>
      </div>
      <p class="cv-form__or"><span><?= e(t('cv.or')) ?></span></p>
      <?= component('field', ['name' => 'text', 'id' => 'cv-text', 'label' => t('cv.paste'), 'type' => 'textarea', 'rows' => 8, 'hint' => t('cv.paste_hint'), 'attrs' => ['maxlength' => 20000]]) ?>
      <div class="entity-form__bar cv-form__bar">
        <button class="btn btn--accent" type="submit" data-busy-label="<?= e(t('cv.working')) ?>"<?= $left === 0 ? ' disabled' : '' ?>><?= e(t('cv.submit')) ?></button>
        <p class="field__hint" aria-live="polite"><?= e($left === 0 ? t('cv.err_limit') : t('cv.left', ['n' => $left])) ?></p>
      </div>
    </form>
  </section>
  <aside class="panel" aria-labelledby="cv-privacy">
    <h2 class="panel__title" id="cv-privacy"><?= e(t('cv.privacy_title')) ?></h2>
    <ul class="mini-list">
      <li class="mini-list__item"><?= e(t('cv.privacy_1')) ?></li>
      <li class="mini-list__item"><?= e(t('cv.privacy_2')) ?></li>
      <li class="mini-list__item"><?= e(t('cv.privacy_3')) ?></li>
    </ul>
    <a href="<?= e(url('/soukromi')) ?>"><?= e(t('cv.privacy_link')) ?></a>
  </aside>
</div>
<?php endif; ?>
