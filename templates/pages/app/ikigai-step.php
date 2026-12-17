<?php
use App\Repos\Ikigai;

$total = Ikigai::STEPS;
$key = $circle ?? 'reflect';
?>
<section class="ikigai-step">
  <nav class="steps" aria-label="<?= e(t('ikigai.progress')) ?>">
    <ol class="steps__list">
      <?php for ($i = 1; $i <= $total; $i++): $label = isset(Ikigai::CIRCLES[$i]) ? t('ikigai.' . Ikigai::CIRCLES[$i] . '_t') : t('ikigai.reflect_t'); ?>
      <li class="steps__item<?= $i < $step ? ' steps__item--done' : '' ?>">
        <?php if ($i <= $ik['step'] && $i !== $step): ?>
        <a class="steps__link" href="<?= e(url('/app/ikigai/krok/' . $i)) ?>"><span class="steps__n"><?= $i ?></span><span class="steps__label"><?= e($label) ?></span></a>
        <?php else: ?>
        <span class="steps__link"<?= $i === $step ? ' aria-current="step"' : '' ?>><span class="steps__n"><?= $i ?></span><span class="steps__label"><?= e($label) ?></span></span>
        <?php endif; ?>
      </li>
      <?php endfor; ?>
    </ol>
  </nav>

  <form method="post" action="<?= e(url('/app/ikigai/krok/' . $step)) ?>" class="panel ikigai-step__card ikigai-step__card--<?= e(str_replace('_', '-', $key)) ?>">
    <?= csrf_field() ?>
    <p class="eyebrow"><?= e(t('ikigai.step_title', ['n' => $step, 'total' => $total])) ?></p>
    <h1 class="ikigai-step__title"><?= e(t('ikigai.' . $key . '_t')) ?></h1>
    <p class="ikigai-step__q"><?= e(t('ikigai.' . $key . '_q')) ?></p>

    <?php if ($circle !== null): ?>
    <div class="ikigai-step__body">
      <?= component('tag-input', ['name' => 'items', 'id' => 'items', 'items' => $ik[$circle], 'suggestions' => $suggestions, 'max' => Ikigai::MAX_ITEMS]) ?>
      <aside class="ikigai-step__prompts" aria-labelledby="prompts-h">
        <h2 class="ikigai-step__prompts-title" id="prompts-h"><?= e(t('ikigai.prompts')) ?></h2>
        <ul><?php for ($i = 1; $i <= 3; $i++): ?><li><?= e(t('ikigai.' . $circle . '_p' . $i)) ?></li><?php endfor; ?></ul>
      </aside>
    </div>
    <?php else: ?>
    <div class="ikigai-step__reflect">
      <?php foreach (Ikigai::REFLECTIONS as $r): ?>
      <div class="field">
        <label class="field__label" for="r-<?= e($r) ?>"><?= e(t('ikigai.r_' . $r)) ?></label>
        <textarea class="field__input" id="r-<?= e($r) ?>" name="reflections[<?= e($r) ?>]" rows="3" maxlength="1000"><?= e($ik['reflections'][$r] ?? '') ?></textarea>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="ikigai-step__actions">
      <?php if ($step > 1): ?><button class="btn btn--ghost" type="submit" name="go" value="back"><?= e(t('ikigai.back')) ?></button><?php endif; ?>
      <button class="btn btn--accent" type="submit" name="go" value="next"><?= e($step === $total ? t('ikigai.finish') : t('ikigai.next')) ?></button>
    </div>
  </form>
</section>
