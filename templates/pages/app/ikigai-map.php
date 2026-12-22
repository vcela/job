<?php use App\Repos\Ikigai; $refl = array_filter($ik['reflections'] ?? []); ?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('ikigai', 'eyebrow__icon') ?>[ IKIGAI ]</p>
  <h1 class="page-intro__title"><?= e(t('ikigai.map_title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('ikigai.map_lede')) ?></p>
  <a class="btn btn--ghost btn--sm page-intro__action" href="<?= e(url('/app/ikigai/krok/1')) ?>"><?= e(t('ikigai.edit')) ?></a>
</header>

<section class="panel ikigai-koi">
  <?= component('ikigai-map', ['data' => $ik, 'levels' => $levels]) ?>
  <div class="ikigai-koi__fish" data-koi-click="jump">
    <?= component('koi', ['level' => count(array_filter($levels)), 'label' => t('ikigai.koi_label', ['n' => count(array_filter($levels))])]) ?>
    <p class="field__hint"><?= e(t('ikigai.koi_hint')) ?></p>
  </div>
  <?= component('share-form', ['kind' => 'ikigai', 'items' => true]) ?>
</section>

<?php if ($insights): ?>
<section class="panel" aria-labelledby="insights-h">
  <h2 class="panel__title" id="insights-h"><?= e(t('ikigai.insights')) ?></h2>
  <ul class="insights">
    <?php foreach ($insights as $i): ?><li class="insights__item"><?= e(t('ikigai.in_' . $i)) ?></li><?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php if ($refl): ?>
<section class="panel" aria-labelledby="refl-h">
  <h2 class="panel__title" id="refl-h"><?= e(t('ikigai.reflections')) ?></h2>
  <dl class="reflections">
    <?php foreach (Ikigai::REFLECTIONS as $r): if (empty($refl[$r])) { continue; } ?>
    <div class="reflections__item"><dt><?= e(t('ikigai.r_' . $r)) ?></dt><dd><?= nl2br(e($refl[$r])) ?></dd></div>
    <?php endforeach; ?>
  </dl>
</section>
<?php endif; ?>
