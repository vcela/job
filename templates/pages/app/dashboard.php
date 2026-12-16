<?php use App\Core\Lang; use App\Repos\Articles; $name = trim((string) ($user['name'] ?? '')); ?>
<section class="dash">
  <p class="eyebrow"><?= icon('home', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('app.title'))) ?> ]</p>
  <h1 class="dash__title"><?= e(t('app.hello', ['name' => $name !== '' ? ', ' . $name : ''])) ?></h1>
  <?php if (!$user['verified_at']): ?><p class="notice"><?= e(t('app.verify_note')) ?></p><?php endif; ?>
  <p class="dash__lede"><?= e(t('app.soon')) ?></p>
  <div class="grid grid--3">
    <?php foreach (Articles::latest(Lang::current(), 3) as $a): ?><?= component('article-card', ['article' => $a]) ?><?php endforeach; ?>
  </div>
</section>
