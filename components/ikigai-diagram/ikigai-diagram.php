<?php
// Ikigai diagram. Props: interactive (buttons that highlight a circle and explain it), koi (orbiting mascot).
$interactive = !empty($props['interactive']);
$keys = ['love' => 'home.ikigai_love', 'good' => 'home.ikigai_good', 'need' => 'home.ikigai_need', 'paid' => 'home.ikigai_paid'];
?>
<figure class="ikigai-diagram<?= $interactive ? ' ikigai-diagram--interactive' : '' ?>"<?= $interactive ? ' data-ikigai-diagram' : '' ?>>
  <div class="ikigai-diagram__stage">
    <svg class="ikigai-diagram__svg" viewBox="0 0 400 400" role="img" aria-labelledby="ikigai-title">
      <title id="ikigai-title">Ikigai: <?= e(t('home.ikigai_love')) ?>, <?= e(t('home.ikigai_good')) ?>, <?= e(t('home.ikigai_need')) ?>, <?= e(t('home.ikigai_paid')) ?></title>
      <circle class="ikigai-diagram__c ikigai-diagram__c--love" cx="200" cy="130" r="105"></circle>
      <circle class="ikigai-diagram__c ikigai-diagram__c--good" cx="130" cy="200" r="105"></circle>
      <circle class="ikigai-diagram__c ikigai-diagram__c--need" cx="270" cy="200" r="105"></circle>
      <circle class="ikigai-diagram__c ikigai-diagram__c--paid" cx="200" cy="270" r="105"></circle>
      <circle class="ikigai-diagram__core" cx="200" cy="200" r="30"></circle>
      <text class="ikigai-diagram__core-label" x="200" y="205" text-anchor="middle">ikigai</text>
    </svg>
    <?php if (!empty($props['koi'])): ?>
    <div class="ikigai-diagram__orbit" data-koi-click="jump" aria-hidden="true"><?= component('koi', ['class' => 'ikigai-diagram__koi']) ?></div>
    <?php endif; ?>
  </div>
  <?php if ($interactive): ?>
  <div class="ikigai-diagram__labels" role="group" aria-label="<?= e(t('home.ikigai_pick')) ?>">
    <?php foreach ($keys as $k => $label): ?>
    <button class="ikigai-diagram__label ikigai-diagram__label--<?= $k ?>" type="button" aria-pressed="false" data-ikigai-pick="<?= $k ?>"><?= e(t($label)) ?></button>
    <?php endforeach; ?>
    <button class="ikigai-diagram__label ikigai-diagram__label--core" type="button" aria-pressed="false" data-ikigai-pick="core">ikigai</button>
  </div>
  <div class="ikigai-diagram__info" aria-live="polite">
    <p class="ikigai-diagram__text" data-ikigai-text="none"><?= e(t('home.ikigai_hint')) ?></p>
    <?php foreach (array_merge(array_keys($keys), ['core']) as $k): ?>
    <p class="ikigai-diagram__text" data-ikigai-text="<?= $k ?>" hidden><strong><?= e(t('home.ikigai_q_' . $k)) ?></strong> <?= e(t('home.ikigai_a_' . $k)) ?></p>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <ul class="ikigai-diagram__labels">
    <?php foreach ($keys as $k => $label): ?><li class="ikigai-diagram__label ikigai-diagram__label--<?= $k ?>"><?= e(t($label)) ?></li><?php endforeach; ?>
  </ul>
  <?php endif; ?>
</figure>
