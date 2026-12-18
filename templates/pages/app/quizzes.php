<?php use App\Guide\Quizzes; ?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('dotazniky', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('quiz.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('quiz.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('quiz.lede')) ?></p>
</header>

<ul class="entity-list">
  <?php foreach (Quizzes::CODES as $code): $def = Quizzes::def($code); $d = $done[$code] ?? null; ?>
  <li class="entity-card">
    <div class="entity-card__head">
      <h2 class="entity-card__title"><a href="<?= e(url('/app/dotazniky/' . $code)) ?>"><?= e(Quizzes::tr([$def['cs']['title'], $def['en']['title']])) ?></a></h2>
      <?php if ($d): ?><span class="badge badge--offer"><?= e(t('quiz.done')) ?></span><?php endif; ?>
    </div>
    <p class="entity-card__meta"><span><?= e(t('quiz.minutes', ['n' => (string) $def['minutes']])) ?></span><?php if ($d): ?><span><?= e(format_date($d['updated_at'])) ?></span><?php endif; ?></p>
    <p class="entity-card__text"><?= e(Quizzes::tr([$def['cs']['lede'], $def['en']['lede']])) ?></p>
    <div class="entity-card__actions">
      <a class="btn <?= $d ? 'btn--ghost' : 'btn--accent' ?> btn--sm" href="<?= e(url('/app/dotazniky/' . $code)) ?>"><?= e($d ? t('quiz.show') : t('quiz.start')) ?></a>
    </div>
  </li>
  <?php endforeach; ?>
</ul>

<p class="panel__text quiz-next"><?= e(t('quiz.then')) ?> <a href="<?= e(url('/app/cesty')) ?>"><?= e(t('quiz.to_paths')) ?></a></p>
