<?php
$open = $errors !== [] || !empty($form['company_id']);
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('work', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('jobs.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('jobs.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('jobs.lede')) ?></p>
</header>

<details class="panel add-box" id="pridat"<?= $open || !$jobs ? ' open' : '' ?>>
  <summary class="add-box__summary"><?= e(t('jobs.add')) ?></summary>
  <?php if ($errors): ?><p class="notice notice--error" role="alert"><?= e(t('form.err_fix')) ?></p><?php endif; ?>
  <?= component('job-form', ['action' => url('/app/nabidky'), 'form' => $form, 'errors' => $errors, 'companies' => $companies, 'submit' => t('jobs.add'), 'tracker' => true]) ?>
</details>

<?php if (!$jobs): ?>
  <p class="empty"><?= e(t('jobs.empty')) ?></p>
<?php else: ?>
<ul class="entity-list">
  <?php foreach ($jobs as $j): ?>
  <?php $salary = money_range($j['salary_min'] !== null ? (int) $j['salary_min'] : null, $j['salary_max'] !== null ? (int) $j['salary_max'] : null, (string) $j['currency']); ?>
  <li class="entity-card">
    <div class="entity-card__head">
      <h2 class="entity-card__title"><a href="<?= e(url('/app/nabidky/' . $j['id'])) ?>"><?= e($j['title']) ?></a></h2>
      <?php if ($j['tracker_status']): ?><span class="badge badge--<?= e($j['tracker_status']) ?>"><?= e(t('tracker.s_' . $j['tracker_status'])) ?></span><?php endif; ?>
    </div>
    <p class="entity-card__meta">
      <?php foreach (array_filter([
          $j['company'],
          $j['location'],
          $j['country'] ? t('country.' . $j['country']) : null,
          $j['work_mode'] ? t('profile.wm_' . $j['work_mode']) : null,
          $salary ?: null,
          $j['deadline'] ? t('jobs.until', ['date' => format_date($j['deadline'])]) : null,
      ]) as $m): ?><span><?= e($m) ?></span><?php endforeach; ?>
    </p>
    <div class="entity-card__actions">
      <a class="btn btn--ghost btn--sm" href="<?= e(url('/app/prizpusobit') . '?job=' . (int) $j['id']) ?>"><?= e(t('aidocs.link')) ?></a>
      <?php if ($j['url']): ?><a class="btn btn--ghost btn--sm" href="<?= e($j['url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(t('jobs.open')) ?> ↗</a><?php endif; ?>
      <?php if ($j['tracker_id']): ?>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/app/tracker/' . $j['tracker_id'])) ?>"><?= e(t('tracker.title')) ?></a>
      <?php else: ?>
        <form method="post" action="<?= e(url('/app/nabidky/' . $j['id'] . '/do-trackeru')) ?>"><?= csrf_field() ?><button class="btn btn--primary btn--sm" type="submit"><?= e(t('jobs.send_tracker')) ?></button></form>
      <?php endif; ?>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
