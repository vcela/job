<?php
// Props: job (deduplicated feed_jobs row with score, reasons, also), labels [source => label], showScore.
$j = $props['job'];
$labels = $props['labels'] ?? [];
$salary = money_range($j['salary_min'] !== null ? (int) $j['salary_min'] : null, $j['salary_max'] !== null ? (int) $j['salary_max'] : null, (string) ($j['currency'] ?? ''));
$posted = $j['posted_at'] ?: $j['first_seen'];
$score = (int) ($j['score'] ?? 0);
$level = $score >= 70 ? 'high' : ($score >= 40 ? 'mid' : 'low');
?>
<li class="offer-card">
  <div class="offer-card__head">
    <h3 class="offer-card__title"><a href="<?= e($j['url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e($j['title']) ?><span class="visually-hidden"> (<?= e(t('search.opens_new')) ?>)</span></a></h3>
    <?php if (!empty($props['showScore'])): ?>
      <span class="offer-card__score offer-card__score--<?= e($level) ?>" title="<?= e(t('search.score_hint')) ?>"><?= $score ?> %<span class="visually-hidden"> <?= e(t('search.score_label')) ?></span></span>
    <?php endif; ?>
  </div>
  <p class="offer-card__meta">
    <?php foreach (array_filter([
        $j['company'],
        $j['location'],
        $j['remote'] ? t('profile.wm_remote') : null,
        $salary ?: null,
    ]) as $m): ?><span><?= e($m) ?></span><?php endforeach; ?>
  </p>
  <?php if (!empty($j['reasons'])): ?>
    <ul class="offer-card__reasons"><?php foreach ($j['reasons'] as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <?php if ($j['snippet']): ?><p class="offer-card__text"><?= e($j['snippet']) ?></p><?php endif; ?>
  <div class="offer-card__foot">
    <p class="offer-card__source">
      <?= e($labels[$j['source']] ?? $j['source']) ?>
      <?php foreach ($j['also'] ?? [] as $a): ?> · <a href="<?= e($a['url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= e($labels[$a['source']] ?? $a['source']) ?></a><?php endforeach; ?>
      · <time datetime="<?= e(substr((string) $posted, 0, 10)) ?>"><?= e(format_date($posted)) ?></time>
    </p>
    <form method="post" action="<?= e(url('/app/hledani/ulozit')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $j['id'] ?>">
      <button class="btn btn--primary btn--sm" type="submit"><?= e(t('search.save_job')) ?><span class="visually-hidden">: <?= e($j['title']) ?></span></button>
    </form>
  </div>
</li>
