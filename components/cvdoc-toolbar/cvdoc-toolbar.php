<div class="cvdoc-toolbar">
  <a class="btn btn--ghost btn--sm" href="<?= e($props['back'] ?? url('/app/cv')) ?>">← <?= e(t('cvdoc.back')) ?></a>
  <p class="cvdoc-toolbar__hint" id="cvdoc-hint"><?= e(t('cvdoc.print_hint')) ?></p>
  <button class="btn btn--accent cvdoc-toolbar__print" type="button" data-cvdoc-print aria-describedby="cvdoc-hint"><?= e(t('cvdoc.print')) ?></button>
  <noscript><p class="cvdoc-toolbar__hint"><?= e(t('cvdoc.noscript')) ?></p></noscript>
</div>
