<?php
/** List input. Without JS a textarea (one item per line); with JS chips. $props: name, id, items, suggestions, max. */
$id = $props['id'];
$items = $props['items'];
$suggestions = array_values(array_filter($props['suggestions'] ?? [], static fn($s) => !in_array(mb_strtolower($s), array_map('mb_strtolower', $items), true)));
?>
<div class="tag-input" data-tag-input data-max="<?= (int) ($props['max'] ?? 15) ?>" data-remove-label="<?= e(t('ikigai.remove', ['item' => '{item}'])) ?>">
  <div class="field" data-tag-fallback>
    <label class="field__label" for="<?= e($id) ?>"><?= e(t('ikigai.items_label')) ?></label>
    <textarea class="field__input" id="<?= e($id) ?>" name="<?= e($props['name']) ?>" rows="6" aria-describedby="<?= e($id) ?>-hint" data-tag-source><?= e(implode("\n", $items)) ?></textarea>
    <p class="field__hint" id="<?= e($id) ?>-hint"><?= e(t('ikigai.items_hint')) ?></p>
  </div>
  <div class="tag-input__ui" data-tag-ui hidden>
    <label class="field__label" for="<?= e($id) ?>-new"><?= e(t('ikigai.items_label')) ?></label>
    <ul class="tag-input__list" data-tag-list aria-live="polite"></ul>
    <div class="tag-input__new">
      <input class="field__input" id="<?= e($id) ?>-new" maxlength="80" autocomplete="off" placeholder="<?= e(t('ikigai.add_placeholder')) ?>" aria-describedby="<?= e($id) ?>-hint2" data-tag-new>
      <button class="btn btn--primary btn--sm" type="button" data-tag-add><?= e(t('ikigai.add')) ?></button>
    </div>
    <p class="field__hint" id="<?= e($id) ?>-hint2"><?= e(t('ikigai.items_hint')) ?></p>
  </div>
  <?php if ($suggestions): ?>
  <div class="tag-input__suggest" data-tag-suggest hidden>
    <p class="tag-input__suggest-label"><?= e(t('ikigai.suggest')) ?></p>
    <ul class="tag-input__suggest-list">
      <?php foreach (array_slice($suggestions, 0, 12) as $s): ?>
      <li><button class="tag-input__suggestion" type="button" data-tag-suggestion="<?= e($s) ?>" aria-label="<?= e(t('ikigai.suggest_add', ['item' => $s])) ?>">+ <?= e($s) ?></button></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
</div>
