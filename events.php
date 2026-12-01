<?php
require __DIR__ . '/inc/bootstrap.php';

$active = 'events';
$title = t('nav.events');
$events = upcoming_events();
$jsonld = array_map('ld_event', $events);

require ROOT . '/inc/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <h1 class="h1"><?= e(t('events.title')) ?></h1>
    <p class="lead"><?= e(t('events.lead')) ?></p>
  </div>
</section>
<section class="section">
  <div class="wrap">
    <?php if (!$events): ?>
      <p class="empty"><?= e(t('events.none')) ?><?php if (private_enabled()): ?> <a href="private"><?= e(t('nav.private')) ?> →</a><?php endif; ?></p>
    <?php else: ?>
      <div class="event-grid">
        <?php foreach ($events as $ev) { require ROOT . '/inc/event-card.php'; } ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require ROOT . '/inc/footer.php';
