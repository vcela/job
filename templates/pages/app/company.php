<header class="page-intro">
  <p class="eyebrow"><?= icon('firmy', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('companies.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e($company['name']) ?></h1>
  <p class="page-intro__lede"><a href="<?= e(url('/app/firmy')) ?>">← <?= e(t('form.back')) ?></a></p>
</header>

<div class="detail-grid">
  <section class="panel" aria-labelledby="edit-h">
    <h2 class="panel__title" id="edit-h"><?= e(t('companies.edit')) ?></h2>
    <?php if ($errors): ?><p class="notice notice--error" role="alert"><?= e(t('form.err_fix')) ?></p><?php endif; ?>
    <?= component('company-form', ['action' => url('/app/firmy/' . $company['id']), 'form' => $form, 'errors' => $errors, 'submit' => t('form.save')]) ?>
  </section>

  <div class="detail-grid__side">
    <section class="panel" aria-labelledby="jobs-h">
      <h2 class="panel__title" id="jobs-h"><?= e(t('companies.its_jobs')) ?></h2>
      <?php if (!$jobs): ?>
        <p class="panel__text"><?= e(t('companies.no_jobs')) ?></p>
      <?php else: ?>
        <ul class="mini-list">
          <?php foreach ($jobs as $j): ?>
          <li class="mini-list__item">
            <a href="<?= e(url('/app/nabidky/' . $j['id'])) ?>"><?= e($j['title']) ?></a>
            <?php if ($j['tracker_status']): ?><span class="badge badge--<?= e($j['tracker_status']) ?>"><?= e(t('tracker.s_' . $j['tracker_status'])) ?></span><?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <a class="btn btn--accent btn--sm" href="<?= e(url('/app/nabidky?firma=' . $company['id'])) ?>#pridat"><?= e(t('companies.add_job')) ?></a>
    </section>

    <?php if ($company['careers_url'] || $company['website']): ?>
    <section class="panel">
      <ul class="mini-list">
        <?php if ($company['careers_url']): ?><li class="mini-list__item"><a href="<?= e($company['careers_url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(t('companies.careers')) ?> ↗</a></li><?php endif; ?>
        <?php if ($company['website']): ?><li class="mini-list__item"><a href="<?= e($company['website']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e(t('companies.website')) ?> ↗</a></li><?php endif; ?>
      </ul>
    </section>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/app/firmy/' . $company['id'] . '/smazat')) ?>" data-confirm="<?= e(t('form.delete_confirm')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn--danger btn--sm" type="submit"><?= e(t('form.delete')) ?></button>
    </form>
  </div>
</div>
