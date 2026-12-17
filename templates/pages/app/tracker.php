<?php
$companyOptions = ['' => t('form.none')];
foreach ($companies as $c) {
    $companyOptions[(string) $c['id']] = $c['name'];
}
$total = array_sum(array_map('count', $board));
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('tracker', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('tracker.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('tracker.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('tracker.lede')) ?></p>
</header>

<details class="panel add-box"<?= $total === 0 ? ' open' : '' ?>>
  <summary class="add-box__summary"><?= e(t('tracker.add')) ?></summary>
  <form class="entity-form" method="post" action="<?= e(url('/app/tracker')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <?= component('field', ['name' => 'title', 'label' => t('tracker.add_title'), 'required' => true, 'hint' => t('tracker.add_hint'), 'attrs' => ['maxlength' => 200]]) ?>
      <?php if (count($companyOptions) > 1): ?>
      <?= component('field', ['name' => 'company_id', 'label' => t('jobs.company'), 'type' => 'select', 'options' => $companyOptions]) ?>
      <?php endif; ?>
    </div>
    <div class="entity-form__bar"><button class="btn btn--accent" type="submit"><?= e(t('tracker.add')) ?></button></div>
  </form>
</details>

<?= component('kanban', ['board' => $board]) ?>
