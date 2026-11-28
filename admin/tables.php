<?php
require __DIR__ . '/_init.php';
require_admin();

$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : today();
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d', strtotime("$from +13 days"));
$self = 'tables.php?from=' . $from . '&to=' . $to;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'status' && in_array($_POST['status'] ?? '', STATUSES, true)) {
        q('UPDATE table_bookings SET status = ? WHERE id = ?', [$_POST['status'], $id]);
        flash('success', 'Stav rezervace změněn.');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        q('DELETE FROM table_bookings WHERE id = ?', [$id]);
        flash('success', 'Rezervace smazána.');
    }
    redirect($self);
}

$rows = q_all('SELECT * FROM table_bookings WHERE date BETWEEN ? AND ? ORDER BY date, time', [$from, $to]);

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="rezervace-stolu-' . $from . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Datum', 'Od', 'Do', 'Osob', 'Jméno', 'Telefon', 'E-mail', 'Poznámka', 'Stav'], ';');
    foreach ($rows as $r) {
        fputcsv($out, [$r['date'], $r['time'], min_to_hm(hm_to_min($r['time']) + (int) $r['duration']), $r['guests'], $r['name'], $r['phone'], $r['email'], $r['note'], status_label($r['status'])], ';');
    }
    exit;
}

$byDay = [];
foreach ($rows as $r) {
    $byDay[$r['date']][] = $r;
}
$cfg = booking_cfg();
$dayNames = [1 => 'Pondělí', 'Úterý', 'Středa', 'Čtvrtek', 'Pátek', 'Sobota', 'Neděle'];

admin_header('Rezervace stolů', 'tables');
?>
<div class="adm-head">
  <h1 class="adm-h1">Rezervace stolů</h1>
  <div class="actions">
    <a class="btn btn-outline" href="<?= e($self) ?>&amp;export=1">Export CSV</a>
    <a class="btn btn-outline" href="settings.php#rezervace">Pravidla rezervací</a>
  </div>
</div>
<form method="get" class="card filter-bar">
  <label class="field"><span>Od</span><input type="date" name="from" value="<?= e($from) ?>"></label>
  <label class="field"><span>Do</span><input type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="btn btn-sm">Zobrazit</button>
  <a href="tables.php" class="link">Dnes + 14 dní</a>
  <span class="muted small">Kapacita podniku: <strong><?= $cfg['capacity'] ?> míst</strong> · online max. <?= $cfg['max_guests'] ?> os. na rezervaci<?= $cfg['enabled'] ? '' : ' · <strong class="txt-err">online rezervace vypnuta</strong>' ?></span>
</form>

<?php if (!$byDay): ?>
  <div class="card"><p class="muted">V tomto období nejsou žádné rezervace.</p></div>
<?php endif; ?>

<?php foreach ($byDay as $date => $list):
    $active = array_filter($list, fn($r) => $r['status'] !== 'cancelled');
    $peak = 0;
    foreach ($active as $r) {
        $peak = max($peak, table_load($active, hm_to_min($r['time']), hm_to_min($r['time']) + 1));
    }
    $total = array_sum(array_column($active, 'guests'));
?>
<section class="card">
  <h2 class="adm-h2"><?= $dayNames[(int) date('N', strtotime($date))] ?> <?= cz_date($date) ?><?= $date === today() ? ' <span class="pill new">Dnes</span>' : '' ?>
    <span class="muted small">· <?= count($active) ?> rezervací · <?= $total ?> hostů · nejvíc najednou <?= $peak ?> / <?= $cfg['capacity'] ?></span></h2>
  <table class="tbl">
    <thead><tr><th>Čas</th><th class="num">Osob</th><th>Host</th><th>Kontakt</th><th>Poznámka</th><th>Stav</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $r): ?>
      <tr class="st-<?= e($r['status']) ?>">
        <td class="nowrap"><strong><?= e($r['time']) ?></strong> – <?= min_to_hm(hm_to_min($r['time']) + (int) $r['duration']) ?><br><small class="muted"><?= e(fmt_duration((int) $r['duration'])) ?></small></td>
        <td class="num"><strong><?= (int) $r['guests'] ?></strong></td>
        <td><?= e($r['name']) ?><br><small class="muted"><?= e(date('j. n. H:i', strtotime($r['created_at']))) ?> · <?= strtoupper(e($r['lang'])) ?></small></td>
        <td><a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $r['phone'])) ?>"><?= e($r['phone']) ?></a><br><a href="mailto:<?= e($r['email']) ?>"><small><?= e($r['email']) ?></small></a></td>
        <td><small><?= nl2br(e($r['note'])) ?></small></td>
        <td>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <select name="status" onchange="this.form.submit()" aria-label="Stav">
              <?php foreach (STATUSES as $s): ?><option value="<?= $s ?>"<?= $r['status'] === $s ? ' selected' : '' ?>><?= status_label($s) ?></option><?php endforeach; ?>
            </select>
          </form>
        </td>
        <td>
          <form method="post" class="inline" data-confirm="Smazat rezervaci?">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <button class="linkbtn danger">Smazat</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endforeach; ?>
<?php admin_footer();
