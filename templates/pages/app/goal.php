<?php
$today = date('Y-m-d');
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('cil', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('goal.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e($goal ? $goal['title'] : t('goal.title')) ?></h1>
  <p class="page-intro__lede"><?= e($goal ? ($goal['why'] ?: t('goal.lede')) : t('goal.lede')) ?></p>
</header>

<?php if (!$goal): ?>
  <section class="panel">
    <p class="panel__text"><?= e(t('goal.none')) ?></p>
    <a class="btn btn--accent" href="<?= e(url('/app/cesty')) ?>"><?= e(t('goal.pick')) ?></a>
  </section>
<?php else: ?>
<section class="panel panel--dark goal-hero" aria-labelledby="gh">
  <h2 class="visually-hidden" id="gh"><?= e(t('goal.mine')) ?></h2>
  <div class="goal-hero__stats">
    <p><span class="goal-hero__n"><?= (int) $goal['progress'] ?> %</span><span><?= e(t('goal.done_n', ['done' => (string) $goal['done'], 'total' => (string) $goal['total']])) ?></span></p>
    <?php if ($goal['target_date']): ?><p><span class="goal-hero__n goal-hero__n--sm"><?= e(format_date($goal['target_date'])) ?></span><span><?= e(t('goal.target')) ?></span></p><?php endif; ?>
  </div>
  <progress class="goal-hero__bar" max="100" value="<?= (int) $goal['progress'] ?>" aria-label="<?= e(t('goal.progress', ['n' => (string) $goal['progress']])) ?>"></progress>
  <?php if ($goal['next']): ?><p class="goal-hero__next"><?= e(t('goal.next')) ?> <strong><?= e($goal['next']['title']) ?></strong></p><?php endif; ?>
  <?php if ($goal['slug']): ?><p><a class="goal-hero__link" href="<?= e(url('/ai-radar/' . $goal['slug'])) ?>"><?= e(t('goal.outlook')) ?> →</a></p><?php endif; ?>
</section>

<section class="panel" id="kroky" aria-labelledby="steps-h">
  <h2 class="panel__title" id="steps-h"><?= e(t('goal.steps')) ?></h2>
  <ol class="steps">
    <?php foreach ($goal['steps'] as $s): $done = $s['done_at'] !== null; $late = !$done && $s['due'] && $s['due'] < $today; ?>
    <li class="steps__item<?= $done ? ' steps__item--done' : '' ?><?= $late ? ' steps__item--late' : '' ?>">
      <form method="post" action="<?= e(url('/app/cil/krok/' . $s['id'] . '/hotovo')) ?>" class="steps__check">
        <?= csrf_field() ?>
        <button type="submit" class="steps__box" aria-pressed="<?= $done ? 'true' : 'false' ?>"><span class="visually-hidden"><?= e($done ? t('goal.undo') : t('goal.mark')) ?>: <?= e($s['title']) ?></span></button>
      </form>
      <div class="steps__body">
        <p class="steps__title"><?php if ($s['link']): ?><a href="<?= e(url($s['link'])) ?>"><?= e($s['title']) ?></a><?php else: ?><?= e($s['title']) ?><?php endif; ?></p>
        <p class="steps__meta">
          <span class="badge badge--idea"><?= e(t('goal.type_' . $s['type'])) ?></span>
          <?php if ($s['due']): ?><time datetime="<?= e($s['due']) ?>"><?= e(format_date($s['due'])) ?></time><?php endif; ?>
          <?php if ($late): ?><span class="steps__late"><?= e(t('goal.late')) ?></span><?php endif; ?>
          <?php if ($s['tracker_id']): ?><a href="<?= e(url('/app/tracker/' . $s['tracker_id'])) ?>"><?= e(t('tracker.title')) ?></a><?php endif; ?>
        </p>
      </div>
      <?php if (!$done): ?>
      <details class="steps__more">
        <summary class="btn btn--ghost btn--sm"><?= e(t('goal.edit')) ?><span class="visually-hidden">: <?= e($s['title']) ?></span></summary>
        <div class="steps__tools">
          <form method="post" action="<?= e(url('/app/cil/krok/' . $s['id'] . '/termin')) ?>" class="steps__due">
            <?= csrf_field() ?>
            <label class="visually-hidden" for="due-<?= (int) $s['id'] ?>"><?= e(t('goal.due')) ?></label>
            <input class="field__input" type="date" id="due-<?= (int) $s['id'] ?>" name="due" value="<?= e((string) $s['due']) ?>">
            <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('goal.set_due')) ?></button>
          </form>
          <?php if (!$s['tracker_id']): ?>
          <form method="post" action="<?= e(url('/app/cil/krok/' . $s['id'] . '/tracker')) ?>"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit"><?= e(t('goal.to_tracker')) ?></button></form>
          <?php endif; ?>
          <form method="post" action="<?= e(url('/app/cil/krok/' . $s['id'] . '/smazat')) ?>" data-confirm="<?= e(t('form.delete_confirm')) ?>"><?= csrf_field() ?><button class="btn btn--danger btn--sm" type="submit"><?= e(t('form.delete')) ?></button></form>
        </div>
      </details>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ol>

  <form method="post" action="<?= e(url('/app/cil/krok')) ?>" class="steps-add">
    <?= csrf_field() ?>
    <?= component('field', ['name' => 'title', 'label' => t('goal.add'), 'required' => true, 'attrs' => ['maxlength' => '200']]) ?>
    <?= component('field', ['name' => 'due', 'label' => t('goal.due'), 'type' => 'date', 'optional' => true]) ?>
    <div class="steps-add__bar"><button class="btn btn--primary btn--sm" type="submit"><?= e(t('goal.add_btn')) ?></button></div>
  </form>
</section>

<form method="post" action="<?= e(url('/app/cil/zrusit')) ?>" data-confirm="<?= e(t('goal.abandon_confirm')) ?>" class="goal-abandon">
  <?= csrf_field() ?>
  <button class="btn btn--danger btn--sm" type="submit"><?= e(t('goal.abandon')) ?></button>
</form>
<?php endif; ?>
