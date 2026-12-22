<?php
// Props: items (list of ['id', 'text']), label. Highlights the section in view (toc.js).
$items = $props['items'] ?? [];
if (count($items) < 2) {
    return;
}
?>
<nav class="toc" aria-label="<?= e($props['label']) ?>" data-toc>
  <p class="toc__title"><?= e($props['label']) ?></p>
  <ol class="toc__list"><?php foreach ($items as $h): ?><li class="toc__item"><a class="toc__link" href="#<?= e($h['id']) ?>"><?= e($h['text']) ?></a></li><?php endforeach; ?></ol>
</nav>
