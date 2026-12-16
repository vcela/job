<?php
$isNew = $a === null;
$v = static fn(string $k, string $d = '') => e($a[$k] ?? $d);
$pubLocal = '';
if (!empty($a['published_at'])) {
    $pubLocal = (new DateTimeImmutable($a['published_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Prague'))->format('Y-m-d\TH:i');
}
$status = $a['status'] ?? 'draft';
?>
<header class="admin-head">
  <div><p class="eyebrow"><a href="<?= e(url('/admin/clanky')) ?>">Články</a> / <?= $isNew ? 'NOVÝ' : 'ÚPRAVA' ?></p><h1 class="admin-head__title"><?= $isNew ? 'Nový článek' : e($a['title']) ?></h1></div>
  <?php if (!$isNew && $status !== 'draft'): ?><a class="btn btn--ghost btn--sm" href="<?= e(url('/blog/' . $a['slug'], $a['lang'])) ?>" target="_blank" rel="noopener">Zobrazit na webu ↗</a><?php endif; ?>
</header>
<form method="post" action="<?= e($isNew ? url('/admin/clanky/novy') : url('/admin/clanky/' . $a['id'])) ?>" class="editor">
  <?= csrf_field() ?>
  <div class="editor__main panel">
    <div class="field">
      <label class="field__label" for="title">Titulek</label>
      <input class="field__input field__input--lg" id="title" name="title" required maxlength="200" value="<?= $v('title') ?>">
    </div>
    <div class="field">
      <label class="field__label" for="perex">Perex</label>
      <textarea class="field__input" id="perex" name="perex" rows="3" maxlength="600" aria-describedby="perex-hint"><?= $v('perex') ?></textarea>
      <p class="field__hint" id="perex-hint">Zobrazí se na kartě článku a pod titulkem. Do 600 znaků.</p>
    </div>
    <?= component('block-editor', ['blocks' => $blocks]) ?>
  </div>
  <div class="editor__side">
    <section class="panel">
      <h2 class="panel__title">Zveřejnění</h2>
      <div class="field">
        <label class="field__label" for="status">Stav</label>
        <select class="field__input" id="status" name="status">
          <?php foreach (['draft' => 'Koncept', 'scheduled' => 'Naplánovat', 'published' => 'Zveřejnit'] as $k => $l): ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="published_at">Datum a čas (Praha)</label>
        <input class="field__input" id="published_at" name="published_at" type="datetime-local" value="<?= e($pubLocal) ?>">
      </div>
      <div class="field">
        <label class="field__label" for="lang">Jazyk</label>
        <select class="field__input" id="lang" name="lang">
          <?php foreach (['cs' => 'Čeština', 'en' => 'English'] as $k => $l): ?><option value="<?= $k ?>"<?= ($a['lang'] ?? 'cs') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="translation_of">Překlad článku</label>
        <select class="field__input" id="translation_of" name="translation_of">
          <option value="">Není překlad</option>
          <?php foreach ($translations as $tr): if (!$isNew && (int) $tr['id'] === (int) $a['id']) { continue; } ?>
            <option value="<?= (int) $tr['id'] ?>"<?= (int) ($a['translation_of'] ?? 0) === (int) $tr['id'] ? ' selected' : '' ?>><?= e(strtoupper($tr['lang']) . ' · ' . $tr['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn--accent btn--block" type="submit">Uložit</button>
    </section>
    <section class="panel">
      <h2 class="panel__title">Zařazení</h2>
      <div class="field">
        <label class="field__label" for="category_id">Kategorie</label>
        <select class="field__input" id="category_id" name="category_id">
          <option value="">Bez kategorie</option>
          <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) ($a['category_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name_cs']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label class="field__label" for="tags">Štítky</label>
        <input class="field__input" id="tags" name="tags" value="<?= e($tags) ?>" aria-describedby="tags-hint">
        <p class="field__hint" id="tags-hint">Oddělené čárkou.</p>
      </div>
    </section>
    <section class="panel" data-cover data-upload-url="<?= e(url('/admin/obrazek')) ?>">
      <h2 class="panel__title">Úvodní obrázek</h2>
      <img class="editor__cover" src="<?= $v('cover_path') ?>" alt=""<?= empty($a['cover_path']) ? ' hidden' : '' ?>>
      <input type="hidden" name="cover_path" value="<?= $v('cover_path') ?>">
      <div class="field">
        <label class="field__label" for="cover-file">Nahrát (JPG, PNG, WebP)</label>
        <input id="cover-file" type="file" accept="image/jpeg,image/png,image/webp">
        <p class="field__hint" role="status"></p>
      </div>
      <div class="field">
        <label class="field__label" for="cover_alt">Popis obrázku (alt)</label>
        <input class="field__input" id="cover_alt" name="cover_alt" value="<?= $v('cover_alt') ?>">
      </div>
    </section>
    <section class="panel">
      <h2 class="panel__title">SEO</h2>
      <div class="field">
        <label class="field__label" for="slug">URL adresa</label>
        <input class="field__input" id="slug" name="slug" value="<?= $v('slug') ?>" aria-describedby="slug-hint">
        <p class="field__hint" id="slug-hint">Prázdné = vytvoří se z titulku.</p>
      </div>
      <div class="field">
        <label class="field__label" for="seo_title">SEO titulek</label>
        <input class="field__input" id="seo_title" name="seo_title" maxlength="200" value="<?= $v('seo_title') ?>">
      </div>
      <div class="field">
        <label class="field__label" for="seo_description">Meta popis</label>
        <textarea class="field__input" id="seo_description" name="seo_description" rows="3" maxlength="300"><?= $v('seo_description') ?></textarea>
      </div>
    </section>
  </div>
</form>
<?php if (!$isNew): ?>
<form method="post" action="<?= e(url('/admin/clanky/' . $a['id'] . '/smazat')) ?>" class="editor__danger" data-confirm="Opravdu smazat článek? Tohle nejde vrátit.">
  <?= csrf_field() ?>
  <button class="btn btn--danger btn--sm" type="submit">Smazat článek</button>
</form>
<?php endif; ?>
