<?php
use App\Core\Csrf;
use App\Play\Journey;
use App\Repos\Ikigai;

$p = $s['payload'];
$link = abs_url('/s/' . $s['token']);
?>
<section class="page-head share-head">
  <p class="eyebrow"><?= icon('koi', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper($eyebrow)) ?> ]</p>
  <h1 class="page-head__title"><?= e($headline) ?></h1>
</section>

<section class="section section--tight">
<?php if ($s['kind'] === 'type'): ?>
  <?= component('type-card', ['scores' => $p['scores'] ?? [], 'code' => $p['code'] ?? '', 'fits' => $fits]) ?>
<?php elseif ($s['kind'] === 'ikigai'): ?>
  <ul class="share-ikigai">
    <?php foreach (Ikigai::CIRCLES as $c): $lv = (int) ($p['levels'][$c] ?? 0); ?>
    <li class="share-ikigai__circle share-ikigai__circle--l<?= $lv ?>">
      <h2 class="share-ikigai__title"><?= e(t('ikigai.' . $c . '_t')) ?></h2>
      <p class="share-ikigai__level"><?= str_repeat('◆', $lv) . str_repeat('◇', 3 - $lv) ?><span class="visually-hidden"> <?= $lv ?>/3</span></p>
      <?php if (!empty($p['items'][$c])): ?><ul class="share-ikigai__items"><?php foreach ($p['items'][$c] as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
<?php else: ?>
  <div class="panel journey journey--share">
    <?= component('koi-stream', ['percent' => (int) round(($p['earned'] ?? 0) / max(1, $p['total'] ?? 12) * 100), 'label' => $headline, 'level' => min(4, intdiv((int) ($p['earned'] ?? 0), 3))]) ?>
    <?php if (($p['streak'] ?? 0) > 0): ?><p class="journey__streak"><?= e(t('journey.streak', ['n' => (int) $p['streak']])) ?></p><?php endif; ?>
    <ul class="journey__badges">
      <?php foreach (array_keys(Journey::BADGES) as $b): $on = in_array($b, $p['badges'] ?? [], true); ?>
      <li class="journey__badge<?= $on ? ' journey__badge--on' : '' ?>"><span class="journey__scale" aria-hidden="true"></span><span><?= e(t('journey.b_' . $b)) ?></span><span class="visually-hidden"><?= e($on ? t('journey.done') : t('journey.todo')) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
</section>

<section class="section section--tight share-foot">
  <div class="panel share-foot__share">
    <h2 class="panel__title"><?= e(t('share.pass_on')) ?></h2>
    <?= component('share', ['url' => $link, 'title' => $headline, 'text' => $headline . ' · ' . t('brand.name')]) ?>
    <p class="field__hint"><a href="<?= e(url('/s/' . $s['token'] . '/obrazek.png', 'cs')) ?>" download><?= e(t('share.download')) ?></a></p>
    <?php if ($own): ?>
    <form method="post" action="<?= e(url('/s/' . $s['token'] . '/smazat')) ?>" data-confirm="<?= e(t('share.delete_confirm')) ?>">
      <?= Csrf::field() ?>
      <p class="field__hint"><?= e(t('share.views', ['n' => (int) $s['views']])) ?> <button class="link-button" type="submit"><?= e(t('share.delete')) ?></button></p>
    </form>
    <?php endif; ?>
  </div>
  <div class="panel panel--dark share-foot__cta" data-koi-click="jump">
    <?= component('koi', ['state' => 'swim', 'dark' => true, 'class' => 'share-foot__koi']) ?>
    <h2 class="panel__title"><?= e(t('share.your_turn')) ?></h2>
    <p><?= e(t('share.your_turn_p')) ?></p>
    <p><a class="btn btn--accent" href="<?= e(url('/test')) ?>"><?= e(t('share.do_test')) ?></a></p>
  </div>
</section>
