<?php
/**
 * Repeating form rows. $props: name (field prefix), rows (existing values), fields (callable($prefix, $row) => html),
 * label (legend), hint, add (button text), remove (button text).
 */
$name = $props['name'];
$rows = $props['rows'];
$rows[] = [];
$fields = $props['fields'];
$id = 'rows-' . $name;
?>
<fieldset class="row-list" data-row-list>
  <legend class="visually-hidden"><?= e($props['label']) ?></legend>
  <?php if (!empty($props['hint'])): ?><p class="field__hint" id="<?= e($id) ?>-hint"><?= e($props['hint']) ?></p><?php endif; ?>
  <ol class="row-list__rows" data-rows>
    <?php foreach ($rows as $i => $row): ?>
    <li class="row-list__row" data-row>
      <?= $fields($name . '[' . $i . ']', $row, $name . '-' . $i) ?>
      <button class="row-list__remove" type="button" data-row-remove aria-label="<?= e($props['remove']) ?>" hidden>&times;</button>
    </li>
    <?php endforeach; ?>
  </ol>
  <template data-row-template>
    <li class="row-list__row" data-row>
      <?= $fields($name . '[__i__]', [], $name . '-__i__') ?>
      <button class="row-list__remove" type="button" data-row-remove aria-label="<?= e($props['remove']) ?>">&times;</button>
    </li>
  </template>
  <button class="btn btn--ghost btn--sm row-list__add" type="button" data-row-add hidden>+ <?= e($props['add']) ?></button>
</fieldset>
