<section class="page-head">
  <p class="eyebrow"><?= icon('koi', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('test.result_title'))) ?> ]</p>
  <h1 class="page-head__title"><?= e(t('test.you_are')) ?> <?= e(implode(' + ', array_map([\App\Guide\Quizzes::class, 'typeName'], str_split(substr($result['code'], 0, 2))))) ?></h1>
  <p class="page-head__lede"><?= e(t('test.result_lede')) ?></p>
</section>
<section class="section section--tight">
  <?= component('type-card', ['scores' => $result['scores'], 'code' => $result['code'], 'fits' => $fits]) ?>
</section>
<section class="section section--tight test-next">
  <div class="panel panel--dark test-next__card" data-koi-click="jump">
    <?= component('koi', ['state' => 'swim', 'dark' => true, 'class' => 'test-next__koi']) ?>
    <h2 class="panel__title"><?= e(t('test.next_h')) ?></h2>
    <p><?= e(t('test.next_p')) ?></p>
    <p><a class="btn btn--accent" href="<?= e(url('/registrace')) ?>"><?= e(t('test.register')) ?></a> <a class="btn btn--ghost-dark" href="<?= e(url('/prihlaseni')) ?>"><?= e(t('test.login')) ?></a></p>
  </div>
  <form class="panel test-next__share" method="post" action="<?= e(url('/test/sdilet')) ?>">
    <?= csrf_field() ?>
    <h2 class="panel__title"><?= e(t('test.share_h')) ?></h2>
    <p class="panel__text"><?= e(t('test.share_p')) ?></p>
    <button class="btn btn--primary" type="submit"><?= e(t('share.create')) ?></button>
  </form>
</section>
