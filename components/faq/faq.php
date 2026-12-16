<div class="faq">
  <?php foreach ($props['items'] as $i => $item): ?>
    <details class="faq__item"<?= $i === 0 ? ' open' : '' ?>>
      <summary class="faq__q"><?= e($item['q']) ?><span class="faq__chev" aria-hidden="true"></span></summary>
      <div class="faq__a"><p><?= e($item['a']) ?></p></div>
    </details>
  <?php endforeach; ?>
</div>
