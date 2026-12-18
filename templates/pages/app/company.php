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

    <section class="panel" id="pozice" aria-labelledby="pos-h">
      <h2 class="panel__title" id="pos-h"><?= e(t('companies.postings')) ?></h2>
      <?php if (!$company['ats']): ?>
        <p class="panel__text"><?= e(t('companies.no_ats')) ?></p>
      <?php else: ?>
        <p class="panel__text">
          <?= e(t('companies.ats_found', ['ats' => \App\Feeds\Ats::LABELS[$company['ats']] ?? $company['ats']])) ?>
          <?php if ($company['ats_checked']): ?><?= e(t('companies.ats_checked', ['when' => date('j. n. H:i', strtotime($company['ats_checked']))])) ?><?php else: ?><?= e(t('companies.ats_pending')) ?><?php endif; ?>
        </p>
        <?php if ($company['ats_error']): ?><p class="notice notice--error"><?= e(t('companies.ats_error', ['error' => $company['ats_error']])) ?></p><?php endif; ?>
        <?php if ($postings): ?>
        <ul class="mini-list">
          <?php foreach ($postings as $p): ?>
          <li class="mini-list__item postings__item">
            <span>
              <a href="<?= e($p['url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e($p['title']) ?> ↗</a>
              <?php if ($p['location']): ?><span class="postings__loc"><?= e($p['location']) ?></span><?php endif; ?>
              <?php if (strtotime($p['first_seen']) > time() - 7 * 86400 && $p['first_seen'] !== $p['last_seen']): ?><span class="badge badge--new"><?= e(t('search.new')) ?></span><?php endif; ?>
            </span>
            <form method="post" action="<?= e(url('/app/firmy/' . $company['id'] . '/prevzit')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="ext_id" value="<?= e($p['ext_id']) ?>">
              <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('search.save_job')) ?><span class="visually-hidden">: <?= e($p['title']) ?></span></button>
            </form>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/app/firmy/' . $company['id'] . '/kontrola')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('companies.check_now')) ?></button>
        </form>
      <?php endif; ?>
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
