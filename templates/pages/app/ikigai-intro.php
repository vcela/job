<?php use App\Repos\Ikigai; $started = $ik['step'] > 1 || array_filter(array_map(static fn($c) => $ik[$c], Ikigai::CIRCLES)); ?>
<section class="ikigai-intro">
  <div class="ikigai-intro__text">
    <p class="eyebrow"><?= icon('ikigai', 'eyebrow__icon') ?>[ IKIGAI ]</p>
    <h1 class="page-intro__title"><?= e(t('ikigai.intro_title')) ?></h1>
    <p class="page-intro__lede"><?= e(t('ikigai.intro_p')) ?></p>
    <p class="notice"><?= e(t('ikigai.intro_tip')) ?></p>
    <a class="btn btn--accent" href="<?= e(url('/app/ikigai/krok/' . ($started ? $ik['step'] : 1))) ?>"><?= e($started ? t('ikigai.continue', ['n' => $ik['step']]) : t('ikigai.start')) ?></a>
  </div>
  <?= component('ikigai-diagram') ?>
</section>
