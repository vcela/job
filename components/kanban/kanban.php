<?php
use App\Repos\Tracker;

// Props: board [status => items[]].
$today = (new DateTimeImmutable('today', new DateTimeZone('Europe/Prague')))->format('Y-m-d');
$statusOptions = [];
foreach (Tracker::STATUSES as $s) {
    $statusOptions[$s] = t('tracker.s_' . $s);
}
?>
<div class="kanban" data-kanban>
  <?php foreach ($props['board'] as $status => $items): ?>
  <section class="kanban__col kanban__col--<?= e($status) ?>" aria-labelledby="col-<?= e($status) ?>">
    <h2 class="kanban__head" id="col-<?= e($status) ?>"><?= e(t('tracker.s_' . $status)) ?> <span class="kanban__count"><?= count($items) ?></span></h2>
    <?php if (!$items): ?>
      <p class="kanban__empty"><?= e(t('tracker.empty_col')) ?></p>
    <?php else: ?>
    <ul class="kanban__list">
      <?php foreach ($items as $it): ?>
      <?php $overdue = $it['next_action_at'] && $it['next_action_at'] < $today && $status !== 'closed'; ?>
      <li class="kanban__card" id="item-<?= (int) $it['id'] ?>">
        <h3 class="kanban__title"><a href="<?= e(url('/app/tracker/' . $it['id'])) ?>"><?= e($it['title']) ?></a></h3>
        <?php if ($it['company']): ?><p class="kanban__company"><?= e($it['company']) ?></p><?php endif; ?>
        <?php if ($status === 'closed' && $it['outcome']): ?><p class="kanban__outcome"><?= e(t('tracker.o_' . $it['outcome'])) ?></p><?php endif; ?>
        <?php if ($it['next_action'] || $it['next_action_at']): ?>
        <p class="kanban__next<?= $overdue ? ' kanban__next--overdue' : '' ?>">
          <?= e((string) $it['next_action']) ?>
          <?php if ($it['next_action_at']): ?><time datetime="<?= e($it['next_action_at']) ?>"><?= e(format_date($it['next_action_at'])) ?></time><?php endif; ?>
          <?php if ($overdue): ?><span class="kanban__flag"><?= e(t('tracker.overdue')) ?></span><?php endif; ?>
        </p>
        <?php endif; ?>
        <form class="kanban__move" method="post" action="<?= e(url('/app/tracker/' . $it['id'] . '/presun')) ?>">
          <?= csrf_field() ?>
          <label class="visually-hidden" for="mv-<?= (int) $it['id'] ?>"><?= e(t('tracker.move_to')) ?></label>
          <select class="kanban__select" id="mv-<?= (int) $it['id'] ?>" name="status">
            <?php foreach ($statusOptions as $val => $label): ?>
            <option value="<?= e($val) ?>"<?= $val === $status ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn--ghost btn--sm kanban__go" type="submit"><?= e(t('tracker.move')) ?></button>
        </form>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>
</div>
