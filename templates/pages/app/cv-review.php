<?php
$check = static fn(bool $on): string => $on ? ' checked' : '';
$skillsByKind = ['hard' => [], 'soft' => []];
foreach ($items['skills'] as $i => $s) {
    $skillsByKind[$s['kind']][$i] = $s;
}
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('cv', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('cv.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('cv.review_title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('cv.review_lede')) ?></p>
</header>

<form class="profile-form" method="post" action="<?= e(url('/app/cv/nahled')) ?>">
  <?= csrf_field() ?>

  <?php if ($items['headline'] || $items['location']): ?>
  <section class="panel" aria-labelledby="r-basic">
    <h2 class="panel__title" id="r-basic"><?= e(t('profile.s_basic')) ?></h2>
    <?php foreach (['headline', 'location'] as $k): if (!$items[$k]) continue; $current = (string) ($profile[$k] ?? ''); ?>
    <div class="field field--check">
      <input id="r-<?= $k ?>" type="checkbox" name="<?= $k ?>" value="1"<?= $check($current === '') ?>>
      <label for="r-<?= $k ?>"><strong><?= e(t('profile.' . $k)) ?>:</strong> <?= e($items[$k]) ?>
        <?php if ($current !== '' && $current !== $items[$k]): ?><br><span class="field__hint"><?= e(t('cv.replaces', ['old' => $current])) ?></span><?php endif; ?></label>
    </div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if ($items['skills']): ?>
  <section class="panel" aria-labelledby="r-skills">
    <h2 class="panel__title" id="r-skills"><?= e(t('cv.skills')) ?></h2>
    <?php foreach ($skillsByKind as $kind => $list): if (!$list) continue; ?>
    <fieldset class="choice">
      <legend class="field__label"><?= e(t('cv.kind_' . $kind)) ?></legend>
      <div class="choice__list">
        <?php foreach ($list as $i => $s): $dup = in_array(mb_strtolower($s['name']), $haveSkills, true); ?>
        <label class="choice__item"><input type="checkbox" name="skills[]" value="<?= (int) $i ?>"<?= $check(!$dup) ?><?= $dup ? ' disabled' : '' ?>><span><?= e($s['name']) ?> · <?= (int) $s['level'] ?>/5<?= $s['years'] !== null ? ' · ' . e(t('cv.years', ['n' => $s['years']])) : '' ?><?= $dup ? ' · ' . e(t('cv.already')) : '' ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if ($items['languages']): ?>
  <section class="panel" aria-labelledby="r-lang">
    <h2 class="panel__title" id="r-lang"><?= e(t('cv.languages')) ?></h2>
    <div class="choice__list">
      <?php foreach ($items['languages'] as $i => $l): $old = $haveLangs[mb_strtolower($l['lang'])] ?? null; ?>
      <label class="choice__item"><input type="checkbox" name="languages[]" value="<?= (int) $i ?>"<?= $check($old === null) ?>><span><?= e($l['lang']) ?> · <?= e($l['cefr']) ?><?= $old !== null && $old !== $l['cefr'] ? ' ' . e(t('cv.lang_was', ['v' => $old])) : '' ?></span></label>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($items['interests']): ?>
  <section class="panel" aria-labelledby="r-int">
    <h2 class="panel__title" id="r-int"><?= e(t('cv.interests')) ?></h2>
    <div class="choice__list">
      <?php foreach ($items['interests'] as $i => $s): $dup = in_array(mb_strtolower($s['name']), $haveInterests, true); ?>
      <label class="choice__item"><input type="checkbox" name="interests[]" value="<?= (int) $i ?>"<?= $check(!$dup) ?><?= $dup ? ' disabled' : '' ?>><span><?= e($s['name']) ?><?= $dup ? ' · ' . e(t('cv.already')) : '' ?></span></label>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($items['experience']): ?>
  <section class="panel" aria-labelledby="r-exp">
    <h2 class="panel__title" id="r-exp"><?= e(t('cv.experience')) ?></h2>
    <p class="panel__text"><?= e(t('cv.experience_note')) ?></p>
    <ul class="mini-list">
      <?php foreach ($items['experience'] as $i => $x): ?>
      <li class="mini-list__item"><label class="choice__item"><input type="checkbox" name="experience[]" value="<?= (int) $i ?>" checked><span><strong><?= e($x['title']) ?></strong><?= $x['company'] ? ', ' . e($x['company']) : '' ?></span></label><?php if ($x['period']): ?><span class="field__hint"><?= e($x['period']) ?></span><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <div class="profile-form__bar cv-review__bar">
    <a class="btn btn--ghost" href="<?= e(url('/app/cv')) ?>"><?= e(t('cv.again')) ?></a>
    <button class="btn btn--accent" type="submit"><?= e(t('cv.save')) ?></button>
  </div>
</form>
