<?php
$hours = [];
for ($h = 0; $h < 24; $h++) {
    $hours[(string) $h] = sprintf('%02d:00', $h);
}
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('notifikace', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('notify.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('notify.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('notify.lede')) ?></p>
</header>

<div class="detail-grid">
  <section class="panel" aria-labelledby="list-h">
    <h2 class="panel__title" id="list-h"><?= e(t('notify.latest')) ?></h2>
    <?php if (!$items): ?>
      <p class="panel__text"><?= e(t('notify.empty')) ?></p>
    <?php else: ?>
    <ul class="notice-list">
      <?php foreach ($items as $n): ?>
      <li class="notice-list__item<?= $n['read_at'] === null ? ' notice-list__item--new' : '' ?>">
        <p class="notice-list__title">
          <?php if ($n['read_at'] === null): ?><span class="visually-hidden"><?= e(t('notify.unread')) ?>: </span><?php endif; ?>
          <?php if ($n['url']): ?><a href="<?= e(url($n['url'])) ?>"><?= e($n['title']) ?></a><?php else: ?><?= e($n['title']) ?><?php endif; ?>
        </p>
        <?php if ($n['body']): ?><p class="notice-list__body"><?= e($n['body']) ?></p><?php endif; ?>
        <time class="notice-list__time" datetime="<?= e(str_replace(' ', 'T', $n['created_at'])) ?>"><?= e(format_date($n['created_at'])) ?> <?= e(substr($n['created_at'], 11, 5)) ?></time>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>

  <div class="detail-grid__side">
    <section class="panel" aria-labelledby="push-h">
      <h2 class="panel__title" id="push-h"><?= e(t('notify.push')) ?></h2>
      <?= component('push-toggle', ['vapid' => $vapid, 'devices' => $devices]) ?>
    </section>

    <section class="panel" id="nastaveni" aria-labelledby="prefs-h">
      <h2 class="panel__title" id="prefs-h"><?= e(t('notify.settings')) ?></h2>
      <form class="entity-form" method="post" action="<?= e(url('/app/upozorneni/nastaveni')) ?>">
        <?= csrf_field() ?>
        <label class="field field--check"><input type="checkbox" name="push" value="1"<?= $prefs['push'] ? ' checked' : '' ?>> <?= e(t('notify.pref_push')) ?></label>
        <?= component('field', ['name' => 'digest', 'label' => t('notify.pref_digest'), 'type' => 'select', 'value' => $prefs['digest'], 'options' => ['off' => t('notify.digest_off'), 'daily' => t('notify.digest_daily'), 'weekly' => t('notify.digest_weekly')]]) ?>
        <fieldset class="salary">
          <legend class="field__label"><?= e(t('notify.pref_quiet')) ?></legend>
          <div class="quiet-row">
            <?= component('field', ['name' => 'quiet_from', 'label' => t('notify.quiet_from'), 'type' => 'select', 'value' => (string) $prefs['quiet_from'], 'options' => $hours]) ?>
            <?= component('field', ['name' => 'quiet_to', 'label' => t('notify.quiet_to'), 'type' => 'select', 'value' => (string) $prefs['quiet_to'], 'options' => $hours]) ?>
          </div>
        </fieldset>
        <div class="entity-form__bar"><button class="btn btn--primary btn--sm" type="submit"><?= e(t('form.save')) ?></button></div>
      </form>
    </section>
  </div>
</div>
