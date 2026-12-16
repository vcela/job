<?php $u = $props['url']; $title = $props['title']; ?>
<div class="share">
  <p class="share__label"><?= e(t('blog.share')) ?></p>
  <ul class="share__list">
    <li><a class="chip" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= e(rawurlencode($u)) ?>" rel="noopener" target="_blank">LinkedIn</a></li>
    <li><a class="chip" href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($u)) ?>" rel="noopener" target="_blank">Facebook</a></li>
    <li><a class="chip" href="https://x.com/intent/post?url=<?= e(rawurlencode($u)) ?>&amp;text=<?= e(rawurlencode($title)) ?>" rel="noopener" target="_blank">X</a></li>
    <li><button class="chip" type="button" data-copy="<?= e($u) ?>" data-copied="<?= e(t('blog.copied')) ?>"><?= e(t('blog.copy')) ?></button></li>
  </ul>
  <p class="visually-hidden" role="status" data-copy-status></p>
</div>
