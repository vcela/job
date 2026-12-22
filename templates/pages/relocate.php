<?php
use App\Core\Auth;
use App\Relocate\Relocate;
?>
<section class="page-head">
  <p class="eyebrow">[ <?= e(mb_strtoupper(t('relo.eyebrow'))) ?> ]</p>
  <h1 class="page-head__title"><?= e(t('relo.h1')) ?></h1>
  <p class="page-head__lede"><?= e(t('relo.lede')) ?></p>
  <p class="relo-note"><?= e(t('relo.updated', ['date' => format_date(Relocate::REVIEWED)])) ?></p>
</section>

<section class="section section--tight" aria-label="<?= e(t('relo.countries')) ?>">
  <div class="grid grid--3">
    <?php foreach ($countries as $c): ?><?= component('country-card', ['c' => $c]) ?><?php endforeach; ?>
  </div>
  <p class="relo-note relo-note--after"><?= e(t('relo.estimate')) ?> <?= e(t('relo.disclaimer')) ?></p>
</section>

<section class="section section--tight">
  <div class="card-dark radar-cta">
    <h2 class="radar-cta__title"><?= e(t('relo.cta_title')) ?></h2>
    <p><?= e(t('relo.cta_text')) ?></p>
    <a class="btn btn--accent" href="<?= e(url(Auth::check() ? '/app/relokace' : '/registrace')) ?>"><?= e(t(Auth::check() ? 'relo.cta_app' : 'relo.cta')) ?></a>
  </div>
</section>
