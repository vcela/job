<?php
use App\Repos\PublicProfile as Repo;

$on = (bool) ($pp['enabled'] ?? false);
$hidden = (bool) ($pp['hidden_by_admin'] ?? false);
$val = static fn(string $k, mixed $fallback = ''): string => (string) (array_key_exists($k, $old) ? $old[$k] : $fallback);
$posted = array_key_exists('nick', $old);
$list = static fn(string $k, array $fallback): array => $posted ? (array) ($old[$k] ?? []) : $fallback;
$flag = static fn(string $k, bool $fallback): bool => $posted ? ($old[$k] ?? '') === '1' : $fallback;
$openTo = $list('open_to', $pp['open_to'] ?? []);
$sections = $list('sections', $pp['sections'] ?? Repo::SECTIONS);
$checked = static fn(bool $c): string => $c ? ' checked' : '';
$err = static fn(string $f): string => isset($errors[$f]) ? ' aria-invalid="true" aria-describedby="' . $f . '-err"' : '';
?>
<header class="page-intro">
  <p class="eyebrow"><?= icon('profil-verejny', 'eyebrow__icon') ?>[ <?= e(mb_strtoupper(t('pub.eyebrow'))) ?> ]</p>
  <h1 class="page-intro__title"><?= e(t('pub.title')) ?></h1>
  <p class="page-intro__lede"><?= e(t('pub.lede')) ?></p>
  <p class="pub-status">
    <span class="badge <?= $on && !$hidden ? 'badge--published' : 'badge--draft' ?>"><?= e($hidden ? t('pub.status_hidden') : ($on ? t('pub.status_on') : t('pub.status_off'))) ?></span>
    <?php if ($pp): ?><a href="<?= e(url('/u/' . $pp['nick'])) ?>"><?= e($on ? t('pub.open') : t('pub.preview')) ?></a><?php endif; ?>
  </p>
  <?php if ($hidden): ?><p class="notice notice--error"><?= e(t('pub.hidden_note')) ?></p><?php endif; ?>
</header>

<?php if ($pp): ?>
<section class="panel" aria-labelledby="s-share">
  <h2 class="panel__title" id="s-share"><?= e(t('pub.share_title')) ?></h2>
  <?= component('qr-share', ['url' => $link, 'qr' => $qr, 'on' => $on && !$hidden]) ?>
</section>
<?php endif; ?>

<form class="pub-form" method="post" action="<?= e(url('/app/verejny-profil')) ?>" id="nastaveni">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <section class="panel" aria-labelledby="s-basic">
    <h2 class="panel__title" id="s-basic"><?= e(t('pub.s_basic')) ?></h2>
    <div class="field field--check pub-form__toggle">
      <input type="checkbox" id="enabled" name="enabled" value="1"<?= $checked($flag('enabled', $on)) ?> aria-describedby="enabled-hint">
      <label for="enabled"><strong><?= e(t('pub.enabled')) ?></strong><br><span id="enabled-hint"><?= e(t('pub.enabled_hint')) ?></span></label>
    </div>
    <div class="form-grid">
      <div class="field">
        <label class="field__label" for="nick"><?= e(t('pub.nick')) ?></label>
        <input class="field__input" id="nick" name="nick" required minlength="3" maxlength="30" pattern="[a-z0-9][a-z0-9\-]{1,28}[a-z0-9]" autocapitalize="none" spellcheck="false" value="<?= e($val('nick', $nick)) ?>"<?= $err('nick') ?: ' aria-describedby="nick-hint"' ?>>
        <p class="field__hint" id="nick-hint"><?= e(t('pub.nick_hint', ['url' => abs_url('/u/')])) ?></p>
        <?php if (isset($errors['nick'])): ?><p class="field__error" id="nick-err"><?= e(t($errors['nick'])) ?></p><?php endif; ?>
      </div>
      <div class="field">
        <label class="field__label" for="display_name"><?= e(t('pub.display_name')) ?></label>
        <input class="field__input" id="display_name" name="display_name" maxlength="80" autocomplete="name" value="<?= e($val('display_name', $pp['display_name'] ?? $name)) ?>"<?= $err('display_name') ?>>
        <?php if (isset($errors['display_name'])): ?><p class="field__error" id="display_name-err"><?= e(t($errors['display_name'])) ?></p><?php endif; ?>
      </div>
    </div>
    <?= component('field', ['name' => 'intro', 'label' => t('pub.intro'), 'type' => 'textarea', 'rows' => 3, 'value' => $val('intro', $pp['intro'] ?? ''), 'hint' => t('pub.intro_hint'), 'attrs' => ['maxlength' => 600]]) ?>
  </section>

  <section class="panel" aria-labelledby="s-dream">
    <h2 class="panel__title" id="s-dream"><?= e(t('pub.s_dream')) ?></h2>
    <?= component('field', ['name' => 'dream', 'label' => t('pub.dream'), 'type' => 'textarea', 'rows' => 4, 'value' => $val('dream', $pp['dream'] ?? ''), 'hint' => t('pub.dream_hint'), 'attrs' => ['maxlength' => 1000]]) ?>
    <?= component('field', ['name' => 'help_with', 'label' => t('pub.help_with'), 'type' => 'textarea', 'rows' => 3, 'value' => $val('help_with', $pp['help_with'] ?? ''), 'hint' => t('pub.help_with_hint'), 'attrs' => ['maxlength' => 600]]) ?>
    <fieldset class="choice">
      <legend class="field__label"><?= e(t('pub.open_to')) ?></legend>
      <div class="choice__list">
        <?php foreach (Repo::OPEN_TO as $o): ?>
        <label class="choice__item"><input type="checkbox" name="open_to[]" value="<?= e($o) ?>"<?= $checked(in_array($o, $openTo, true)) ?>><span><?= e(t('pub.ot_' . $o)) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
  </section>

  <section class="panel" aria-labelledby="s-show">
    <h2 class="panel__title" id="s-show"><?= e(t('pub.s_show')) ?></h2>
    <fieldset class="choice">
      <legend class="field__label"><?= e(t('pub.sections')) ?></legend>
      <div class="choice__list">
        <?php foreach (Repo::SECTIONS as $s): ?>
        <label class="choice__item"><input type="checkbox" name="sections[]" value="<?= e($s) ?>"<?= $checked(in_array($s, $sections, true)) ?>><span><?= e(t('pub.sec_' . $s)) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <?php if (!$ikigaiDone): ?><p class="field__hint"><?= e(t('pub.ikigai_hint')) ?> <a href="<?= e(url('/app/ikigai')) ?>"><?= e(t('pub.ikigai_link')) ?></a></p><?php endif; ?>
    <p class="field__hint"><?= e(t('pub.from_profile')) ?> <a href="<?= e(url('/app/profil')) ?>"><?= e(t('pub.profile_link')) ?></a></p>
    <div class="field field--check">
      <input type="checkbox" id="indexable" name="indexable" value="1"<?= $checked($flag('indexable', !empty($pp['indexable']))) ?>>
      <label for="indexable"><?= e(t('pub.indexable')) ?></label>
    </div>
  </section>

  <div class="profile-form__bar">
    <button class="btn btn--accent" type="submit"><?= e(t('pub.save')) ?></button>
  </div>
</form>

<section class="panel" aria-labelledby="s-photo" id="foto">
  <h2 class="panel__title" id="s-photo"><?= e(t('pub.s_photo')) ?></h2>
  <div class="pub-avatar-edit">
    <?php if ($avatar): ?>
    <img class="pub-avatar pub-avatar--md" src="<?= e($avatar) ?>" width="120" height="120" alt="<?= e(t('pub.avatar_alt')) ?>">
    <?php else: ?>
    <span class="pub-avatar pub-avatar--md pub-avatar--empty" aria-hidden="true"><?= icon('profil-verejny', 'pub-avatar__icon') ?></span>
    <?php endif; ?>
    <div class="pub-avatar-edit__forms">
      <form method="post" action="<?= e(url('/app/verejny-profil')) ?>" enctype="multipart/form-data" class="pub-inline">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="avatar">
        <div class="field">
          <label class="field__label" for="avatar"><?= e(t('pub.avatar')) ?></label>
          <input class="field__input" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" required aria-describedby="avatar-hint">
          <p class="field__hint" id="avatar-hint"><?= e(t('pub.avatar_hint')) ?></p>
        </div>
        <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('pub.avatar_upload')) ?></button>
      </form>
      <?php if ($avatar): ?>
      <form method="post" action="<?= e(url('/app/verejny-profil')) ?>" data-confirm="<?= e(t('pub.avatar_remove_confirm')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="remove_avatar">
        <button class="btn btn--danger btn--sm" type="submit"><?= e(t('pub.avatar_remove')) ?></button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="panel" aria-labelledby="s-portfolio" id="portfolio">
  <h2 class="panel__title" id="s-portfolio"><?= e(t('pub.s_portfolio')) ?> <span class="pub-count"><?= count($items) ?>/<?= Repo::MAX_ITEMS ?></span></h2>
  <p class="panel__text"><?= e(t('pub.portfolio_lede')) ?></p>
  <?php if ($items): ?>
  <ol class="pub-items">
    <?php foreach ($items as $i => $it): ?>
    <li class="pub-items__row">
      <?php if ($it['image_url']): ?>
      <img class="pub-items__thumb" src="<?= e($it['image_url']) ?>" width="72" height="54" alt="" loading="lazy">
      <?php else: ?>
      <span class="pub-items__thumb pub-items__thumb--<?= e($it['kind']) ?>" aria-hidden="true"><?= e(t('pub.kind_' . $it['kind'])) ?></span>
      <?php endif; ?>
      <div class="pub-items__body">
        <p class="pub-items__title"><?= e($it['title']) ?></p>
        <p class="pub-items__meta"><span><?= e(t('pub.kind_' . $it['kind'])) ?></span><span><?= e(t('pub.level_' . $it['level'])) ?></span><?php if ($it['url']): ?><span class="pub-items__url"><?= e($it['url']) ?></span><?php endif; ?></p>
      </div>
      <div class="pub-items__actions">
        <form method="post" action="<?= e(url('/app/verejny-profil/portfolio/' . $it['id'] . '/posun')) ?>">
          <?= csrf_field() ?><input type="hidden" name="dir" value="up">
          <button class="btn btn--ghost btn--sm pub-items__move" type="submit"<?= $i === 0 ? ' disabled' : '' ?>><span aria-hidden="true">↑</span><span class="visually-hidden"><?= e(t('pub.move_up', ['title' => $it['title']])) ?></span></button>
        </form>
        <form method="post" action="<?= e(url('/app/verejny-profil/portfolio/' . $it['id'] . '/posun')) ?>">
          <?= csrf_field() ?><input type="hidden" name="dir" value="down">
          <button class="btn btn--ghost btn--sm pub-items__move" type="submit"<?= $i === count($items) - 1 ? ' disabled' : '' ?>><span aria-hidden="true">↓</span><span class="visually-hidden"><?= e(t('pub.move_down', ['title' => $it['title']])) ?></span></button>
        </form>
        <form method="post" action="<?= e(url('/app/verejny-profil/portfolio/' . $it['id'] . '/smazat')) ?>" data-confirm="<?= e(t('pub.item_delete_confirm')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn--danger btn--sm" type="submit"><?= e(t('pub.delete')) ?><span class="visually-hidden">: <?= e($it['title']) ?></span></button>
        </form>
      </div>
    </li>
    <?php endforeach; ?>
  </ol>
  <?php else: ?>
  <p class="empty"><?= e(t('pub.portfolio_empty')) ?></p>
  <?php endif; ?>

  <?php if (count($items) < Repo::MAX_ITEMS): ?>
  <details class="add-box"<?= $items ? '' : ' open' ?>>
    <summary class="add-box__summary"><?= e(t('pub.item_add')) ?></summary>
    <form class="entity-form" method="post" action="<?= e(url('/app/verejny-profil/portfolio')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <fieldset class="choice">
        <legend class="field__label"><?= e(t('pub.kind')) ?></legend>
        <div class="choice__list">
          <?php foreach (Repo::KINDS as $k): ?>
          <label class="choice__item"><input type="radio" name="kind" value="<?= e($k) ?>"<?= $checked($k === 'photo') ?>><span><?= e(t('pub.kind_' . $k)) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <div class="form-grid">
        <?= component('field', ['name' => 'title', 'id' => 'it-title', 'label' => t('pub.item_title'), 'required' => true, 'attrs' => ['maxlength' => 120]]) ?>
        <?= component('field', ['name' => 'url', 'id' => 'it-url', 'label' => t('pub.item_url'), 'type' => 'url', 'hint' => t('pub.item_url_hint'), 'attrs' => ['maxlength' => 500, 'inputmode' => 'url']]) ?>
      </div>
      <?= component('field', ['name' => 'note', 'id' => 'it-note', 'label' => t('pub.item_note'), 'type' => 'textarea', 'rows' => 2, 'optional' => true, 'attrs' => ['maxlength' => 500]]) ?>
      <div class="field">
        <label class="field__label" for="it-image"><?= e(t('pub.item_image')) ?></label>
        <input class="field__input" id="it-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="it-image-hint">
        <p class="field__hint" id="it-image-hint"><?= e(t('pub.item_image_hint')) ?></p>
      </div>
      <fieldset class="choice">
        <legend class="field__label"><?= e(t('pub.level')) ?></legend>
        <div class="choice__list">
          <?php foreach (Repo::LEVELS as $l): ?>
          <label class="choice__item"><input type="radio" name="level" value="<?= e($l) ?>"<?= $checked($l === 'pro') ?>><span><?= e(t('pub.level_' . $l)) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <div class="entity-form__bar"><button class="btn btn--accent" type="submit"><?= e(t('pub.item_save')) ?></button></div>
    </form>
  </details>
  <?php endif; ?>
</section>

<section class="panel" aria-labelledby="s-inbox" id="zpravy">
  <h2 class="panel__title" id="s-inbox"><?= e(t('pub.s_inbox')) ?> <span class="pub-count"><?= count($messages) ?></span></h2>
  <?php if ($messages): ?>
  <ul class="pub-inbox">
    <?php foreach ($messages as $m): ?>
    <li class="pub-inbox__item">
      <p class="pub-inbox__head"><strong><?= e($m['from_name']) ?></strong> · <a href="mailto:<?= e($m['from_email']) ?>"><?= e($m['from_email']) ?></a> · <time datetime="<?= e($m['created_at']) ?>"><?= e(format_date($m['created_at'])) ?></time></p>
      <p class="pub-inbox__body"><?= nl2br(e($m['body'])) ?></p>
      <form method="post" action="<?= e(url('/app/verejny-profil/zpravy/' . $m['id'] . '/smazat')) ?>" data-confirm="<?= e(t('pub.msg_delete_confirm')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('pub.delete')) ?><span class="visually-hidden">: <?= e($m['from_name']) ?></span></button>
      </form>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?>
  <p class="empty"><?= e(t('pub.inbox_empty')) ?></p>
  <?php endif; ?>
</section>
