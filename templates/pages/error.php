<?php $s = in_array($status, [404, 405, 419, 500], true) ? $status : 500; $meta = ['title' => (string) $s, 'robots' => 'noindex']; ?>
<section class="page-head page-head--center">
  <p class="eyebrow">[ <?= (int) $status ?> ]</p>
  <h1 class="page-head__title"><?= e(t('error.' . $s)) ?></h1>
  <a class="btn btn--accent" href="<?= e(url('/')) ?>"><?= e(t('error.back')) ?></a>
</section>
