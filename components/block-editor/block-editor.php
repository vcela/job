<?php
$labels = ['p' => 'Odstavec', 'h2' => 'Nadpis H2', 'h3' => 'Nadpis H3', 'list' => 'Seznam', 'quote' => 'Citace', 'callout' => 'Rámeček', 'img' => 'Obrázek', 'youtube' => 'YouTube'];
?>
<div class="block-editor" data-block-editor data-upload-url="<?= e(url('/admin/obrazek')) ?>" data-types='<?= e(json_encode($labels, JSON_UNESCAPED_UNICODE)) ?>'>
  <label class="field__label" for="body-json">Obsah článku</label>
  <p class="field__hint">Bloky jdou přesouvat šipkami. V textu funguje **tučně**, *kurzíva* a [odkaz](https://…). Položky seznamu dej každou na nový řádek.</p>
  <textarea class="block-editor__source field__input" id="body-json" name="body" rows="12" data-block-source><?= e(json_encode($props['blocks'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) ?></textarea>
  <ol class="block-editor__list" data-block-list></ol>
  <div class="block-editor__add" data-block-add hidden>
    <span class="block-editor__add-label">Přidat:</span>
    <?php foreach ($labels as $type => $label): ?>
      <button class="chip" type="button" data-add="<?= e($type) ?>"><?= e($label) ?></button>
    <?php endforeach; ?>
  </div>
</div>
