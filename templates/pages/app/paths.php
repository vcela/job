<?php
use App\Guide\Paths;
$bandIcons = ['close' => 'work', 'hybrid' => 'ikigai', 'outside' => 'cesty'];
$circles = ['love', 'good_at', 'world_needs', 'paid_for'];
$empty = !array_filter($bands);
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('cesty', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('paths.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('paths.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('paths.lede')) ?></p>
</header>

<?php if ($goal): ?>
<a class="goal-strip" href="<?= e(url('/app/cil')) ?>">
  <span class="goal-strip__label"><?= e(t('goal.mine')) ?></span>
  <strong class="goal-strip__title"><?= e($goal['title']) ?></strong>
  <span class="goal-strip__meta"><?= e(t('goal.progress', ['n' => (string) $goal['progress']])) ?> →</span>
</a>
<?php endif; ?>

<?php if ($ctx['filled'] < 4 || !isset($quizzes['discover'])): ?>
<p class="notice"><?= e(t('paths.better')) ?>
  <?php if (!isset($quizzes['discover'])): ?><a href="<?= e(url('/app/dotazniky/discover')) ?>"><?= e(t('paths.do_discover')) ?></a><?php endif; ?>
  <?php if ($ctx['filled'] < 4): ?> <a href="<?= e(url('/app/profil')) ?>"><?= e(t('paths.do_profile')) ?></a><?php endif; ?>
</p>
<?php endif; ?>

<p class="paths-links"><a class="btn btn--ghost btn--sm" href="<?= e(url('/app/cesty/matice')) ?>"><?= e(t('matrix.title')) ?></a> <a class="btn btn--ghost btn--sm" href="#vlastni"><?= e(t('paths.own')) ?></a></p>

<?php if ($empty): ?>
  <p class="empty"><?= e(t('paths.empty')) ?></p>
<?php endif; ?>

<?php foreach ($bands as $band => $list): if (!$list) { continue; } ?>
<section class="path-band" aria-labelledby="band-<?= e($band) ?>">
  <div class="path-band__head">
    <h2 class="path-band__title" id="band-<?= e($band) ?>"><?= icon($bandIcons[$band], 'path-band__icon') ?><?= e(t('paths.band_' . $band)) ?></h2>
    <p class="path-band__lede"><?= e(t('paths.band_' . $band . '_p')) ?></p>
  </div>
  <ul class="path-list">
    <?php foreach ($list as $p): ?>
    <li class="path-card">
      <div class="path-card__head">
        <h3 class="path-card__title"><a href="<?= e(url('/ai-radar/' . $p['slug'])) ?>"><?= e($p['name']) ?></a></h3>
        <span class="path-card__match" title="<?= e(t('paths.match_hint')) ?>"><?= (int) $p['match'] ?> %<span class="visually-hidden"> <?= e(t('paths.match')) ?></span></span>
      </div>
      <p class="path-card__why"><?= e(Paths::why($p)) ?></p>
      <dl class="ikigai-bars">
        <?php foreach ($circles as $c): ?>
        <div class="ikigai-bars__row<?= $p['weak'] === $c ? ' ikigai-bars__row--weak' : '' ?>">
          <dt><?= e(t('ikigai.' . $c . '_t')) ?></dt>
          <dd><span class="bars__track"><span class="bars__fill bars__fill--<?= (int) round($p['ikigai'][$c] / 10) * 10 ?>"></span></span><span class="visually-hidden"><?= (int) $p['ikigai'][$c] ?> %</span></dd>
        </div>
        <?php endforeach; ?>
      </dl>
      <p class="path-card__weak"><?= e(t('paths.weak_' . $p['weak'])) ?></p>
      <p class="path-card__meta">
        <span><?= e(t('radar.t_' . $p['trend'])) ?></span>
        <span><?= e(t('paths.pay', ['n' => str_repeat('●', $p['pay']) . str_repeat('○', 5 - $p['pay'])])) ?></span>
        <span><?= e(t('paths.effort_' . min(3, (int) ceil($p['effort'] / 2)))) ?></span>
      </p>
      <div class="path-card__actions">
        <form method="post" action="<?= e(url('/app/cesty/cil')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="slug" value="<?= e($p['slug']) ?>"><input type="hidden" name="band" value="<?= e($band) ?>">
          <button class="btn btn--primary btn--sm" type="submit"><?= e(t('paths.set_goal')) ?><span class="visually-hidden">: <?= e($p['name']) ?></span></button>
        </form>
        <a class="btn btn--ghost btn--sm" href="<?= e(url('/app/hledani?q=' . rawurlencode(preg_replace('/\/\S*|\s+(a|and)\s+.*$/u', '', $p['name'])))) ?>"><?= e(t('paths.offers')) ?></a>
      </div>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endforeach; ?>

<section class="panel panel--dark own" id="vlastni" aria-labelledby="own-h">
  <h2 class="panel__title" id="own-h"><?= e(t('paths.own')) ?></h2>
  <p><?= e(t('paths.own_p')) ?></p>
  <?php if ($aiError): ?><p class="notice notice--error" role="alert"><?= e(t($aiError)) ?></p><?php endif; ?>
  <?php if ($ideas): ?>
  <ul class="idea-list">
    <?php foreach ($ideas as $i => $idea): ?>
    <li class="idea">
      <h3 class="idea__title"><?= e($idea['title']) ?></h3>
      <p><?= e($idea['concept']) ?></p>
      <p class="idea__fit"><?= e($idea['fit']) ?></p>
      <dl class="idea__facts">
        <div><dt><?= e(t('paths.idea_audience')) ?></dt><dd><?= e($idea['audience']) ?></dd></div>
        <div><dt><?= e(t('paths.idea_income')) ?></dt><dd><?= e($idea['income']) ?></dd></div>
        <div><dt><?= e(t('paths.idea_risks')) ?></dt><dd><?= e(implode('; ', $idea['risks'])) ?></dd></div>
      </dl>
      <ol class="idea__steps"><?php foreach ($idea['first_steps'] as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ol>
      <form method="post" action="<?= e(url('/app/cesty/napad-cil')) ?>">
        <?= csrf_field() ?><input type="hidden" name="i" value="<?= (int) $i ?>">
        <button class="btn btn--accent btn--sm" type="submit"><?= e(t('paths.set_goal')) ?><span class="visually-hidden">: <?= e($idea['title']) ?></span></button>
      </form>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <?php if ($aiOn): ?>
  <form method="post" action="<?= e(url('/app/cesty/napady')) ?>" class="own__form" data-busy="<?= e(t('paths.own_busy')) ?>">
    <?= csrf_field() ?>
    <button class="btn btn--accent" type="submit"<?= $ideasLeft === 0 ? ' disabled' : '' ?>><?= e($ideas ? t('paths.own_again') : t('paths.own_go')) ?></button>
    <span class="own__left"><?= e(t('paths.own_left', ['n' => (string) $ideasLeft])) ?></span>
  </form>
  <p class="own__note"><?= e(t('paths.own_note')) ?></p>
  <?php else: ?>
  <p><?= e(t('paths.ai_err_off')) ?></p>
  <?php endif; ?>
</section>

<p class="radar-meta paths-method"><?= e(t('paths.method')) ?></p>
