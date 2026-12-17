<?php
use App\Repos\Companies;

// Props: action, form (values), errors, submit (label).
$f = $props['form'] ?? [];
$err = $props['errors'] ?? [];
$v = static fn(string $k): string => (string) ($f[$k] ?? '');
$modes = [];
foreach (Companies::MODES as $m) {
    $modes[$m] = t('companies.mode_' . $m);
}
?>
<form class="entity-form" method="post" action="<?= e($props['action']) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="form-grid">
    <?= component('field', ['name' => 'name', 'label' => t('companies.name'), 'value' => $v('name'), 'required' => true, 'error' => $err['name'] ?? null, 'attrs' => ['maxlength' => 160, 'autocomplete' => 'organization']]) ?>
    <?= component('field', ['name' => 'mode', 'label' => t('companies.mode'), 'type' => 'select', 'options' => $modes, 'value' => $v('mode') ?: 'watch']) ?>
    <?= component('field', ['name' => 'website', 'label' => t('companies.website'), 'value' => $v('website'), 'optional' => true, 'error' => $err['website'] ?? null, 'attrs' => ['inputmode' => 'url', 'maxlength' => 255, 'placeholder' => 'https://']]) ?>
    <?= component('field', ['name' => 'careers_url', 'label' => t('companies.careers_url'), 'value' => $v('careers_url'), 'optional' => true, 'error' => $err['careers_url'] ?? null, 'attrs' => ['inputmode' => 'url', 'maxlength' => 255, 'placeholder' => 'https://']]) ?>
    <?= component('field', ['name' => 'country', 'label' => t('form.country'), 'type' => 'select', 'options' => country_options(), 'value' => $v('country')]) ?>
    <?= component('field', ['name' => 'industry', 'label' => t('companies.industry'), 'value' => $v('industry'), 'optional' => true, 'attrs' => ['maxlength' => 120]]) ?>
    <?= component('field', ['name' => 'reason', 'label' => t('companies.reason'), 'type' => 'textarea', 'rows' => 3, 'value' => $v('reason'), 'optional' => true, 'class' => 'field--wide']) ?>
    <?= component('field', ['name' => 'contact_name', 'label' => t('companies.contact_name'), 'value' => $v('contact_name'), 'optional' => true, 'attrs' => ['maxlength' => 120]]) ?>
    <?= component('field', ['name' => 'contact_email', 'label' => t('companies.contact_email'), 'type' => 'email', 'value' => $v('contact_email'), 'optional' => true, 'error' => $err['contact_email'] ?? null, 'attrs' => ['maxlength' => 190]]) ?>
    <?= component('field', ['name' => 'notes', 'label' => t('form.notes'), 'type' => 'textarea', 'rows' => 4, 'value' => $v('notes'), 'optional' => true, 'class' => 'field--wide']) ?>
  </div>
  <div class="entity-form__bar"><button class="btn btn--accent" type="submit"><?= e($props['submit']) ?></button></div>
</form>
