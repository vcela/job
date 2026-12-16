<figure class="ikigai-diagram">
  <svg class="ikigai-diagram__svg" viewBox="0 0 400 400" role="img" aria-labelledby="ikigai-title">
    <title id="ikigai-title">Ikigai: <?= e(t('home.ikigai_love')) ?>, <?= e(t('home.ikigai_good')) ?>, <?= e(t('home.ikigai_need')) ?>, <?= e(t('home.ikigai_paid')) ?></title>
    <circle class="ikigai-diagram__c ikigai-diagram__c--love" cx="200" cy="130" r="105"></circle>
    <circle class="ikigai-diagram__c ikigai-diagram__c--good" cx="130" cy="200" r="105"></circle>
    <circle class="ikigai-diagram__c ikigai-diagram__c--need" cx="270" cy="200" r="105"></circle>
    <circle class="ikigai-diagram__c ikigai-diagram__c--paid" cx="200" cy="270" r="105"></circle>
    <circle class="ikigai-diagram__core" cx="200" cy="200" r="30"></circle>
    <text class="ikigai-diagram__core-label" x="200" y="205" text-anchor="middle">ikigai</text>
  </svg>
  <ul class="ikigai-diagram__labels">
    <li class="ikigai-diagram__label ikigai-diagram__label--love"><?= e(t('home.ikigai_love')) ?></li>
    <li class="ikigai-diagram__label ikigai-diagram__label--good"><?= e(t('home.ikigai_good')) ?></li>
    <li class="ikigai-diagram__label ikigai-diagram__label--need"><?= e(t('home.ikigai_need')) ?></li>
    <li class="ikigai-diagram__label ikigai-diagram__label--paid"><?= e(t('home.ikigai_paid')) ?></li>
  </ul>
</figure>
