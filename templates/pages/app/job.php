<header class="page-intro">
  <p class="eyebrow"><?= icon('work', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('jobs.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e($job['title']) ?></h1>
  <p class="page-intro__lede"><a href="<?= e(url('/app/nabidky')) ?>">← <?= e(t('form.back')) ?></a></p>
</header>

<div class="detail-grid">
  <section class="panel" aria-labelledby="edit-h">
    <h2 class="panel__title" id="edit-h"><?= e(t('jobs.edit')) ?></h2>
    <?php if ($errors): ?><p class="notice notice--error" role="alert"><?= e(t('form.err_fix')) ?></p><?php endif; ?>
    <?= component('job-form', ['action' => url('/app/nabidky/' . $job['id']), 'form' => $form, 'errors' => $errors, 'companies' => $companies, 'submit' => t('form.save')]) ?>
  </section>
  <div class="detail-grid__side">
    <section class="panel">
      <a class="btn btn--accent btn--sm" href="<?= e(url('/app/prizpusobit') . '?job=' . (int) $job['id']) ?>"><?= e(t('aidocs.link')) ?></a>
      <?php if ($job['url']): ?><a class="btn btn--ghost btn--sm" href="<?= e($job['url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(t('jobs.open')) ?> ↗</a><?php endif; ?>
      <form method="post" action="<?= e(url('/app/nabidky/' . $job['id'] . '/do-trackeru')) ?>"><?= csrf_field() ?><button class="btn btn--primary btn--sm" type="submit"><?= e(t('jobs.send_tracker')) ?></button></form>
    </section>
    <form method="post" action="<?= e(url('/app/nabidky/' . $job['id'] . '/smazat')) ?>" data-confirm="<?= e(t('form.delete_confirm')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn--danger btn--sm" type="submit"><?= e(t('form.delete')) ?></button>
    </form>
  </div>
</div>
