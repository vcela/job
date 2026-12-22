<?php
use App\Core\Lang;
$L = Lang::current() === 'en' ? 'en' : 'cs';
?>
<section class="page-head test-head">
  <p class="eyebrow"><?= icon('koi', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('test.eyebrow'))) ?> ]</p>
  <h1 class="page-head__title"><?= e(t('test.h1')) ?></h1>
  <p class="page-head__lede"><?= e(t('test.lede')) ?></p>
</section>

<form class="panel quiz test-quiz" method="post" action="<?= e(url('/test')) ?>" data-quiz-steps>
  <?= csrf_field() ?>
  <?= component('koi-stream', ['percent' => 0, 'label' => t('test.progress')]) ?>
  <div class="quiz-steps__nav" data-quiz-nav hidden>
    <button class="btn btn--ghost btn--sm" type="button" data-quiz-prev hidden>← <?= e(t('test.prev')) ?></button>
    <span class="quiz-steps__count" data-quiz-count aria-live="polite"></span>
  </div>
  <?php if ($error): ?><p class="notice notice--error" role="alert"><?= e(t('quiz.err')) ?></p><?php endif; ?>
  <?php foreach ($def['items'] as $i => $item): ?>
  <fieldset class="quiz__q">
    <legend class="quiz__text"><span class="quiz__n"><?= $i + 1 ?>.</span> <?= e($L === 'en' ? $item[2] : $item[1]) ?></legend>
    <div class="scale">
      <?php foreach ($def[$L]['scale'] as $v => $label): ?>
      <label class="scale__opt"><input type="radio" name="a[<?= $i ?>]" value="<?= $v + 1 ?>"<?= (int) ($answers[$i] ?? 0) === $v + 1 ? ' checked' : '' ?> required><span><?= e($label) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <?php endforeach; ?>
  <div class="entity-form__bar"><button class="btn btn--accent" type="submit"><?= e(t('test.submit')) ?></button></div>
  <p class="field__hint"><?= e(t('test.private')) ?></p>
</form>
