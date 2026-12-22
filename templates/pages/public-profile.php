<?php
use App\Repos\Profile;

$show = static fn(string $s): bool => in_array($s, $pp['sections'], true);
$p = $profile['profile'];
$hard = array_values(array_filter($profile['skills'], static fn(array $s): bool => $s['kind'] === 'hard'));
$soft = array_values(array_filter($profile['skills'], static fn(array $s): bool => $s['kind'] === 'soft'));
$hasWork = !empty($p['headline']) || $profession || !empty($p['location']) || $profile['work_modes'] || $profile['languages'] || $profile['experience'];
$hasDream = $pp['dream'] || $pp['help_with'] || $pp['open_to'];
$hasSkills = $profile['skills'] || $profile['interests'];
$o = static fn(string $k): string => (string) ($old[$k] ?? '');
$nick = $pp['nick'];
?>
<article class="pub-page">
  <?php if ($preview): ?>
  <p class="notice pub-page__preview" role="status"><?= e(t('pub.preview_note')) ?> <a href="<?= e(url('/app/verejny-profil')) ?>"><?= e(t('pub.preview_back')) ?></a></p>
  <?php endif; ?>

  <header class="pub-hero">
    <?php if ($avatar): ?>
    <img class="pub-avatar pub-avatar--lg" src="<?= e($avatar) ?>" width="160" height="160" alt="<?= e(t('pub.photo_of', ['name' => $name])) ?>">
    <?php else: ?>
    <span class="pub-avatar pub-avatar--lg pub-avatar--empty" aria-hidden="true"><?= icon('profil-verejny', 'pub-avatar__icon') ?></span>
    <?php endif; ?>
    <div class="pub-hero__text">
      <p class="eyebrow"><?= icon('profil-verejny', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('pub.public_eyebrow'))) ?> ]</p>
      <h1 class="pub-hero__name"><?= e($name) ?></h1>
      <?php if (!empty($p['headline'])): ?><p class="pub-hero__headline"><?= e($p['headline']) ?></p><?php endif; ?>
      <?php if ($pp['intro']): ?><p class="pub-hero__intro"><?= nl2br(e($pp['intro'])) ?></p><?php endif; ?>
      <?php if ($pp['open_to']): ?>
      <ul class="pub-tags" aria-label="<?= e(t('pub.open_to_public')) ?>">
        <?php foreach ($pp['open_to'] as $ot): ?><li class="pub-tags__item"><?= e(t('pub.ot_' . $ot)) ?></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <a class="btn btn--accent btn--sm pub-hero__cta" href="#kontakt"><?= e(t('pub.contact_cta')) ?></a>
    </div>
  </header>

  <?php if ($show('ikigai') && $hasIkigai): ?>
  <section class="pub-section" aria-labelledby="pub-ikigai">
    <h2 class="pub-section__title" id="pub-ikigai"><?= e(t('pub.sec_ikigai_h')) ?></h2>
    <p class="pub-section__lede"><?= e(t('pub.ikigai_lede', ['name' => $name])) ?></p>
    <div class="panel"><?= component('ikigai-map', ['data' => $ik, 'levels' => $levels]) ?></div>
  </section>
  <?php endif; ?>

  <?php if ($show('work') && $hasWork): ?>
  <section class="pub-section" aria-labelledby="pub-work">
    <h2 class="pub-section__title" id="pub-work"><?= e(t('pub.sec_work_h')) ?></h2>
    <dl class="pub-facts">
      <?php if (!empty($p['headline'])): ?><div class="pub-facts__item"><dt><?= e(t('pub.f_headline')) ?></dt><dd><?= e($p['headline']) ?></dd></div><?php endif; ?>
      <?php if ($profession): ?><div class="pub-facts__item"><dt><?= e(t('pub.f_profession')) ?></dt><dd><a href="<?= e(url('/ai-radar/' . $profession['slug'])) ?>"><?= e($profession['name']) ?></a></dd></div><?php endif; ?>
      <?php if (!empty($p['location'])): ?><div class="pub-facts__item"><dt><?= e(t('pub.f_location')) ?></dt><dd><?= e($p['location']) ?></dd></div><?php endif; ?>
      <?php if ($profile['work_modes']): ?><div class="pub-facts__item"><dt><?= e(t('pub.f_modes')) ?></dt><dd><?= e(implode(', ', array_map(static fn(string $m): string => t('profile.wm_' . $m), array_intersect($profile['work_modes'], Profile::WORK_MODES)))) ?></dd></div><?php endif; ?>
      <?php if ($profile['languages']): ?><div class="pub-facts__item"><dt><?= e(t('pub.f_languages')) ?></dt><dd><?= e(implode(', ', array_map(static fn(array $l): string => $l['lang'] . ' ' . $l['cefr'], $profile['languages']))) ?></dd></div><?php endif; ?>
    </dl>
    <?php if ($profile['experience']): ?>
    <ol class="pub-timeline">
      <?php foreach (array_slice($profile['experience'], 0, 8) as $x): ?>
      <li class="pub-timeline__item">
        <p class="pub-timeline__title"><strong><?= e($x['title']) ?></strong><?= $x['company'] ? ' · ' . e($x['company']) : '' ?></p>
        <?php if ($x['period']): ?><p class="pub-timeline__period"><?= e($x['period']) ?></p><?php endif; ?>
        <?php if ($x['description']): ?><p class="pub-timeline__note"><?= e($x['description']) ?></p><?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($show('dream') && $hasDream): ?>
  <section class="pub-section" aria-labelledby="pub-dream">
    <div class="card-dark pub-dream">
      <h2 class="pub-dream__title" id="pub-dream"><?= e(t('pub.sec_dream_h')) ?></h2>
      <?php if ($pp['dream']): ?><p class="pub-dream__text"><?= nl2br(e($pp['dream'])) ?></p><?php endif; ?>
      <?php if ($pp['help_with']): ?>
      <h3 class="pub-dream__sub"><?= e(t('pub.help_with_public')) ?></h3>
      <p class="pub-dream__text"><?= nl2br(e($pp['help_with'])) ?></p>
      <?php endif; ?>
      <?php if ($pp['open_to']): ?>
      <h3 class="pub-dream__sub"><?= e(t('pub.open_to_public')) ?></h3>
      <ul class="card-dark__tags"><?php foreach ($pp['open_to'] as $ot): ?><li><?= e(t('pub.ot_' . $ot)) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($items): ?>
  <section class="pub-section" aria-labelledby="pub-portfolio">
    <h2 class="pub-section__title" id="pub-portfolio"><?= e(t('pub.sec_portfolio_h')) ?></h2>
    <?= component('portfolio-grid', ['items' => $items]) ?>
  </section>
  <?php endif; ?>

  <?php if ($show('skills') && $hasSkills): ?>
  <section class="pub-section" aria-labelledby="pub-skills">
    <h2 class="pub-section__title" id="pub-skills"><?= e(t('pub.sec_skills_h')) ?></h2>
    <div class="pub-skills">
      <?php foreach ([['hard', $hard], ['soft', $soft]] as [$kind, $rows]): if (!$rows) { continue; } ?>
      <div class="pub-skills__group">
        <h3 class="pub-skills__title"><?= e(t('pub.skills_' . $kind)) ?></h3>
        <ul class="pub-skills__list">
          <?php foreach ($rows as $s): $lvl = max(1, min(5, (int) $s['level'])); ?>
          <li class="pub-skill"><span class="pub-skill__name"><?= e($s['name']) ?></span> <span class="pub-skill__dots pub-skill__dots--<?= $lvl ?>" role="img" aria-label="<?= e(t('pub.skill_level', ['n' => $lvl])) ?>"></span></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>
      <?php if ($profile['interests']): ?>
      <div class="pub-skills__group">
        <h3 class="pub-skills__title"><?= e(t('pub.interests')) ?></h3>
        <ul class="chips"><?php foreach ($profile['interests'] as $in): ?><li class="chip chip--static"><?= e($in['name']) ?></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if (!$preview): ?>
  <section class="pub-section pub-contact" aria-labelledby="pub-contact" id="kontakt">
    <h2 class="pub-section__title" id="pub-contact"><?= e(t('pub.contact_h', ['name' => $name])) ?></h2>
    <p class="pub-section__lede"><?= e(t('pub.contact_lede')) ?></p>
    <form class="panel pub-contact__form" method="post" action="<?= e(url('/u/' . $nick . '/zprava')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="t" value="<?= e($formToken) ?>">
      <div class="field field--hp" aria-hidden="true">
        <label for="c-website">Website</label>
        <input id="c-website" name="website" type="text" tabindex="-1" autocomplete="off">
      </div>
      <div class="form-grid">
        <?= component('field', ['name' => 'from_name', 'id' => 'c-name', 'label' => t('pub.c_name'), 'required' => true, 'value' => $o('from_name'), 'attrs' => ['maxlength' => 80, 'autocomplete' => 'name']]) ?>
        <?= component('field', ['name' => 'from_email', 'id' => 'c-email', 'label' => t('pub.c_email'), 'type' => 'email', 'required' => true, 'value' => $o('from_email'), 'hint' => t('pub.c_email_hint'), 'attrs' => ['maxlength' => 190, 'autocomplete' => 'email']]) ?>
      </div>
      <?= component('field', ['name' => 'body', 'id' => 'c-body', 'label' => t('pub.c_body'), 'type' => 'textarea', 'rows' => 5, 'required' => true, 'value' => $o('body'), 'attrs' => ['minlength' => 10, 'maxlength' => 3000]]) ?>
      <p class="field__hint"><?= e(t('pub.c_privacy')) ?> <a href="<?= e(url('/soukromi')) ?>"><?= e(t('pub.privacy_link')) ?></a></p>
      <button class="btn btn--accent" type="submit"><?= e(t('pub.c_send')) ?></button>
    </form>
  </section>

  <details class="pub-report" id="nahlasit">
    <summary class="pub-report__summary"><?= e(t('pub.report')) ?></summary>
    <form class="pub-report__form" method="post" action="<?= e(url('/u/' . $nick . '/nahlasit')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="t" value="<?= e($formToken) ?>">
      <div class="field field--hp" aria-hidden="true">
        <label for="r-website">Website</label>
        <input id="r-website" name="website" type="text" tabindex="-1" autocomplete="off">
      </div>
      <?= component('field', ['name' => 'reason', 'id' => 'r-reason', 'label' => t('pub.report_reason'), 'type' => 'textarea', 'rows' => 3, 'required' => true, 'attrs' => ['minlength' => 5, 'maxlength' => 1000]]) ?>
      <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('pub.report_send')) ?></button>
    </form>
  </details>
  <?php endif; ?>

  <aside class="pub-made">
    <p><?= e(t('pub.made_with', ['brand' => t('brand.name')])) ?> <a href="<?= e(url('/')) ?>"><?= e(t('pub.made_cta')) ?></a></p>
  </aside>
</article>
