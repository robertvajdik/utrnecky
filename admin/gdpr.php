<?php
require __DIR__ . '/_init.php';
require_admin();

$email = strtolower(trim((string) ($_POST['email'] ?? $_GET['email'] ?? '')));
$filter = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$valid = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;

// export of all guests (or only those matching the filter): CSV for Excel, or JSON with every record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['export_all_csv', 'export_all_json'], true)) {
    $filter = mb_substr(trim((string) ($_POST['q'] ?? '')), 0, 100);
    $people = gdpr_people($filter);
    $stamp = date('Y-m-d');
    if ($_POST['action'] === 'export_all_csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="hoste-' . $stamp . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel opens UTF-8 (diacritics) correctly
        fputcsv($out, ['Jméno', 'E-mail', 'Telefon', 'Rezervace stolů', 'Rezervace na akce', 'Poptávky', 'Poukazy', 'První záznam', 'Poslední záznam'], ';', '"', '');
        // a value starting with = + - @ would run as a formula in Excel: prefix it with a tab (keeps +420… readable)
        $safe = fn($v) => preg_match('/^[=+\-@]/', (string) $v) ? "\t" . $v : (string) $v;
        foreach ($people as $pp) {
            fputcsv($out, [$safe($pp['name']), $safe($pp['email']), $safe($pp['phone']), $pp['table'], $pp['event'], $pp['inquiry'], $pp['voucher'],
                date('j. n. Y', strtotime((string) $pp['first'])), date('j. n. Y', strtotime((string) $pp['last']))], ';', '"', '');
        }
        fclose($out);
        exit;
    }
    $data = [];
    foreach ($people as $pp) {
        $data[] = $pp + ['zaznamy' => gdpr_find($pp['email'])];
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="hoste-' . $stamp . '.json"');
    echo json_encode(['spravce' => gdpr_operator(), 'exportovano' => date('c'), 'filtr' => $filter, 'pocet_hostu' => count($data), 'hoste' => $data],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    if (($_POST['action'] ?? '') === 'erase') {
        $n = gdpr_erase($email);
        flash('success', "Smazáno záznamů: $n (e-mail $email).");
        redirect('gdpr');
    }
    if (($_POST['action'] ?? '') === 'export') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="osobni-udaje-' . preg_replace('/[^a-z0-9]+/', '-', $email) . '.json"');
        echo json_encode(['spravce' => gdpr_operator(), 'email' => $email, 'exportovano' => date('c')] + gdpr_find($email),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

$found = $valid ? gdpr_find($email) : null;
$total = $found ? array_sum(array_map('count', $found)) : 0;
$labels = ['table' => 'Rezervace stolů', 'event' => 'Rezervace na akce', 'inquiry' => 'Poptávky soukromých akcí', 'voucher' => 'Dárkové poukazy'];
$people = gdpr_people($filter);
$peopleTotal = $filter === '' ? count($people) : count(gdpr_people());

admin_header('GDPR', 'gdpr');
?>
<h1 class="adm-h1">GDPR – osobní údaje hostů</h1>
<p class="muted">Když vás host požádá o přehled nebo smazání svých údajů, vyhledejte jeho e-mail. Údaje můžete stáhnout (export pro hosta) nebo trvale smazat.
  Staré rezervace a poptávky se navíc mažou automaticky po <strong><?= gdpr_retention_months() ?> měsících</strong> (nastavíte v <a href="settings#gdpr">Nastavení</a>).</p>

<form method="post" class="card filter-bar">
  <?= csrf_field() ?><input type="hidden" name="action" value="search">
  <label class="field" style="flex:1"><span>E-mail hosta</span><input type="email" name="email" value="<?= e($email) ?>" required style="width:100%"></label>
  <button class="btn btn-sm">Vyhledat</button>
</form>

<?php if ($email !== '' && !$valid): ?>
  <div class="alert alert-error">Zadejte platný e-mail.</div>
<?php elseif ($found !== null): ?>
  <section class="card">
    <h2 class="adm-h2">Nalezeno záznamů: <?= $total ?></h2>
    <?php foreach ($found as $k => $rows): if (!$rows) continue; ?>
      <h3 class="small"><?= $labels[$k] ?> (<?= count($rows) ?>)</h3>
      <table class="tbl"><tbody>
        <?php foreach ($rows as $r): ?>
          <tr><td class="nowrap"><?= cz_date($r['date']) ?><?= isset($r['time']) ? ' ' . e($r['time']) : '' ?></td>
              <td><?= e($r['event'] ?? '') ?> <?= (int) $r['guests'] ?> os. · <?= e($r['name']) ?> · <?= e($r['phone']) ?></td>
              <td><small class="muted">vytvořeno <?= e(date('j. n. Y', strtotime($r['created_at']))) ?></small></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    <?php endforeach; ?>
    <?php if ($total): ?>
      <div class="actions" style="justify-content:flex-start;margin-top:1rem">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="email" value="<?= e($email) ?>"><input type="hidden" name="action" value="export">
          <button class="btn btn-sm btn-outline">Stáhnout export (JSON)</button></form>
        <form method="post" data-confirm="Trvale smazat všech <?= $total ?> záznamů pro <?= e($email) ?>? Tuto akci nelze vrátit.">
          <?= csrf_field() ?><input type="hidden" name="email" value="<?= e($email) ?>"><input type="hidden" name="action" value="erase">
          <button class="btn btn-sm btn-danger">Trvale smazat vše</button></form>
      </div>
    <?php else: ?>
      <p class="muted">K tomuto e-mailu nemáme uložené žádné údaje.</p>
    <?php endif; ?>
  </section>
<?php endif; ?>

<section class="card" id="seznam">
  <div class="gdpr-list-head">
    <h2 class="adm-h2">Všichni hosté s uloženými údaji <span class="muted">(<?= $filter !== '' ? count($people) . ' z ' : '' ?><?= $peopleTotal ?>)</span></h2>
    <form method="get" action="gdpr#seznam" class="gdpr-filter">
      <input type="search" name="q" value="<?= e($filter) ?>" placeholder="Hledat jméno, e-mail, telefon" aria-label="Hledat hosta">
      <button class="btn btn-sm btn-outline">Filtrovat</button>
      <?php if ($filter !== ''): ?><a class="small" href="gdpr#seznam">Zrušit</a><?php endif; ?>
    </form>
  </div>
  <?php if ($people): ?>
  <div class="gdpr-export">
    <span class="muted small">Export <?= $filter !== '' ? 'vyfiltrovaných (' . count($people) . ')' : 'všech (' . count($people) . ')' ?>:</span>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="export_all_csv"><input type="hidden" name="q" value="<?= e($filter) ?>">
      <button class="btn btn-sm btn-outline" title="Tabulka pro Excel – jeden řádek na hosta">Seznam hostů (CSV / Excel)</button></form>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="export_all_json"><input type="hidden" name="q" value="<?= e($filter) ?>">
      <button class="btn btn-sm btn-outline" title="Všechny rezervace a poptávky každého hosta">Všechny záznamy (JSON)</button></form>
  </div>
  <?php endif; ?>
  <?php if (!$people): ?>
    <p class="muted"><?= $filter !== '' ? 'Nikdo neodpovídá hledání.' : 'Zatím nemáme uložené žádné osobní údaje hostů.' ?></p>
  <?php else: ?>
  <div class="tbl-wrap">
  <table class="tbl gdpr-people">
    <thead><tr><th>Host</th><th>Telefon</th><th class="num" title="Rezervace stolů">Stoly</th><th class="num" title="Rezervace na akce">Akce</th><th class="num" title="Poptávky soukromých akcí">Poptávky</th><th class="num" title="Objednávky dárkových poukazů">Poukazy</th><th>Poslední záznam</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($people as $pp): ?>
        <tr<?= $pp['email'] === $email ? ' class="is-current"' : '' ?>>
          <td><strong><?= e($pp['name']) ?></strong><br><small class="muted"><?= e($pp['email']) ?></small></td>
          <td class="nowrap"><?= e($pp['phone']) ?></td>
          <td class="num"><?= $pp['table'] ?: '–' ?></td>
          <td class="num"><?= $pp['event'] ?: '–' ?></td>
          <td class="num"><?= $pp['inquiry'] ?: '–' ?></td>
          <td class="num"><?= $pp['voucher'] ?: '–' ?></td>
          <td class="nowrap"><?= e(date('j. n. Y', strtotime((string) $pp['last']))) ?></td>
          <td class="nowrap"><a href="gdpr?email=<?= e(rawurlencode($pp['email'])) ?>">Detail / export / smazat</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>
<?php admin_footer();
