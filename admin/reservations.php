<?php
require __DIR__ . '/_init.php';
require_admin();

$eid = (int) ($_GET['event'] ?? 0);
$ev = q_one('SELECT * FROM events WHERE id = ?', [$eid]);
if (!$ev) {
    redirect('events.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rid = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'status' && in_array($_POST['status'] ?? '', STATUSES, true)) {
        q('UPDATE reservations SET status = ? WHERE id = ? AND event_id = ?', [$_POST['status'], $rid, $eid]);
        flash('success', 'Stav rezervace změněn.');
    } elseif ($action === 'delete') {
        q('DELETE FROM reservations WHERE id = ? AND event_id = ?', [$rid, $eid]);
        flash('success', 'Rezervace smazána.');
    }
    redirect("reservations.php?event=$eid");
}

$rows = q_all('SELECT * FROM reservations WHERE event_id = ? ORDER BY created_at', [$eid]);

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="rezervace-' . $ev['date'] . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Jméno', 'E-mail', 'Telefon', 'Osob', 'Poznámka', 'Stav', 'Vytvořeno'], ';');
    foreach ($rows as $r) {
        fputcsv($out, [$r['name'], $r['email'], $r['phone'], $r['guests'], $r['note'], status_label($r['status']), $r['created_at']], ';');
    }
    exit;
}

$booked = event_booked($eid);
admin_header('Rezervace – ' . $ev['title_cs'], 'events');
?>
<div class="adm-head">
  <div>
    <a href="events.php">← Akce</a>
    <h1 class="adm-h1"><?= e($ev['title_cs']) ?></h1>
    <p class="muted"><?= cz_date($ev['date']) ?> · <?= e(fmt_time_range($ev)) ?> · obsazeno <strong><?= $booked ?> / <?= (int) $ev['capacity'] ?></strong> míst</p>
  </div>
  <div class="actions">
    <a class="btn btn-outline" href="reservations.php?event=<?= $eid ?>&amp;export=1">Export CSV</a>
    <a class="btn btn-outline" href="event-edit.php?id=<?= $eid ?>">Upravit akci</a>
  </div>
</div>
<div class="card">
<?php if (!$rows): ?>
  <p class="muted">Zatím žádné rezervace.</p>
<?php else: ?>
  <table class="tbl">
    <thead><tr><th>Host</th><th>Kontakt</th><th class="num">Osob</th><th>Poznámka</th><th>Stav</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="st-<?= e($r['status']) ?>">
        <td><strong><?= e($r['name']) ?></strong><br><small class="muted"><?= e(date('j. n. H:i', strtotime($r['created_at']))) ?> · <?= strtoupper(e($r['lang'])) ?></small></td>
        <td><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?php if ($r['phone']): ?><br><a href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a><?php endif; ?></td>
        <td class="num"><?= (int) $r['guests'] ?></td>
        <td><small><?= nl2br(e($r['note'])) ?></small></td>
        <td>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <select name="status" onchange="this.form.submit()" aria-label="Stav">
              <?php foreach (STATUSES as $s): ?><option value="<?= $s ?>"<?= $r['status'] === $s ? ' selected' : '' ?>><?= status_label($s) ?></option><?php endforeach; ?>
            </select>
            <noscript><button class="btn btn-sm">OK</button></noscript>
          </form>
        </td>
        <td>
          <form method="post" class="inline" data-confirm="Smazat rezervaci?">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <button class="linkbtn danger" title="Smazat">Smazat</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</div>
<?php admin_footer();
