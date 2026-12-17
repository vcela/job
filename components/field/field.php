<?php
// Props: name, label, value, type (text|url|email|date|number|textarea|select), options [value => label],
// error (translation key), hint, required, attrs [name => value], class (extra modifier on .field).
$name = (string) $props['name'];
$id = $props['id'] ?? 'f-' . preg_replace('/[^a-z0-9_-]/i', '-', $name);
$type = $props['type'] ?? 'text';
$value = (string) ($props['value'] ?? '');
$error = $props['error'] ?? null;
$hint = $props['hint'] ?? null;
$describedBy = trim(($hint ? $id . '-hint ' : '') . ($error ? $id . '-err' : ''));
$attrs = '';
foreach (($props['attrs'] ?? []) as $k => $v) {
    $attrs .= ' ' . e($k) . ($v === true ? '' : '="' . e((string) $v) . '"');
}
if (!empty($props['required'])) {
    $attrs .= ' required';
}
if ($describedBy !== '') {
    $attrs .= ' aria-describedby="' . e($describedBy) . '"';
}
if ($error) {
    $attrs .= ' aria-invalid="true"';
}
?>
<div class="field<?= isset($props['class']) ? ' ' . e($props['class']) : '' ?>">
  <label class="field__label" for="<?= e($id) ?>"><?= e($props['label']) ?><?php if (!empty($props['optional'])): ?> <span class="field__opt">(<?= e(t('form.optional')) ?>)</span><?php endif; ?></label>
  <?php if ($type === 'textarea'): ?>
    <textarea class="field__input" id="<?= e($id) ?>" name="<?= e($name) ?>" rows="<?= (int) ($props['rows'] ?? 4) ?>"<?= $attrs ?>><?= e($value) ?></textarea>
  <?php elseif ($type === 'select'): ?>
    <select class="field__input" id="<?= e($id) ?>" name="<?= e($name) ?>"<?= $attrs ?>>
      <?php foreach ($props['options'] as $val => $label): ?>
        <option value="<?= e((string) $val) ?>"<?= (string) $val === $value ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  <?php else: ?>
    <input class="field__input" id="<?= e($id) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($value) ?>"<?= $attrs ?>>
  <?php endif; ?>
  <?php if ($hint): ?><p class="field__hint" id="<?= e($id) ?>-hint"><?= e($hint) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="field__error" id="<?= e($id) ?>-err"><?= e(t($error)) ?></p><?php endif; ?>
</div>
