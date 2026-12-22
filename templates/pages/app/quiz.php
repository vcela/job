<?php
use App\Core\Lang;
use App\Guide\Quizzes;
$L = Lang::current() === 'en' ? 'en' : 'cs';
$title = $def[$L]['title'];
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('dotazniky', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('quiz.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e($title) ?></h1>
  <p class="page-intro__lede"><?= e($def[$L]['lede']) ?> <a href="<?= e(url('/app/dotazniky')) ?>">← <?= e(t('form.back')) ?></a></p>
</header>

<?php if ($result): ?>
<section class="panel panel--dark quiz-result" id="vysledek" aria-labelledby="res-h">
  <h2 class="panel__title" id="res-h"><?= e(t('quiz.result')) ?></h2>
  <?php if ($code === 'discover'): ?>
    <p class="quiz-result__big"><?= e(implode(' + ', array_map([Quizzes::class, 'typeName'], str_split(substr($result['code'], 0, 2))))) ?></p>
    <ul class="bars">
      <?php foreach ($result['scores'] as $letter => $v): [$name, $desc] = Quizzes::type($letter); ?>
      <li class="bars__row">
        <span class="bars__label"><?= e($name) ?></span>
        <span class="bars__track"><span class="bars__fill bars__fill--<?= (int) round($v / 10) * 10 ?>"></span></span>
        <span class="bars__value"><?= (int) $v ?> %</span>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php foreach (str_split(substr($result['code'], 0, 2)) as $letter): [$name, $desc] = Quizzes::type($letter); ?>
      <p><strong><?= e($name) ?>:</strong> <?= e($desc) ?></p>
    <?php endforeach; ?>
  <?php elseif ($code === 'transfer'): ?>
    <?php $labels = []; foreach ($def['items'] as [$k, $cs, $en]) { $labels[$k] = $L === 'en' ? $en : $cs; } ?>
    <?php if ($result['strengths']): ?><p><?= e(t('quiz.transfer_strong')) ?> <strong><?= e(implode(', ', array_map(static fn($k) => $labels[$k], $result['strengths']))) ?></strong></p><?php endif; ?>
    <?php if ($result['some']): ?><p><?= e(t('quiz.transfer_some')) ?> <?= e(implode(', ', array_map(static fn($k) => $labels[$k], $result['some']))) ?></p><?php endif; ?>
    <p><?= e(t('quiz.transfer_use')) ?></p>
  <?php elseif ($code === 'relocation'): ?>
    <p class="quiz-result__big"><?= e(t('quiz.reloc_' . $result['level'])) ?></p>
    <?php if ($result['countries']): ?><p><?= e(t('quiz.reloc_countries')) ?> <strong><?= e(implode(', ', array_map(static fn($c) => t('country.' . $c), $result['countries']))) ?></strong></p><?php endif; ?>
    <ul class="quiz-result__tips"><?php foreach ($result['tips'] as $tip): ?><li><?= e(t('quiz.reloc_tip_' . $tip)) ?></li><?php endforeach; ?></ul>
  <?php else: ?>
    <p class="quiz-result__big"><?= e(t('quiz.biz_' . $result['route'])) ?></p>
    <p><?= e(t('quiz.biz_' . $result['route'] . '_p')) ?></p>
  <?php endif; ?>
  <div class="quiz-result__bar">
    <a class="btn btn--accent btn--sm" href="<?= e(url('/app/cesty')) ?>"><?= e(t('quiz.to_paths')) ?></a>
    <a class="btn btn--ghost-dark btn--sm" href="#otazky"><?= e(t('quiz.redo')) ?></a>
  </div>
  <?php if ($code === 'discover'): ?><?= component('share-form', ['kind' => 'type', 'dark' => true]) ?><?php endif; ?>
</section>
<?php endif; ?>

<form class="panel quiz" id="otazky" method="post" action="<?= e(url('/app/dotazniky/' . $code)) ?>"<?= $result ? '' : ' data-quiz-steps' ?>>
  <?= csrf_field() ?>
  <?php if (!$result): ?>
  <?= component('koi-stream', ['percent' => 0, 'label' => t('test.progress')]) ?>
  <div class="quiz-steps__nav" data-quiz-nav hidden>
    <button class="btn btn--ghost btn--sm" type="button" data-quiz-prev hidden>← <?= e(t('test.prev')) ?></button>
    <span class="quiz-steps__count" data-quiz-count aria-live="polite"></span>
  </div>
  <?php endif; ?>
  <?php if ($error): ?><p class="notice notice--error" role="alert"><?= e(t('quiz.err')) ?></p><?php endif; ?>
  <?php if ($code === 'discover'): ?>
    <?php foreach ($def['items'] as $i => $item): $q = $L === 'en' ? $item[2] : $item[1]; ?>
    <fieldset class="quiz__q">
      <legend class="quiz__text"><span class="quiz__n"><?= $i + 1 ?>.</span> <?= e($q) ?></legend>
      <div class="scale">
        <?php foreach ($def[$L]['scale'] as $v => $label): ?>
        <label class="scale__opt"><input type="radio" name="a[<?= $i ?>]" value="<?= $v + 1 ?>"<?= (int) ($answers[$i] ?? 0) === $v + 1 ? ' checked' : '' ?> required><span><?= e($label) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <?php endforeach; ?>
  <?php elseif ($code === 'transfer'): ?>
    <?php foreach ($def['items'] as [$key, $cs, $en]): ?>
    <fieldset class="quiz__q">
      <legend class="quiz__text"><?= e($L === 'en' ? $en : $cs) ?></legend>
      <div class="scale scale--3">
        <?php foreach ($def[$L]['scale'] as $v => $label): ?>
        <label class="scale__opt"><input type="radio" name="a[<?= e($key) ?>]" value="<?= $v ?>"<?= (int) ($answers[$key] ?? 0) === $v ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <?php endforeach; ?>
  <?php else: ?>
    <?php foreach ($def['questions'] as [$key, $cs, $en, $options]): ?>
    <fieldset class="quiz__q">
      <legend class="quiz__text"><?= e($L === 'en' ? $en : $cs) ?></legend>
      <div class="scale scale--wrap">
        <?php foreach ($options as $v => $pair): ?>
        <label class="scale__opt"><input type="radio" name="a[<?= e($key) ?>]" value="<?= e((string) $v) ?>"<?= (string) ($answers[$key] ?? '') === (string) $v ? ' checked' : '' ?> required><span><?= e($L === 'en' ? $pair[1] : $pair[0]) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <?php endforeach; ?>
  <?php endif; ?>
  <div class="entity-form__bar"><button class="btn btn--accent" type="submit"><?= e(t('quiz.submit')) ?></button></div>
</form>
