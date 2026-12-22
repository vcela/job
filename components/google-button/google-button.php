<?php
/** @var array $props label, note (optional) */
if (!\App\Account\Google::enabled()) {
    return;
}
?>
<div class="google-button">
  <p class="google-button__or"><span><?= e(t('account.or')) ?></span></p>
  <a class="btn btn--ghost btn--block google-button__link" href="<?= e(url('/prihlaseni/google')) ?>">
    <svg class="google-button__logo" viewBox="0 0 48 48" aria-hidden="true" focusable="false"><path fill="#ea4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.6 5.4 2.6 13.3l7.9 6.1C12.4 13.7 17.7 9.5 24 9.5z"/><path fill="#4285f4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.7 6c4.5-4.2 6.9-10.3 6.9-17.7z"/><path fill="#fbbc05" d="M10.5 28.6A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.8-4.6l-7.9-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.7l7.9-6.1z"/><path fill="#34a853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.7-6c-2.2 1.5-4.9 2.3-8.2 2.3-6.3 0-11.6-4.2-13.5-10l-7.9 6.1C6.6 42.6 14.6 48 24 48z"/></svg>
    <?= e($props['label'] ?? t('account.google_continue')) ?>
  </a>
  <?php if (!empty($props['note'])): ?><p class="google-button__note"><?= $props['note'] ?></p><?php endif; ?>
</div>
