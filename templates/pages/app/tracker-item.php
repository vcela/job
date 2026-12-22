<?php
use App\Repos\Tracker;

$statusOptions = [];
foreach (Tracker::STATUSES as $s) {
    $statusOptions[$s] = t('tracker.s_' . $s);
}
$outcomeOptions = ['' => t('form.none')];
foreach (Tracker::OUTCOMES as $o) {
    $outcomeOptions[$o] = t('tracker.o_' . $o);
}
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('tracker', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('tracker.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e($item['title']) ?></h1>
  <p class="page-intro__lede">
    <a href="<?= e(url('/app/tracker')) ?>#item-<?= (int) $item['id'] ?>">← <?= e(t('tracker.board')) ?></a>
    <?php if ($item['company']): ?> · <?= e($item['company']) ?><?php endif; ?>
  </p>
</header>

<div class="detail-grid">
  <section class="panel" aria-labelledby="edit-h">
    <h2 class="panel__title" id="edit-h"><?= e(t('tracker.detail')) ?></h2>
    <form class="entity-form" method="post" action="<?= e(url('/app/tracker/' . $item['id'])) ?>">
      <?= csrf_field() ?>
      <div class="form-grid">
        <?= component('field', ['name' => 'title', 'label' => t('tracker.add_title'), 'value' => $item['title'], 'required' => true, 'class' => 'field--wide', 'attrs' => ['maxlength' => 200]]) ?>
        <?= component('field', ['name' => 'status', 'label' => t('tracker.status'), 'type' => 'select', 'options' => $statusOptions, 'value' => $item['status']]) ?>
        <?= component('field', ['name' => 'outcome', 'label' => t('tracker.outcome'), 'type' => 'select', 'options' => $outcomeOptions, 'value' => (string) $item['outcome'], 'hint' => t('tracker.outcome_hint')]) ?>
        <?= component('field', ['name' => 'event_note', 'label' => t('tracker.event_note'), 'optional' => true, 'class' => 'field--wide', 'attrs' => ['maxlength' => 300]]) ?>
        <?= component('field', ['name' => 'next_action', 'label' => t('tracker.next_action'), 'value' => (string) $item['next_action'], 'optional' => true, 'attrs' => ['maxlength' => 200]]) ?>
        <?= component('field', ['name' => 'next_action_at', 'label' => t('tracker.next_action_at'), 'type' => 'date', 'value' => (string) $item['next_action_at'], 'optional' => true]) ?>
        <?= component('field', ['name' => 'notes', 'label' => t('form.notes'), 'type' => 'textarea', 'rows' => 5, 'value' => (string) $item['notes'], 'optional' => true, 'class' => 'field--wide']) ?>
      </div>
      <div class="entity-form__bar"><button class="btn btn--accent" type="submit"><?= e(t('form.save')) ?></button></div>
    </form>
  </section>

  <div class="detail-grid__side">
    <?php if ($item['job_id']): ?><section class="panel"><a class="btn btn--accent btn--sm" href="<?= e(url('/app/prizpusobit') . '?job=' . (int) $item['job_id']) ?>"><?= e(t('aidocs.link')) ?></a></section><?php endif; ?>
    <?php if ($item['job_url']): ?>
    <section class="panel">
      <a class="btn btn--ghost btn--sm" href="<?= e($item['job_url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(t('jobs.open')) ?> ↗</a>
      <?php if ($item['job_id']): ?><a class="btn btn--ghost btn--sm" href="<?= e(url('/app/nabidky/' . $item['job_id'])) ?>"><?= e(t('tracker.job')) ?></a><?php endif; ?>
    </section>
    <?php endif; ?>
    <section class="panel" aria-labelledby="hist-h">
      <h2 class="panel__title" id="hist-h"><?= e(t('tracker.history')) ?></h2>
      <ol class="timeline">
        <?php foreach ($history as $h): ?>
        <li class="timeline__item">
          <time class="timeline__date" datetime="<?= e(str_replace(' ', 'T', $h['created_at'])) ?>Z"><?= e(format_date($h['created_at'])) ?></time>
          <span class="timeline__what"><?= e($h['from_status']
              ? t('tracker.moved', ['from' => t('tracker.s_' . $h['from_status']), 'to' => t('tracker.s_' . $h['to_status'])])
              : t('tracker.created', ['to' => t('tracker.s_' . $h['to_status'])])) ?></span>
          <?php if ($h['note']): ?><span class="timeline__note"><?= e($h['note']) ?></span><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ol>
    </section>
    <form method="post" action="<?= e(url('/app/tracker/' . $item['id'] . '/smazat')) ?>" data-confirm="<?= e(t('form.delete_confirm')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn--danger btn--sm" type="submit"><?= e(t('form.delete')) ?></button>
    </form>
  </div>
</div>
