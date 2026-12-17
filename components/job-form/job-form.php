<?php
// Props: action, form (values), errors, companies (id, name), submit (label), tracker (show the checkbox).
$f = $props['form'] ?? [];
$err = $props['errors'] ?? [];
$v = static fn(string $k): string => (string) ($f[$k] ?? '');
$companyOptions = ['' => t('form.none')];
foreach ($props['companies'] as $c) {
    $companyOptions[(string) $c['id']] = $c['name'];
}
$currencies = array_combine(['CZK', 'EUR', 'GBP', 'CHF'], ['CZK', 'EUR', 'GBP', 'CHF']);
?>
<form class="entity-form" method="post" action="<?= e($props['action']) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="form-grid">
    <?= component('field', ['name' => 'title', 'label' => t('jobs.job_title'), 'value' => $v('title'), 'required' => true, 'error' => $err['title'] ?? null, 'attrs' => ['maxlength' => 200]]) ?>
    <?= component('field', ['name' => 'url', 'label' => t('jobs.url'), 'value' => $v('url'), 'optional' => true, 'error' => $err['url'] ?? null, 'attrs' => ['inputmode' => 'url', 'maxlength' => 500, 'placeholder' => 'https://']]) ?>
    <?php if (count($companyOptions) > 1): ?>
    <?= component('field', ['name' => 'company_id', 'label' => t('jobs.company'), 'type' => 'select', 'options' => $companyOptions, 'value' => $v('company_id')]) ?>
    <?php endif; ?>
    <?= component('field', ['name' => 'company_name', 'label' => count($companyOptions) > 1 ? t('jobs.company_name') : t('companies.name'), 'value' => $v('company_name'), 'optional' => true, 'attrs' => ['maxlength' => 160, 'autocomplete' => 'organization']]) ?>
    <?= component('field', ['name' => 'location', 'label' => t('jobs.location'), 'value' => $v('location'), 'optional' => true, 'attrs' => ['maxlength' => 160]]) ?>
    <?= component('field', ['name' => 'country', 'label' => t('form.country'), 'type' => 'select', 'options' => country_options(), 'value' => $v('country')]) ?>
    <?= component('field', ['name' => 'work_mode', 'label' => t('jobs.work_mode'), 'type' => 'select', 'options' => work_mode_options(), 'value' => $v('work_mode')]) ?>
    <?= component('field', ['name' => 'deadline', 'label' => t('jobs.deadline'), 'type' => 'date', 'value' => $v('deadline'), 'optional' => true]) ?>
    <fieldset class="salary field--wide">
      <legend class="field__label"><?= e(t('jobs.salary')) ?> <span class="field__opt">(<?= e(t('form.optional')) ?>)</span></legend>
      <div class="salary__row">
        <?= component('field', ['name' => 'salary_min', 'label' => t('jobs.salary_min'), 'value' => $v('salary_min'), 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 12]]) ?>
        <?= component('field', ['name' => 'salary_max', 'label' => t('jobs.salary_max'), 'value' => $v('salary_max'), 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 12]]) ?>
        <?= component('field', ['name' => 'currency', 'label' => t('profile.currency'), 'type' => 'select', 'options' => $currencies, 'value' => $v('currency') ?: 'CZK']) ?>
      </div>
    </fieldset>
    <?= component('field', ['name' => 'notes', 'label' => t('form.notes'), 'type' => 'textarea', 'rows' => 4, 'value' => $v('notes'), 'optional' => true, 'class' => 'field--wide']) ?>
    <?php if (!empty($props['tracker'])): ?>
    <div class="field field--check field--wide">
      <input id="f-to-tracker" type="checkbox" name="to_tracker" value="1"<?= (array_key_exists('title', $f) ? ($f['to_tracker'] ?? '') === '1' : true) ? ' checked' : '' ?>>
      <label for="f-to-tracker"><?= e(t('jobs.to_tracker')) ?></label>
    </div>
    <?php endif; ?>
  </div>
  <div class="entity-form__bar"><button class="btn btn--accent" type="submit"><?= e($props['submit']) ?></button></div>
</form>
