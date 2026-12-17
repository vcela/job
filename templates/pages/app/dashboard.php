<?php
use App\Core\Lang;
use App\Repos\Articles;

$name = trim((string) ($user['name'] ?? ''));
$missing = $completeness['missing'];
$ikigaiDone = $ikigai['completed_at'] !== null;
$ikigaiStarted = $ikigai['step'] > 1;
$nextLinks = ['ikigai' => '/app/ikigai'];
$soon = [['cesty', 'appnav.paths'], ['radar', 'appnav.radar'], ['work', 'appnav.jobs'], ['firmy', 'appnav.companies'], ['tracker', 'appnav.tracker'], ['cv', 'appnav.cv']];
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('home', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('app.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('app.hello', ['name' => $name !== '' ? ', ' . $name : ''])) ?></h1>
  <p class="page-intro__lede"><?= e(t('dash.lede')) ?></p>
</header>
<?php if (!$user['verified_at']): ?><p class="notice"><?= e(t('app.verify_note')) ?></p><?php endif; ?>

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

<section class="dash-soon" aria-labelledby="soon-h">
  <h2 class="dash-soon__title" id="soon-h"><?= e(t('dash.soon')) ?></h2>
  <p class="dash-soon__lede"><?= e(t('dash.soon_p')) ?></p>
  <ul class="dash-soon__list">
    <?php foreach ($soon as [$ic, $label]): ?>
    <li class="dash-soon__item"><?= icon($ic, 'dash-soon__icon') ?><span><?= e(t($label)) ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="dash-read" aria-labelledby="read-h">
  <h2 class="dash-soon__title" id="read-h"><?= e(t('dash.read')) ?></h2>
  <div class="grid grid--3">
    <?php foreach (Articles::latest(Lang::current(), 3) as $a): ?><?= component('article-card', ['article' => $a]) ?><?php endforeach; ?>
  </div>
</section>
