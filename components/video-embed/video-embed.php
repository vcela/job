<?php
/**
 * Click-to-load video: nothing from the video host loads until the visitor presses play.
 * $props: embed (youtube-nocookie.com or player.vimeo.com URL), url (original link), title.
 */
$embed = (string) $props['embed'];
$title = (string) $props['title'];
$host = str_contains($embed, 'vimeo') ? 'Vimeo' : 'YouTube';
?>
<div class="video-embed" data-video-embed data-src="<?= e($embed) ?>" data-title="<?= e($title) ?>">
  <button class="video-embed__play" type="button">
    <span class="video-embed__icon" aria-hidden="true"></span>
    <span class="video-embed__label"><?= e(t('pub.video_play', ['title' => $title])) ?></span>
    <span class="video-embed__note"><?= e(t('pub.video_note', ['host' => $host])) ?></span>
  </button>
  <a class="video-embed__link" href="<?= e((string) $props['url']) ?>" rel="noopener nofollow ugc" target="_blank"><?= e(t('pub.video_open', ['host' => $host])) ?></a>
</div>
