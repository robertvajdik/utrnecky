<?php
require __DIR__ . '/_init.php';
require_admin();

$show = ($_GET['show'] ?? '') === 'past' ? 'past' : 'upcoming';
$sql = "SELECT e.*,
          COALESCE((SELECT SUM(guests) FROM reservations r WHERE r.event_id = e.id AND r.status <> 'cancelled'), 0) AS booked,
          (SELECT COUNT(*) FROM reservations r WHERE r.event_id = e.id AND r.status = 'new') AS new_count
        FROM events e WHERE " . ($show === 'past' ? 'e.date < ? ORDER BY e.date DESC' : 'e.date >= ? ORDER BY e.date, e.time_from');
$events = q_all($sql, [today()]);
$cats = ['christmas' => 'Vánoční večírek', 'tasting' => 'Degustace', 'party' => 'Večírek', 'other' => 'Akce'];

admin_header('Akce a rezervace', 'events');
?>
<div class="adm-head">
  <h1 class="adm-h1">Akce a rezervace</h1>
  <a class="btn" href="event-edit.php">+ Nová akce</a>
</div>
<nav class="seg">
  <a href="events.php"<?= $show === 'upcoming' ? ' aria-current="page"' : '' ?>>Nadcházející</a>
  <a href="events.php?show=past"<?= $show === 'past' ? ' aria-current="page"' : '' ?>>Proběhlé</a>
</nav>
<div class="card">
<?php if (!$events): ?>
  <p class="muted">Žádné akce.</p>
<?php else: ?>
  <table class="tbl">
    <thead><tr><th>Datum</th><th>Akce</th><th>Obsazenost</th><th>Stav</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($events as $ev): $pct = $ev['capacity'] ? min(100, round($ev['booked'] / $ev['capacity'] * 100)) : 0; ?>
      <tr>
        <td class="nowrap"><?= cz_date($ev['date']) ?><br><small class="muted"><?= e(fmt_time_range($ev)) ?></small></td>
        <td><strong><?= e($ev['title_cs']) ?></strong><br><small class="muted"><?= e($cats[$ev['category']] ?? '') ?><?= $ev['price'] !== '' ? ' · ' . e($ev['price']) : '' ?></small></td>
        <td style="min-width:150px">
          <div class="bar"><span style="width:<?= $pct ?>%"></span></div>
          <small><?= (int) $ev['booked'] ?> / <?= (int) $ev['capacity'] ?> míst</small>
        </td>
        <td><?= $ev['published'] ? '<span class="pill ok">Zveřejněno</span>' : '<span class="pill">Skryto</span>' ?></td>
        <td class="actions">
          <a class="btn btn-sm" href="reservations.php?event=<?= (int) $ev['id'] ?>">Rezervace<?php if ($ev['new_count']): ?> <span class="badge"><?= (int) $ev['new_count'] ?></span><?php endif; ?></a>
          <a class="btn btn-sm btn-outline" href="event-edit.php?id=<?= (int) $ev['id'] ?>">Upravit</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</div>
<?php admin_footer();
