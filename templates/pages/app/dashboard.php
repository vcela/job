<?php
use App\Core\Lang;
use App\Repos\Articles;

$name = trim((string) ($user['name'] ?? ''));
$missing = $completeness['missing'];
$ikigaiDone = $ikigai['completed_at'] !== null;
$ikigaiStarted = $ikigai['step'] > 1;
$nextLinks = ['ikigai' => '/app/ikigai'];
$filled = count(array_filter($levels));
$trackerTotal = array_sum($trackerCounts);
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('home', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('app.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('app.hello', ['name' => $name !== '' ? ', ' . $name : ''])) ?></h1>
  <p class="page-intro__lede"><?= e(t('dash.lede')) ?></p>
</header>
<?php if (!$user['verified_at']): ?><p class="notice"><?= e(t('app.verify_note')) ?></p><?php endif; ?>

<section class="panel journey" aria-labelledby="journey-h">
  <div class="journey__head">
    <h2 class="panel__title" id="journey-h"><?= e(t('journey.title')) ?></h2>
    <p class="journey__count"><?= e(t('journey.count', ['n' => $journey['earned'], 'total' => $journey['total']])) ?><?php if ($journey['streak'] > 0): ?> · <?= e(t('journey.streak', ['n' => $journey['streak']])) ?><?php endif; ?></p>
  </div>
  <div data-koi-click="jump"><?= component('koi-stream', ['percent' => $journey['percent'], 'label' => t('journey.count', ['n' => $journey['earned'], 'total' => $journey['total']]), 'level' => $filled]) ?></div>
  <ul class="journey__badges">
    <?php foreach ($journey['badges'] as $b => $on): ?>
    <li><a class="journey__badge<?= $on ? ' journey__badge--on' : '' ?><?= $b === $journey['next'] ? ' journey__badge--next' : '' ?>" href="<?= e(url(\App\Play\Journey::BADGES[$b])) ?>"><span class="journey__scale" aria-hidden="true"></span><span><?= e(t('journey.b_' . $b)) ?></span><span class="visually-hidden"><?= e($on ? t('journey.done') : t('journey.todo')) ?></span></a></li>
    <?php endforeach; ?>
  </ul>
  <?php if ($journey['next']): ?><p class="panel__text journey__next"><?= e(t('journey.next')) ?> <a href="<?= e(url(\App\Play\Journey::BADGES[$journey['next']])) ?>"><?= e(t('journey.h_' . $journey['next'])) ?></a></p><?php endif; ?>
  <?php if ($journey['earned'] >= 3): ?><?= component('share-form', ['kind' => 'journey']) ?><?php endif; ?>
</section>

<div class="dash-grid">
  <section class="panel dash-grid__map" aria-labelledby="map-h">
    <h2 class="panel__title" id="map-h"><?= e(t('dash.map')) ?></h2>
    <?= component('ikigai-map', ['data' => $ikigai, 'levels' => $levels, 'compact' => true]) ?>
    <?php if ($ikigaiDone): ?>
      <a class="btn btn--primary" href="<?= e(url('/app/ikigai')) ?>"><?= e(t('dash.map_open')) ?></a>
    <?php else: ?>
      <p class="panel__text"><?= e(t('dash.map_empty')) ?></p>
      <a class="btn btn--accent" href="<?= e(url('/app/ikigai')) ?>"><?= e($ikigaiStarted ? t('dash.map_continue') : t('dash.map_start')) ?></a>
    <?php endif; ?>
  </section>

  <section class="panel" aria-labelledby="next-h">
    <h2 class="panel__title" id="next-h"><?= e(t('dash.next')) ?></h2>
    <div class="meter">
      <progress class="meter__bar" max="100" value="<?= (int) $completeness['percent'] ?>" aria-labelledby="dash-meter"></progress>
      <span class="meter__label" id="dash-meter"><?= e(t('dash.complete', ['n' => $completeness['percent']])) ?></span>
    </div>
    <?php if ($missing): ?>
    <ul class="todo">
      <?php foreach (array_slice($missing, 0, 5) as $m): ?>
      <li><a class="todo__item" href="<?= e(url($nextLinks[$m] ?? '/app/profil')) ?>"><span class="todo__box" aria-hidden="true"></span><?= e(t('dash.next_' . $m)) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <?php else: ?>
    <p class="panel__text"><?= e(t('dash.all_done')) ?></p>
    <?php endif; ?>
  </section>
</div>

<?php if ($goal): ?>
<section class="panel panel--dark goal-hero" aria-labelledby="goal-h">
  <h2 class="panel__title" id="goal-h"><?= e(t('goal.mine')) ?>: <?= e($goal['title']) ?></h2>
  <progress class="goal-hero__bar" max="100" value="<?= (int) $goal['progress'] ?>" aria-label="<?= e(t('goal.progress', ['n' => (string) $goal['progress']])) ?>"></progress>
  <p><?= e(t('goal.progress', ['n' => (string) $goal['progress']])) ?><?php if ($goal['next']): ?> · <?= e(t('goal.next')) ?> <strong><?= e($goal['next']['title']) ?></strong><?php endif; ?></p>
  <p><a class="btn btn--accent btn--sm" href="<?= e(url('/app/cil')) ?>"><?= e(t('goal.steps')) ?></a></p>
</section>
<?php else: ?>
<section class="panel" aria-labelledby="goal-h">
  <h2 class="panel__title" id="goal-h"><?= e(t('paths.title')) ?></h2>
  <p class="panel__text"><?= e(t('paths.lede')) ?></p>
  <p><a class="btn btn--accent btn--sm" href="<?= e(url('/app/cesty')) ?>"><?= e(t('quiz.to_paths')) ?></a> <a class="btn btn--ghost btn--sm" href="<?= e(url('/app/dotazniky')) ?>"><?= e(t('quiz.title')) ?></a></p>
</section>
<?php endif; ?>

<section class="panel" aria-labelledby="tr-h">
  <h2 class="panel__title" id="tr-h"><?= e(t('dash.tracker')) ?></h2>
  <?php if ($trackerTotal === 0): ?>
    <p class="panel__text"><?= e(t('dash.tracker_empty')) ?></p>
    <a class="btn btn--accent" href="<?= e(url('/app/nabidky')) ?>#pridat"><?= e(t('jobs.add')) ?></a>
  <?php else: ?>
    <ul class="tracker-sum">
      <?php foreach ($trackerCounts as $st => $n): ?>
      <li class="tracker-sum__item tracker-sum__item--<?= e($st) ?>"><span class="tracker-sum__n"><?= (int) $n ?></span><span class="tracker-sum__label"><?= e(t('tracker.s_' . $st)) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($upcoming): ?>
    <h3 class="panel__sub"><?= e(t('dash.upcoming')) ?></h3>
    <ul class="mini-list">
      <?php foreach ($upcoming as $u): ?>
      <li class="mini-list__item"><a href="<?= e(url('/app/tracker/' . $u['id'])) ?>"><?= e($u['next_action'] ?: $u['title']) ?></a> <time datetime="<?= e($u['next_action_at']) ?>"><?= e(format_date($u['next_action_at'])) ?></time></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <a class="btn btn--primary" href="<?= e(url('/app/tracker')) ?>"><?= e(t('dash.open_tracker')) ?></a>
  <?php endif; ?>
</section>


<section class="dash-read" aria-labelledby="read-h">
  <h2 class="dash-soon__title" id="read-h"><?= e(t('dash.read')) ?></h2>
  <div class="grid grid--3">
    <?php foreach (Articles::latest(Lang::current(), 3) as $a): ?><?= component('article-card', ['article' => $a]) ?><?php endforeach; ?>
  </div>
</section>
