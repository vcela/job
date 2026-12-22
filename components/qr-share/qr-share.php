<?php
/** Share box for a public link. $props: url, qr (inline SVG from App\Core\Qr::svg), on (bool, the link works for everyone). */
$u = (string) $props['url'];
?>
<div class="qr-share share">
  <div class="qr-share__main">
    <label class="field__label" for="qr-share-url"><?= e(t('pub.share_link')) ?></label>
    <div class="qr-share__row">
      <input class="field__input qr-share__url" id="qr-share-url" type="text" value="<?= e($u) ?>" readonly>
      <button class="btn btn--accent btn--sm" type="button" data-copy="<?= e($u) ?>" data-copied="<?= e(t('pub.copied')) ?>"><?= e(t('pub.copy')) ?></button>
    </div>
    <p class="field__hint"><?= e(!empty($props['on']) ? t('pub.share_hint_on') : t('pub.share_hint_off')) ?></p>
    <p class="visually-hidden" role="status" data-copy-status></p>
  </div>
  <?php if (!empty($props['qr'])): ?>
  <figure class="qr-share__qr">
    <?= $props['qr'] ?>
    <figcaption class="qr-share__cap"><?= e(t('pub.qr_caption')) ?></figcaption>
  </figure>
  <?php endif; ?>
</div>
