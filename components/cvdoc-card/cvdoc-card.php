<section class="panel cvdoc-card" aria-labelledby="cvdoc-card-h">
  <div class="cvdoc-card__text">
    <h2 class="panel__title" id="cvdoc-card-h"><?= e(t('cvdoc.card_title')) ?></h2>
    <p class="panel__text"><?= e(t('cvdoc.card_text')) ?></p>
  </div>
  <a class="btn btn--accent" href="<?= e(url('/app/cv/dokument')) ?>"><?= icon('cv', 'btn__icon') ?><?= e(t('cvdoc.card_cta')) ?></a>
</section>
