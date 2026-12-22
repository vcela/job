<?php
use App\Docs\CvDocument;

$o = $props['opt'];
$checked = static fn(bool $on): string => $on ? ' checked' : '';
$pick = static function (string $name, string $legend, array $options, string $current): void { ?>
  <fieldset class="choice">
    <legend class="field__label"><?= e($legend) ?></legend>
    <div class="choice__list">
      <?php foreach ($options as $value => $label): ?>
        <label class="choice__item"><input type="radio" name="<?= e($name) ?>" value="<?= e($value) ?>"<?= $value === $current ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
<?php };
$field = static fn(string $name, array $extra = []): string => component('field', $extra + [
    'name' => $name, 'id' => 'cvdoc-' . $name, 'label' => t('cvdoc.f_' . $name), 'value' => $o[$name],
    'attrs' => ['maxlength' => CvDocument::LIMITS[$name]],
]);
?>
<aside class="cvdoc-settings" aria-labelledby="cvdoc-title">
  <h1 class="cvdoc-settings__title" id="cvdoc-title"><?= e(t('cvdoc.title')) ?></h1>
  <p class="cvdoc-settings__lede"><?= e(t('cvdoc.lede')) ?></p>
  <?php if ($props['empty']): ?>
    <p class="notice"><?= e(t('cvdoc.empty_profile')) ?> <a href="<?= e(url('/app/profil')) ?>"><?= e(t('cvdoc.fill_profile')) ?></a></p>
  <?php endif; ?>
  <form class="cvdoc-settings__form" method="get" action="<?= e(url('/app/cv/dokument')) ?>">
    <input type="hidden" name="f" value="1">
    <?php if (!empty($o['ai'])): ?><input type="hidden" name="ai" value="<?= (int) $o['ai'] ?>"><?php endif; ?>
    <?php $pick('v', t('cvdoc.variant'), ['europass' => t('cvdoc.v_europass'), 'de' => t('cvdoc.v_de'), 'uk' => t('cvdoc.v_uk')], $o['v']); ?>
    <?php $pick('lang', t('cvdoc.doc_lang'), ['cs' => t('cvdoc.lang_cs'), 'en' => t('cvdoc.lang_en')], $o['lang']); ?>
    <?php $pick('tpl', t('cvdoc.look'), ['clean' => t('cvdoc.tpl_clean'), 'bold' => t('cvdoc.tpl_bold')], $o['tpl']); ?>

    <fieldset class="choice">
      <legend class="field__label"><?= e(t('cvdoc.sections')) ?></legend>
      <div class="choice__list">
        <?php foreach (CvDocument::SECTIONS as $s): ?>
          <label class="choice__item"><input type="checkbox" name="s[]" value="<?= e($s) ?>"<?= $checked(in_array($s, $o['s'], true)) ?>><span><?= e(t('cvdoc.s_' . $s)) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <?= component('field', ['name' => 'offer', 'id' => 'cvdoc-offer', 'type' => 'select', 'label' => t('cvdoc.offer'), 'value' => $o['offer'], 'options' => ['' => t('cvdoc.offer_none')] + $props['offers'], 'hint' => t('cvdoc.offer_hint')]) ?>
    <?php if ($o['offer'] !== ''): ?>
      <p class="notice" role="status"><?= e($props['hits'] > 0 ? t('cvdoc.hits', ['n' => $props['hits']]) : t('cvdoc.no_hits')) ?></p>
    <?php endif; ?>

    <?= $field('name', ['attrs' => ['maxlength' => CvDocument::LIMITS['name'], 'autocomplete' => 'name']]) ?>
    <?= $field('email', ['type' => 'email', 'attrs' => ['maxlength' => CvDocument::LIMITS['email'], 'autocomplete' => 'email']]) ?>
    <?= $field('phone', ['attrs' => ['maxlength' => CvDocument::LIMITS['phone'], 'autocomplete' => 'tel', 'inputmode' => 'tel']]) ?>
    <?= $field('city', ['attrs' => ['maxlength' => CvDocument::LIMITS['city'], 'autocomplete' => 'address-level2']]) ?>
    <?= $field('about', ['type' => 'textarea', 'rows' => 3, 'hint' => t('cvdoc.about_hint')]) ?>
    <p class="field__hint"><?= e(t('cvdoc.from_profile')) ?> <a href="<?= e(url('/app/profil')) ?>#s-experience"><?= e(t('cvdoc.edit_profile')) ?></a></p>

    <?php if ($props['hasPhoto']): ?>
      <div class="field field--check">
        <input type="checkbox" id="cvdoc-photo" name="photo" value="1"<?= $checked($o['photo']) ?>>
        <label for="cvdoc-photo"><?= e(t('cvdoc.f_photo')) ?></label>
      </div>
    <?php elseif ($o['photo']): ?>
      <input type="hidden" name="photo" value="1">
    <?php endif; ?>

    <button class="btn btn--primary btn--block" type="submit"><?= e(t('cvdoc.apply')) ?></button>
    <p class="field__hint"><?= e(t('cvdoc.not_saved')) ?></p>
  </form>
</aside>
