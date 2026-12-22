<?php
use App\Repos\Profile;

$p = $form['profile'];
$v = $form['values'] ?? [];
$checked = static fn(bool $on): string => $on ? ' checked' : '';
$selected = static fn(bool $on): string => $on ? ' selected' : '';
$countryNames = ['CZ' => 'Česko / Czechia', 'DE' => 'Německo / Germany', 'AT' => 'Rakousko / Austria', 'CH' => 'Švýcarsko / Switzerland', 'IT' => 'Itálie / Italy', 'ES' => 'Španělsko / Spain', 'GB' => 'Velká Británie / UK'];
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('about', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('profile.title'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('profile.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('profile.lede')) ?></p>
  <a class="btn btn--ghost btn--sm page-intro__action" href="<?= e(url('/app/cv')) ?>"><?= icon('cv', 'btn__icon') ?><?= e(t('profile.from_cv')) ?></a>
  <a class="btn btn--ghost btn--sm page-intro__action" href="<?= e(url('/app/verejny-profil')) ?>"><?= icon('profil-verejny', 'btn__icon') ?><?= e(t('pub.profile_cta')) ?></a>
  <div class="meter">
    <progress class="meter__bar" max="100" value="<?= (int) $completeness['percent'] ?>" aria-labelledby="meter-label"></progress>
    <span class="meter__label" id="meter-label"><?= e(t('dash.complete', ['n' => $completeness['percent']])) ?></span>
  </div>
</header>

<form method="post" action="<?= e(url('/app/profil')) ?>" class="profile-form">
  <?= csrf_field() ?>

  <section class="panel" aria-labelledby="s-basic">
    <h2 class="panel__title" id="s-basic"><?= e(t('profile.s_basic')) ?></h2>
    <fieldset class="choice">
      <legend class="field__label"><?= e(t('profile.goal')) ?></legend>
      <div class="choice__list">
        <?php foreach (Profile::GOALS as $g): ?>
        <label class="choice__item"><input type="radio" name="main_goal" value="<?= e($g) ?>"<?= $checked(($p['main_goal'] ?? '') === $g) ?>><span><?= e(t('profile.goal_' . $g)) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="form-grid">
      <div class="field">
        <label class="field__label" for="headline"><?= e(t('profile.headline')) ?></label>
        <input class="field__input" id="headline" name="headline" maxlength="160" value="<?= e($p['headline'] ?? '') ?>" aria-describedby="headline-hint">
        <p class="field__hint" id="headline-hint"><?= e(t('profile.headline_hint')) ?></p>
      </div>
      <div class="field">
        <label class="field__label" for="location"><?= e(t('profile.location')) ?></label>
        <input class="field__input" id="location" name="location" maxlength="120" autocomplete="address-level2" value="<?= e($p['location'] ?? '') ?>" aria-describedby="location-hint">
        <p class="field__hint" id="location-hint"><?= e(t('profile.location_hint')) ?></p>
      </div>
    </div>
  </section>

  <section class="panel" aria-labelledby="s-work">
    <h2 class="panel__title" id="s-work"><?= e(t('profile.s_work')) ?></h2>
    <fieldset class="choice">
      <legend class="field__label"><?= e(t('profile.work_modes')) ?></legend>
      <div class="choice__list">
        <?php foreach (Profile::WORK_MODES as $m): ?>
        <label class="choice__item"><input type="checkbox" name="work_modes[]" value="<?= e($m) ?>"<?= $checked(in_array($m, $form['work_modes'], true)) ?>><span><?= e(t('profile.wm_' . $m)) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <fieldset class="choice">
      <legend class="field__label"><?= e(t('profile.employment')) ?></legend>
      <div class="choice__list">
        <?php foreach (Profile::EMPLOYMENT as $m): ?>
        <label class="choice__item"><input type="checkbox" name="employment_types[]" value="<?= e($m) ?>"<?= $checked(in_array($m, $form['employment_types'], true)) ?>><span><?= e(t('profile.em_' . $m)) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <fieldset class="choice">
      <legend class="field__label"><?= e(t('profile.relocate')) ?></legend>
      <div class="choice__list">
        <?php foreach (Profile::COUNTRIES as $c): ?>
        <label class="choice__item"><input type="checkbox" name="relocate[]" value="<?= e($c) ?>"<?= $checked(in_array($c, $form['relocate'], true)) ?>><span><?= e(explode(' / ', $countryNames[$c])[\App\Core\Lang::current() === 'en' ? 1 : 0]) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="form-grid form-grid--salary">
      <div class="field">
        <label class="field__label" for="min_salary"><?= e(t('profile.min_salary')) ?></label>
        <input class="field__input" id="min_salary" name="min_salary" inputmode="numeric" pattern="[0-9 ]*" maxlength="12" value="<?= $p['min_salary'] ?? null ? e(number_format((int) $p['min_salary'], 0, ',', ' ')) : '' ?>">
      </div>
      <div class="field">
        <label class="field__label" for="currency"><?= e(t('profile.currency')) ?></label>
        <select class="field__input" id="currency" name="currency">
          <?php foreach (['CZK', 'EUR', 'GBP', 'CHF'] as $cur): ?><option<?= $selected(($p['currency'] ?? 'CZK') === $cur) ?>><?= $cur ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
  </section>

  <section class="panel" aria-labelledby="s-skills">
    <h2 class="panel__title" id="s-skills"><?= e(t('profile.s_skills')) ?></h2>
    <?= component('row-list', [
        'name' => 'skills', 'rows' => $form['skills'], 'label' => t('profile.s_skills'), 'hint' => t('profile.skills_hint'),
        'add' => t('profile.add_row'), 'remove' => t('profile.remove_row'),
        'fields' => static function (string $n, array $r, string $id) use ($selected): string {
            ob_start(); ?>
      <div class="row-list__fields">
        <div class="field"><label class="field__label" for="<?= e($id) ?>-name"><?= e(t('profile.skill')) ?></label><input class="field__input" id="<?= e($id) ?>-name" name="<?= e($n) ?>[name]" maxlength="80" value="<?= e($r['name'] ?? '') ?>"></div>
        <div class="field"><label class="field__label" for="<?= e($id) ?>-kind"><?= e(t('profile.kind')) ?></label><select class="field__input" id="<?= e($id) ?>-kind" name="<?= e($n) ?>[kind]"><option value="hard"><?= e(t('profile.kind_hard')) ?></option><option value="soft"<?= $selected(($r['kind'] ?? '') === 'soft') ?>><?= e(t('profile.kind_soft')) ?></option></select></div>
        <div class="field"><label class="field__label" for="<?= e($id) ?>-level"><?= e(t('profile.level')) ?></label><select class="field__input" id="<?= e($id) ?>-level" name="<?= e($n) ?>[level]"><?php for ($l = 1; $l <= 5; $l++): ?><option<?= $selected((int) ($r['level'] ?? 3) === $l) ?>><?= $l ?></option><?php endfor; ?></select></div>
        <div class="field"><label class="field__label" for="<?= e($id) ?>-years"><?= e(t('profile.years')) ?></label><input class="field__input" id="<?= e($id) ?>-years" name="<?= e($n) ?>[years]" inputmode="numeric" pattern="[0-9]*" maxlength="2" value="<?= e((string) ($r['years'] ?? '')) ?>"></div>
      </div>
            <?php return (string) ob_get_clean();
        },
    ]) ?>
  </section>

  <section class="panel" aria-labelledby="s-experience">
    <h2 class="panel__title" id="s-experience"><?= e(t('profile.s_experience')) ?></h2>
    <?= component('row-list', [
        'name' => 'experience', 'rows' => $form['experience'], 'label' => t('profile.s_experience'), 'hint' => t('profile.experience_hint'),
        'add' => t('profile.add_row'), 'remove' => t('profile.remove_row'),
        'fields' => static function (string $n, array $r, string $id): string {
            ob_start(); ?>
      <div class="row-list__fields row-list__fields--wide">
        <div class="field"><label class="field__label" for="<?= e($id) ?>-title"><?= e(t('profile.exp_title')) ?></label><input class="field__input" id="<?= e($id) ?>-title" name="<?= e($n) ?>[title]" maxlength="120" value="<?= e($r['title'] ?? '') ?>"></div>
        <div class="field"><label class="field__label" for="<?= e($id) ?>-company"><?= e(t('profile.exp_company')) ?></label><input class="field__input" id="<?= e($id) ?>-company" name="<?= e($n) ?>[company]" maxlength="120" value="<?= e($r['company'] ?? '') ?>"></div>
        <div class="field"><label class="field__label" for="<?= e($id) ?>-period"><?= e(t('profile.period')) ?></label><input class="field__input" id="<?= e($id) ?>-period" name="<?= e($n) ?>[period]" maxlength="40" placeholder="2019–2024" value="<?= e($r['period'] ?? '') ?>"></div>
        <div class="field row-list__full"><label class="field__label" for="<?= e($id) ?>-desc"><?= e(t('profile.exp_desc')) ?></label><textarea class="field__input" id="<?= e($id) ?>-desc" name="<?= e($n) ?>[description]" maxlength="600" rows="2"><?= e($r['description'] ?? '') ?></textarea></div>
      </div>
            <?php return (string) ob_get_clean();
        },
    ]) ?>
  </section>

  <section class="panel" aria-labelledby="s-education">
    <h2 class="panel__title" id="s-education"><?= e(t('profile.s_education')) ?></h2>
    <?= component('row-list', [
        'name' => 'education', 'rows' => $form['education'], 'label' => t('profile.s_education'), 'hint' => '',
        'add' => t('profile.add_row'), 'remove' => t('profile.remove_row'),
        'fields' => static function (string $n, array $r, string $id): string {
            ob_start(); ?>
      <div class="row-list__fields">
        <div class="field"><label class="field__label" for="<?= e($id) ?>-school"><?= e(t('profile.edu_school')) ?></label><input class="field__input" id="<?= e($id) ?>-school" name="<?= e($n) ?>[school]" maxlength="160" value="<?= e($r['school'] ?? '') ?>"></div>
        <div class="field"><label class="field__label" for="<?= e($id) ?>-field"><?= e(t('profile.edu_field')) ?></label><input class="field__input" id="<?= e($id) ?>-field" name="<?= e($n) ?>[field]" maxlength="160" value="<?= e($r['field'] ?? '') ?>"></div>
        <div class="field"><label class="field__label" for="<?= e($id) ?>-period"><?= e(t('profile.period')) ?></label><input class="field__input" id="<?= e($id) ?>-period" name="<?= e($n) ?>[period]" maxlength="40" value="<?= e($r['period'] ?? '') ?>"></div>
      </div>
            <?php return (string) ob_get_clean();
        },
    ]) ?>
  </section>

  <section class="panel" aria-labelledby="s-interests">
    <h2 class="panel__title" id="s-interests"><?= e(t('profile.s_interests')) ?></h2>
    <?= component('row-list', [
        'name' => 'interests', 'rows' => $form['interests'], 'label' => t('profile.s_interests'), 'hint' => t('profile.interests_hint'),
        'add' => t('profile.add_row'), 'remove' => t('profile.remove_row'),
        'fields' => static function (string $n, array $r, string $id) use ($selected): string {
            ob_start(); ?>
      <div class="row-list__fields">
        <div class="field"><label class="field__label" for="<?= e($id) ?>-name"><?= e(t('profile.interest')) ?></label><input class="field__input" id="<?= e($id) ?>-name" name="<?= e($n) ?>[name]" maxlength="80" value="<?= e($r['name'] ?? '') ?>"></div>
        <div class="field"><label class="field__label" for="<?= e($id) ?>-depth"><?= e(t('profile.depth')) ?></label><select class="field__input" id="<?= e($id) ?>-depth" name="<?= e($n) ?>[depth]"><?php foreach (Profile::DEPTHS as $d): ?><option value="<?= $d ?>"<?= $selected(($r['depth'] ?? 'hobby') === $d) ?>><?= e(t('profile.depth_' . $d)) ?></option><?php endforeach; ?></select></div>
      </div>
            <?php return (string) ob_get_clean();
        },
    ]) ?>
  </section>

  <section class="panel" aria-labelledby="s-languages">
    <h2 class="panel__title" id="s-languages"><?= e(t('profile.s_languages')) ?></h2>
    <?= component('row-list', [
        'name' => 'languages', 'rows' => $form['languages'], 'label' => t('profile.s_languages'), 'hint' => t('profile.cefr_hint'),
        'add' => t('profile.add_row'), 'remove' => t('profile.remove_row'),
        'fields' => static function (string $n, array $r, string $id) use ($selected): string {
            ob_start(); ?>
      <div class="row-list__fields">
        <div class="field"><label class="field__label" for="<?= e($id) ?>-lang"><?= e(t('profile.language')) ?></label><input class="field__input" id="<?= e($id) ?>-lang" name="<?= e($n) ?>[lang]" maxlength="40" value="<?= e($r['lang'] ?? '') ?>"></div>
        <div class="field"><label class="field__label" for="<?= e($id) ?>-cefr"><?= e(t('profile.cefr')) ?></label><select class="field__input" id="<?= e($id) ?>-cefr" name="<?= e($n) ?>[cefr]"><?php foreach (Profile::CEFR as $c): ?><option<?= $selected(($r['cefr'] ?? 'B1') === $c) ?>><?= $c ?></option><?php endforeach; ?></select></div>
      </div>
            <?php return (string) ob_get_clean();
        },
    ]) ?>
  </section>

  <section class="panel" aria-labelledby="s-values">
    <h2 class="panel__title" id="s-values"><?= e(t('profile.s_values')) ?></h2>
    <p class="field__hint"><?= e(t('profile.values_hint')) ?></p>
    <div class="scales">
      <?php foreach (Profile::VALUES as $key): $cur = (int) ($v[$key] ?? 3); ?>
      <fieldset class="scale">
        <legend class="scale__label"><?= e(t('profile.v_' . $key)) ?></legend>
        <div class="scale__options">
          <?php for ($l = 1; $l <= 5; $l++): ?>
          <label class="scale__option"><input type="radio" name="values[<?= e($key) ?>]" value="<?= $l ?>"<?= $checked($cur === $l) ?>><span><?= $l ?></span></label>
          <?php endfor; ?>
        </div>
      </fieldset>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="profile-form__bar">
    <button class="btn btn--accent" type="submit"><?= e(t('profile.save')) ?></button>
  </div>
</form>
