<?php
use App\Docs\CvDocument;

$d = $props['doc'];
$l = static fn(string $key): string => e(CvDocument::label($d['lang'], $key));
$de = $d['variant'] === 'de';
?>
<article class="cv-doc cv-doc--<?= e($d['variant']) ?> cv-doc--<?= e($d['look']) ?>" lang="<?= e($d['lang']) ?>" data-cvdoc-filename="<?= e(trim('CV ' . $d['name'])) ?>">
  <header class="cv-doc__head">
    <div class="cv-doc__ident">
      <?php if ($de): ?><p class="cv-doc__kind"><?= $l('title_de') ?></p><?php endif; ?>
      <h2 class="cv-doc__name"><?= e($d['name'] !== '' ? $d['name'] : CvDocument::label($d['lang'], 'title_' . $d['variant'])) ?></h2>
      <?php if ($d['headline'] !== ''): ?><p class="cv-doc__headline"><?= e($d['headline']) ?></p><?php endif; ?>
      <?php if (!$de && $d['contact']): ?>
        <ul class="cv-doc__contact">
          <?php foreach ($d['contact'] as $value): ?><li><?= e($value) ?></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <?php if ($d['photo']): ?><img class="cv-doc__photo" src="<?= e($d['photo']) ?>" alt="<?= $l('photo') ?>" width="132" height="170"><?php endif; ?>
  </header>

  <?php if ($de && ($d['name'] !== '' || $d['contact'])): ?>
    <section class="cv-doc__section">
      <h3 class="cv-doc__title"><?= $l('personal') ?></h3>
      <dl class="cv-doc__rows">
        <?php foreach (array_filter(['name' => $d['name']]) + $d['contact'] as $key => $value): ?>
          <div class="cv-doc__row"><dt class="cv-doc__term"><?= $l($key) ?></dt><dd class="cv-doc__value"><?= e($value) ?></dd></div>
        <?php endforeach; ?>
      </dl>
    </section>
  <?php endif; ?>

  <?php foreach ($d['sections'] as $key => $content): ?>
    <section class="cv-doc__section cv-doc__section--<?= e($key) ?>">
      <h3 class="cv-doc__title"><?= $l($key) ?></h3>
      <div class="cv-doc__body">
        <?php if ($key === 'summary'): ?>
          <p class="cv-doc__text"><?= nl2br(e($content), false) ?></p>

        <?php elseif ($key === 'experience' || $key === 'education'): ?>
          <?php foreach ($content as $entry): ?>
            <div class="cv-doc__entry">
              <p class="cv-doc__period"><?= e($entry['period']) ?></p>
              <div class="cv-doc__detail">
                <h4 class="cv-doc__job"><?php if (!empty($entry['hit'])): ?><mark class="cv-doc__hit"><?= e($entry['title']) ?></mark><?php else: ?><?= e($entry['title']) ?><?php endif; ?></h4>
                <?php if ($entry['place'] !== ''): ?><p class="cv-doc__place"><?= e($entry['place']) ?></p><?php endif; ?>
                <?php if (!empty($entry['bullets'])): ?>
                  <ul class="cv-doc__bullets">
                    <?php foreach ($entry['bullets'] as $bullet): ?><li><?= e($bullet) ?></li><?php endforeach; ?>
                  </ul>
                <?php elseif ($entry['note'] !== ''): ?><p class="cv-doc__text"><?= e($entry['note']) ?></p><?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>

        <?php elseif ($key === 'skills'): ?>
          <?php foreach (['hard', 'soft'] as $kind): $group = array_filter($content, static fn($s) => $s['kind'] === $kind); ?>
            <?php if ($group): ?>
              <div class="cv-doc__entry">
                <h4 class="cv-doc__period"><?= $l($kind) ?></h4>
                <ul class="cv-doc__tags">
                  <?php foreach ($group as $s): ?>
                    <li class="cv-doc__tag"><?php if ($s['hit']): ?><mark class="cv-doc__hit"><?= e($s['name']) ?></mark><?php else: ?><?= e($s['name']) ?><?php endif; ?><?php if ($s['years'] !== ''): ?> <span class="cv-doc__years">(<?= e($s['years']) ?>)</span><?php endif; ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>

        <?php elseif ($key === 'languages'): ?>
          <ul class="cv-doc__tags">
            <?php foreach ($content as $row): ?><li class="cv-doc__tag"><strong><?= e($row['name']) ?></strong> – <?= e($row['level']) ?></li><?php endforeach; ?>
          </ul>

        <?php else: ?>
          <ul class="cv-doc__tags">
            <?php foreach ($content as $name): ?><li class="cv-doc__tag"><?= e($name) ?></li><?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </section>
  <?php endforeach; ?>

  <?php if ($de): ?>
    <footer class="cv-doc__sign">
      <p><?= e(($d['city'] !== '' ? $d['city'] . ', ' : '') . $d['date']) ?></p>
      <p class="cv-doc__signline"><?= $l('signature') ?></p>
    </footer>
  <?php endif; ?>
</article>
