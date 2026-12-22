<?php
// Props: doc (ai_documents row with decoded output), sender (the signed-in user).
use App\Core\Session;

$doc = $props['doc'];
$o = $doc['output'];
$name = (string) ($props['sender']['name'] ?? '');
$email = (string) ($props['sender']['email'] ?? '');
$date = (new DateTimeImmutable($doc['created_at'], new DateTimeZone('UTC')))
    ->setTimezone(new DateTimeZone('Europe/Prague'))
    ->format($o['lang'] === 'en' ? 'j F Y' : 'j. n. Y');
?>
<div class="cvdoc-toolbar">
  <a class="btn btn--ghost btn--sm" href="<?= e(url('/app/prizpusobit')) ?>">← <?= e(t('aidocs.back')) ?></a>
  <p class="cvdoc-toolbar__hint" id="ai-letter-hint"><?= e(t('cvdoc.print_hint')) ?></p>
  <button class="btn btn--ghost btn--sm" type="button" data-ai-copy="ai-letter-text" data-ai-copied="<?= e(t('aidocs.copied')) ?>" hidden><?= e(t('aidocs.copy_letter')) ?></button>
  <button class="btn btn--accent" type="button" data-cvdoc-print aria-describedby="ai-letter-hint"><?= e(t('aidocs.print')) ?></button>
</div>
<main id="main" class="ai-letter" tabindex="-1">
  <div class="ai-letter__notes">
    <?= component('flash', ['items' => Session::takeFlash()]) ?>
    <p class="notice"><?= e(t('aidocs.check')) ?></p>
  </div>
  <h1 class="visually-hidden"><?= e(t('aidocs.kind_cover_letter') . ': ' . $doc['title']) ?></h1>
  <article class="ai-letter__sheet" lang="<?= e($o['lang']) ?>" data-cvdoc-filename="<?= e(trim($name . ' – ' . $o['subject'], ' –')) ?>">
    <header class="ai-letter__head">
      <p class="ai-letter__name"><?= e($name) ?></p>
      <p><?= e($email) ?></p>
    </header>
    <div class="ai-letter__meta">
      <?php if (!empty($o['company'])): ?><p><?= e($o['company']) ?></p><?php endif; ?>
      <p><?= e($date) ?></p>
    </div>
    <div class="ai-letter__text" id="ai-letter-text">
      <h2 class="ai-letter__subject"><?= e($o['subject']) ?></h2>
      <p><?= e($o['greeting']) ?></p>
      <?php foreach ($o['paragraphs'] as $p): ?><p><?= nl2br(e($p), false) ?></p><?php endforeach; ?>
      <p class="ai-letter__closing"><?= e($o['closing']) ?><br><?= e($name) ?></p>
    </div>
  </article>
  <div class="ai-letter__notes">
    <details class="panel add-box">
      <summary class="add-box__summary"><?= e(t('aidocs.edit')) ?></summary>
      <form class="entity-form" method="post" action="<?= e(url('/app/prizpusobit/' . $doc['id'])) ?>">
        <?= csrf_field() ?>
        <?= component('field', ['name' => 'subject', 'label' => t('aidocs.f_subject'), 'value' => $o['subject'], 'attrs' => ['maxlength' => 160]]) ?>
        <?= component('field', ['name' => 'greeting', 'label' => t('aidocs.f_greeting'), 'value' => $o['greeting'], 'attrs' => ['maxlength' => 120]]) ?>
        <?= component('field', ['name' => 'body', 'label' => t('aidocs.f_body'), 'type' => 'textarea', 'rows' => 14, 'value' => implode("\n\n", $o['paragraphs']), 'required' => true, 'attrs' => ['maxlength' => 6000]]) ?>
        <?= component('field', ['name' => 'closing', 'label' => t('aidocs.f_closing'), 'value' => $o['closing'], 'attrs' => ['maxlength' => 80]]) ?>
        <div class="entity-form__bar"><button class="btn btn--primary" type="submit"><?= e(t('form.save')) ?></button></div>
      </form>
    </details>
    <form method="post" action="<?= e(url('/app/prizpusobit/' . $doc['id'] . '/smazat')) ?>" data-confirm="<?= e(t('form.delete_confirm')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn--danger btn--sm" type="submit"><?= e(t('form.delete')) ?></button>
    </form>
  </div>
</main>
