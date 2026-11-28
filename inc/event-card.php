<?php
/** @var array $ev  (row from upcoming_events) */
$left = seats_left($ev);
$cat = in_array($ev['category'], EVENT_CATEGORIES, true) ? $ev['category'] : 'other';
?>
<article class="event-card cat-<?= e($cat) ?>">
  <a class="event-link" href="event?id=<?= (int) $ev['id'] ?>">
    <div class="date-badge" aria-hidden="true">
      <span class="d"><?= date('j', strtotime($ev['date'])) ?></span>
      <span class="m"><?= e(fmt_month_short($ev['date'])) ?></span>
    </div>
    <div class="event-body">
      <span class="tag"><?= e(t('cat.' . $cat)) ?></span>
      <h3 class="event-title"><?= e(loc($ev, 'title')) ?></h3>
      <p class="event-meta"><?= e(fmt_date($ev['date'])) ?><?= fmt_time_range($ev) ? ' · ' . e(fmt_time_range($ev)) : '' ?></p>
      <p class="event-foot">
        <?php if ($left > 0): ?>
          <span class="seats"><?= e(t('events.seats_left', ['n' => $left])) ?></span>
        <?php else: ?>
          <span class="seats full"><?= e(t('events.sold_out')) ?></span>
        <?php endif; ?>
        <?php if ($ev['price'] !== ''): ?><span class="price"><?= e($ev['price']) ?></span><?php endif; ?>
      </p>
    </div>
  </a>
</article>
