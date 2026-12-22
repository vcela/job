<?php
$o = $doc['output'];
$in = $doc['input'];
$have = count(array_filter($o['keywords'] ?? [], static fn($k) => $k['have']));
$total = count($o['keywords'] ?? []);
$again = url('/app/prizpusobit') . '?kind=cover_letter' . ($doc['job_id'] ? '&job=' . (int) $doc['job_id'] : '');
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('cv', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('aidocs.kind_cv_tailor'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e($doc['title']) ?></h1>
  <p class="page-intro__lede"><a href="<?= e(url('/app/prizpusobit')) ?>">← <?= e(t('aidocs.back')) ?></a></p>
  <a class="btn btn--accent page-intro__action" href="<?= e(url('/app/cv/dokument') . '?ai=' . (int) $doc['id']) ?>"><?= e(t('aidocs.open_pdf')) ?></a>
</header>
<p class="notice"><?= e(t('aidocs.check')) ?></p>

<div class="detail-grid">
  <div class="detail-grid__side">
    <section class="panel" aria-labelledby="ai-head-h">
      <h2 class="panel__title" id="ai-head-h"><?= e(t('aidocs.headline')) ?></h2>
      <div class="ai-preview" id="ai-summary" lang="<?= e($o['lang']) ?>">
        <p class="ai-preview__headline"><?= e($o['headline']) ?></p>
        <p><?= e($o['summary']) ?></p>
      </div>
      <button class="btn btn--ghost btn--sm" type="button" data-ai-copy="ai-summary" data-ai-copied="<?= e(t('aidocs.copied')) ?>" hidden><?= e(t('aidocs.copy')) ?></button>
    </section>

    <?php if (!empty($o['skills_order'])): ?>
    <section class="panel" aria-labelledby="ai-skills-h">
      <h2 class="panel__title" id="ai-skills-h"><?= e(t('aidocs.skills')) ?></h2>
      <ol class="chips">
        <?php foreach ($o['skills_order'] as $skill): ?><li class="chip chip--static"><?= e($skill) ?></li><?php endforeach; ?>
      </ol>
    </section>
    <?php endif; ?>

    <?php if (!empty($o['experience'])): ?>
    <section class="panel" aria-labelledby="ai-exp-h">
      <h2 class="panel__title" id="ai-exp-h"><?= e(t('aidocs.experience')) ?></h2>
      <?php foreach ($o['experience'] as $row): ?>
        <article class="ai-preview">
          <h3 class="panel__sub"><?= e(implode(' · ', array_filter([$row['title'], $row['company'], $row['period']]))) ?></h3>
          <?php if ($row['bullets']): ?>
            <p class="ai-preview__label"><?= e(t('aidocs.before')) ?></p>
            <p><?= e($row['original']) ?></p>
            <p class="ai-preview__label"><?= e(t('aidocs.after')) ?></p>
            <ul class="ai-preview__bullets" lang="<?= e($o['lang']) ?>"><?php foreach ($row['bullets'] as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul>
          <?php elseif (trim($row['original']) === ''): ?>
            <p><?= e(t('aidocs.no_description')) ?> <a href="<?= e(url('/app/profil')) ?>#s-experience"><?= e(t('aidocs.fill_profile')) ?></a></p>
          <?php else: ?>
            <p><?= e($row['original']) ?></p>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>
  </div>

  <div class="detail-grid__side">
    <?php if ($total): ?>
    <section class="panel" aria-labelledby="ai-kw-h">
      <h2 class="panel__title" id="ai-kw-h"><?= e(t('aidocs.keywords')) ?></h2>
      <div class="meter">
        <progress class="meter__bar" max="<?= $total ?>" value="<?= $have ?>" aria-labelledby="ai-kw-l"></progress>
        <span class="meter__label" id="ai-kw-l"><?= e(t('aidocs.coverage', ['have' => $have, 'total' => $total])) ?></span>
      </div>
      <ul class="chips">
        <?php foreach ($o['keywords'] as $k): ?>
          <li class="chip chip--static<?= $k['have'] ? ' ai-preview__hit' : '' ?>"><?= $k['have'] ? '<span aria-hidden="true">✓&nbsp;</span>' : '' ?><?= e($k['word']) ?><span class="visually-hidden"> (<?= e(t($k['have'] ? 'aidocs.have' : 'aidocs.missing')) ?>)</span></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <?php if (!empty($o['gaps'])): ?>
    <section class="panel" aria-labelledby="ai-gap-h">
      <h2 class="panel__title" id="ai-gap-h"><?= e(t('aidocs.gaps')) ?></h2>
      <p class="panel__text"><?= e(t('aidocs.gaps_lede')) ?></p>
      <ul class="timeline">
        <?php foreach ($o['gaps'] as $g): ?>
          <li class="timeline__item"><span class="timeline__what"><?= e($g['skill']) ?></span><span class="timeline__note"><?= e($g['tip']) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <a class="btn btn--ghost btn--sm" href="<?= e(url('/app/cil')) ?>"><?= e(t('aidocs.goal_link')) ?></a>
    </section>
    <?php endif; ?>

    <section class="panel">
      <a class="btn btn--primary btn--sm" href="<?= e($again) ?>"><?= e(t('aidocs.next_letter')) ?></a>
    </section>
    <form method="post" action="<?= e(url('/app/prizpusobit/' . $doc['id'] . '/smazat')) ?>" data-confirm="<?= e(t('form.delete_confirm')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn--danger btn--sm" type="submit"><?= e(t('form.delete')) ?></button>
    </form>
  </div>
</div>
