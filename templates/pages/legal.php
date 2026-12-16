<?php use App\Core\Lang; ?>
<section class="page-head">
  <h1 class="page-head__title"><?= e(t('legal.' . $doc)) ?></h1>
</section>
<div class="prose prose--page">
<?php require ROOT . '/templates/legal/' . $doc . '-' . (Lang::current() === 'en' ? 'en' : 'cs') . '.php'; ?>
</div>
