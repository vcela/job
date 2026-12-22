<?php
// Props: form (values from the last attempt or preselection), jobs (saved offers).
use App\Ai\CoverLetter;
use App\Ai\CvTailor;
use App\Core\Lang;

$f = $props['form'];
$v = static fn(string $k, string $d = ''): string => is_string($f[$k] ?? null) && $f[$k] !== '' ? $f[$k] : $d;
$ui = Lang::current() === 'en' ? 'en' : 'cs';
$jobOptions = ['' => t('aidocs.no_job')];
foreach ($props['jobs'] as $j) {
    $jobOptions[(string) $j['id']] = mb_strimwidth($j['title'] . ($j['company'] ? ' – ' . $j['company'] : ''), 0, 70, '…');
}
$pick = static function (string $name, string $legend, array $values, string $labelPrefix, string $current, string $class = 'field__label'): void { ?>
  <fieldset class="choice">
    <legend class="<?= e($class) ?>"><?= e($legend) ?></legend>
    <div class="choice__list">
      <?php foreach ($values as $value): ?>
        <label class="choice__item"><input type="radio" name="<?= e($name) ?>" value="<?= e($value) ?>"<?= $value === $current ? ' checked' : '' ?>><span><?= e(t($labelPrefix . $value)) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
<?php };
?>
<form class="ai-form panel" method="post" action="<?= e(url('/app/prizpusobit')) ?>" data-ai-form>
  <?= csrf_field() ?>
  <h2 class="panel__title"><?= e(t('aidocs.step_offer')) ?></h2>
  <?php if ($props['jobs']): ?>
    <?= component('field', ['name' => 'job_id', 'label' => t('aidocs.saved_job'), 'type' => 'select', 'options' => $jobOptions, 'value' => $v('job_id')]) ?>
  <?php endif; ?>
  <div class="form-grid" data-ai-manual>
    <?= component('field', ['name' => 'offer_title', 'label' => t('aidocs.offer_title'), 'value' => $v('offer_title'), 'optional' => true, 'attrs' => ['maxlength' => 200]]) ?>
    <?= component('field', ['name' => 'offer_company', 'label' => t('aidocs.offer_company'), 'value' => $v('offer_company'), 'optional' => true, 'attrs' => ['maxlength' => 160]]) ?>
  </div>
  <?= component('field', ['name' => 'offer_text', 'label' => t('aidocs.offer_text'), 'type' => 'textarea', 'rows' => 8, 'value' => $v('offer_text'), 'hint' => t('aidocs.offer_hint'), 'attrs' => ['maxlength' => 8000]]) ?>

  <h2 class="panel__title"><?= e(t('aidocs.step_kind')) ?></h2>
  <?php $pick('kind', t('aidocs.step_kind'), ['cv_tailor', 'cover_letter'], 'aidocs.kind_', $v('kind', 'cv_tailor'), 'visually-hidden'); ?>
  <div class="ai-form__options" data-ai-kind="cv_tailor">
    <?php $pick('cv_lang', t('aidocs.cv_lang'), CvTailor::LANGS, 'aidocs.lang_', $v('cv_lang', $ui)); ?>
  </div>
  <div class="ai-form__options" data-ai-kind="cover_letter">
    <?php $pick('letter_lang', t('aidocs.letter_lang'), CoverLetter::LANGS, 'aidocs.lang_', $v('letter_lang', $ui)); ?>
    <?php $pick('tone', t('aidocs.tone'), CoverLetter::TONES, 'aidocs.tone_', $v('tone', 'friendly')); ?>
    <?php $pick('length', t('aidocs.length'), CoverLetter::LENGTHS, 'aidocs.length_', $v('length', 'standard')); ?>
  </div>

  <div class="ai-form__bar">
    <button class="btn btn--accent" type="submit" data-ai-submit><?= e(t('aidocs.submit')) ?></button>
    <p class="field__hint"><?= e(t('aidocs.privacy')) ?></p>
  </div>
  <div class="ai-form__busy" role="status" data-ai-busy hidden>
    <span class="ai-form__dots" aria-hidden="true"><span></span><span></span><span></span></span>
    <p><strong><?= e(t('aidocs.working')) ?></strong> <?= e(t('aidocs.working_note')) ?></p>
  </div>
</form>
