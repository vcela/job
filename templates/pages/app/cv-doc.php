<?= component('cvdoc-toolbar', empty($opt['ai']) ? [] : ['back' => url('/app/prizpusobit/' . (int) $opt['ai'])]) ?>
<main id="main" class="cvdoc-page" tabindex="-1">
  <?= component('cvdoc-settings', ['opt' => $opt, 'offers' => $offers, 'hasPhoto' => $hasPhoto, 'hits' => $doc['hits'], 'empty' => $empty]) ?>
  <?= component('cvdoc-sheet', ['doc' => $doc]) ?>
</main>
