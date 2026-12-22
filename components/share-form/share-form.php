<?php
// "Share my result" for signed-in users. Props: kind (type|ikigai|journey), dark, items (offer to include ikigai items).
$kind = $props['kind'];
$id = 'share-' . $kind;
?>
<form class="share-form<?= !empty($props['dark']) ? ' share-form--dark' : '' ?>" method="post" action="<?= e(url('/app/sdilet')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="kind" value="<?= e($kind) ?>">
  <p class="share-form__text"><?= icon('koi', 'share-form__icon') ?><?= e(t('share.cta_' . $kind)) ?></p>
  <label class="share-form__opt"><input type="checkbox" name="with_name" value="1"> <?= e(t('share.with_name')) ?></label>
  <?php if (!empty($props['items'])): ?><label class="share-form__opt"><input type="checkbox" name="with_items" value="1"> <?= e(t('share.with_items')) ?></label><?php endif; ?>
  <button class="btn btn--accent btn--sm" type="submit"><?= e(t('share.create')) ?></button>
</form>
