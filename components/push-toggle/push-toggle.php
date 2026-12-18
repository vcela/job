<?php
// Props: vapid (public key, empty = push not configured), devices (count of subscribed devices).
$vapid = (string) ($props['vapid'] ?? '');
?>
<div class="push-toggle" data-push data-vapid="<?= e($vapid) ?>"
     data-sub="<?= e(url('/app/push/prihlasit')) ?>" data-unsub="<?= e(url('/app/push/odhlasit')) ?>" data-test="<?= e(url('/app/push/test')) ?>"
     data-csrf="<?= e(\App\Core\Csrf::token()) ?>"
     data-t-on="<?= e(t('notify.push_on')) ?>" data-t-off="<?= e(t('notify.push_off')) ?>"
     data-t-denied="<?= e(t('notify.push_denied')) ?>" data-t-fail="<?= e(t('notify.push_fail')) ?>" data-t-sent="<?= e(t('notify.push_sent')) ?>">
  <?php if ($vapid === ''): ?>
    <p class="panel__text"><?= e(t('notify.push_not_ready')) ?></p>
  <?php else: ?>
    <p class="push-toggle__state" data-push-state aria-live="polite"><?= e(t('notify.push_checking')) ?></p>
    <div class="push-toggle__bar">
      <button class="btn btn--accent btn--sm" type="button" data-push-on hidden><?= e(t('notify.push_enable')) ?></button>
      <button class="btn btn--ghost btn--sm" type="button" data-push-off hidden><?= e(t('notify.push_disable')) ?></button>
      <button class="btn btn--ghost btn--sm" type="button" data-push-test hidden><?= e(t('notify.push_test')) ?></button>
    </div>
    <p class="push-toggle__ios" data-push-ios hidden><?= e(t('notify.push_ios')) ?></p>
    <p class="push-toggle__unsupported" data-push-unsupported hidden><?= e(t('notify.push_unsupported')) ?></p>
  <?php endif; ?>
</div>
