<?php
$open = $errors !== [];
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('firmy', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('companies.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('companies.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('companies.lede')) ?></p>
</header>

<details class="panel add-box"<?= $open || !$companies ? ' open' : '' ?>>
  <summary class="add-box__summary"><?= e(t('companies.add')) ?></summary>
  <?php if ($open): ?><p class="notice notice--error" role="alert"><?= e(t('form.err_fix')) ?></p><?php endif; ?>
  <?= component('company-form', ['action' => url('/app/firmy'), 'form' => $form, 'errors' => $errors, 'submit' => t('companies.add')]) ?>
</details>

<?php if (!$companies): ?>
  <p class="empty"><?= e(t('companies.empty')) ?></p>
<?php else: ?>
<ul class="entity-list">
  <?php foreach ($companies as $c): ?>
  <li class="entity-card">
    <div class="entity-card__head">
      <h2 class="entity-card__title"><a href="<?= e(url('/app/firmy/' . $c['id'])) ?>"><?= e($c['name']) ?></a></h2>
      <span class="badge<?= $c['mode'] === 'reach' ? ' badge--reach' : '' ?>"><?= e(t('companies.mode_' . $c['mode'])) ?></span>
    </div>
    <p class="entity-card__meta">
      <?php foreach (array_filter([$c['industry'], $c['country'] ? t('country.' . $c['country']) : null]) as $m): ?><span><?= e($m) ?></span><?php endforeach; ?>
      <span><?= e(t('companies.jobs', ['n' => (int) $c['job_count']])) ?></span>
      <?php if ((int) $c['open_count'] > 0): ?><span><?= e(t('companies.open', ['n' => (int) $c['open_count']])) ?></span><?php endif; ?>
    </p>
    <?php if ($c['reason']): ?><p class="entity-card__text"><?= e($c['reason']) ?></p><?php endif; ?>
    <div class="entity-card__actions">
      <?php if ($c['careers_url']): ?><a class="btn btn--ghost btn--sm" href="<?= e($c['careers_url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(t('companies.careers')) ?> ↗</a><?php endif; ?>
      <a class="btn btn--ghost btn--sm" href="<?= e(url('/app/nabidky?firma=' . $c['id'])) ?>#pridat"><?= e(t('jobs.add')) ?></a>
      <a class="btn btn--primary btn--sm" href="<?= e(url('/app/firmy/' . $c['id'])) ?>"><?= e(t('tracker.detail')) ?></a>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
