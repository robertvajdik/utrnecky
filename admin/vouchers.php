<?php
require __DIR__ . '/_init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $v = q_one('SELECT * FROM vouchers WHERE id = ?', [$id]);
    $action = $_POST['action'] ?? '';
    $back = 'vouchers#v' . $id;
    if (!$v) {
        flash('error', 'Objednávka nenalezena.');
        redirect('vouchers');
    }
    if ($action === 'paid') {
        voucher_mark_paid($id);
        flash('success', 'Označeno jako zaplacené.');
    } elseif ($action === 'paid_send' || $action === 'send') {
        if ($action === 'paid_send') {
            voucher_mark_paid($id);
        }
        $v = q_one('SELECT * FROM vouchers WHERE id = ?', [$id]);
        voucher_send($v)
            ? flash('success', 'Poukaz odeslán na ' . $v['email'] . '.')
            : flash('error', 'E-mail se nepodařilo odeslat – zkontrolujte nastavení odesílání (Nastavení → notifikace).');
    } elseif ($action === 'handed') {
        voucher_mark_paid($id);
        q("UPDATE vouchers SET status = 'sent', sent_at = ? WHERE id = ?", [date('Y-m-d H:i:s'), $id]);
        flash('success', 'Poukaz označen jako předaný.');
    } elseif ($action === 'redeem' || $action === 'unredeem') {
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        if (in_array($code, voucher_codes($v), true)) {
            $used = array_diff(voucher_redeemed($v), [$code]);
            if ($action === 'redeem') {
                $used[] = $code;
            }
            $all = count($used) >= count(voucher_codes($v));
            $status = $all ? 'redeemed' : ($v['status'] === 'redeemed' ? 'sent' : $v['status']);
            q('UPDATE vouchers SET redeemed = ?, status = ? WHERE id = ?', [implode("\n", $used), $status, $id]);
            flash('success', $action === 'redeem' ? "Poukaz $code uplatněn." : "Uplatnění poukazu $code vráceno.");
        }
        $back = 'vouchers?code=' . rawurlencode($code) . '#v' . $id;
    } elseif ($action === 'status' && isset(VOUCHER_STATUSES[$_POST['status'] ?? ''])) {
        if ($_POST['status'] === 'paid') {
            voucher_mark_paid($id);
        } else {
            q('UPDATE vouchers SET status = ? WHERE id = ?', [$_POST['status'], $id]);
        }
        flash('success', 'Stav změněn.');
    } elseif ($action === 'delete') {
        q('DELETE FROM vouchers WHERE id = ?', [$id]);
        flash('success', 'Objednávka smazána.');
        $back = 'vouchers';
    }
    redirect($back);
}

// code lookup (staff checks a voucher brought to the shop)
$lookup = strtoupper(trim((string) ($_GET['code'] ?? '')));
$found = $lookup !== '' ? voucher_by_code(preg_replace('/^(UT)?-?([A-Z0-9]{4})-?([A-Z0-9]{4})$/', 'UT-$2-$3', str_replace(' ', '', $lookup))) : null;
$filter = isset(VOUCHER_STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$rows = $filter !== ''
    ? q_all('SELECT * FROM vouchers WHERE status = ? ORDER BY created_at DESC', [$filter])
    : q_all("SELECT * FROM vouchers ORDER BY CASE status WHEN 'new' THEN 0 WHEN 'paid' THEN 1 ELSE 2 END, created_at DESC");
if ($q !== '') {
    $needle = mb_strtolower($q);
    $rows = array_values(array_filter($rows, fn($r) => str_contains(mb_strtolower(
        implode(' ', [voucher_vs($r), $r['name'], $r['email'], $r['phone'], $r['recipient'], $r['codes']])), $needle)));
}

// export of the current list (filter + search) for Excel: one row per voucher code
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="poukazy-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel opens UTF-8 (diacritics) correctly
    // a value starting with = + - @ would run as a formula in Excel: prefix it with a tab
    $safe = fn($v) => preg_match('/^[=+\-@]/', (string) $v) ? "\t" . $v : (string) $v;
    $dt = fn($v) => $v ? date('j. n. Y', strtotime((string) $v)) : '';
    fputcsv($out, ['Objednávka (VS)', 'Přijato', 'Kód poukazu', 'Uplatněn', 'Hodnota (Kč)', 'Ks v objednávce', 'Celkem objednávka (Kč)', 'Stav', 'Převzetí', 'Platba',
        'Zaplaceno', 'Odesláno / předáno', 'Platí do', 'Jméno', 'E-mail', 'Telefon', 'Pro koho', 'Vzkaz', 'Poznámka', 'Jazyk'], ';', '"', '');
    foreach ($rows as $r) {
        $used = voucher_redeemed($r);
        foreach (voucher_codes($r) as $code) {
            fputcsv($out, [voucher_vs($r), date('j. n. Y H:i', strtotime($r['created_at'])), $code, in_array($code, $used, true) ? 'ano' : 'ne',
                (int) $r['amount'], (int) $r['qty'], voucher_total($r), VOUCHER_STATUSES[$r['status']] ?? $r['status'],
                $r['delivery'] === 'email' ? 'e-mailem' : 'vyzvednutí', $r['payment'] === 'transfer' ? 'QR / převod' : 'na místě',
                $dt($r['paid_at']), $dt($r['sent_at']), $dt($r['valid_until']),
                $safe($r['name']), $safe($r['email']), $safe($r['phone']), $safe($r['recipient']), $safe($r['dedication']), $safe((string) $r['note']), strtoupper($r['lang'])], ';', '"', '');
        }
    }
    fclose($out);
    exit;
}
$counts = array_column(q_all('SELECT status, COUNT(*) AS n FROM vouchers GROUP BY status'), 'n', 'status');
$pill = ['new' => ' new', 'paid' => ' ok', 'sent' => ' ok', 'redeemed' => '', 'cancelled' => ''];
$vc = voucher_cfg();

admin_header('Dárkové poukazy', 'vouchers');
?>
<h1 class="adm-h1">Dárkové poukazy</h1>
<?php if ($vc['account'] === ''): ?>
  <div class="alert alert-error">Není vyplněné číslo účtu – zákazníci teď můžou poukaz jen vyzvednout a zaplatit na místě (bez QR platby).
    <a href="settings#poukazy">Doplnit v Nastavení</a></div>
<?php elseif (!voucher_iban()): ?>
  <div class="alert alert-error">Číslo účtu „<?= e($vc['account']) ?>“ se nepodařilo převést na IBAN, QR platba se proto nezobrazuje.
    Zadejte ho jako <code>123456789/0800</code> nebo IBAN. <a href="settings#poukazy">Nastavení</a></div>
<?php endif; ?>

<section class="card">
  <form method="get" class="voucher-lookup">
    <label class="field"><span>Ověřit / uplatnit poukaz</span>
      <input name="code" value="<?= e($lookup) ?>" placeholder="UT-XXXX-XXXX" autocomplete="off" autocapitalize="characters"></label>
    <button class="btn btn-sm">Ověřit</button>
  </form>
  <?php if ($lookup !== '' && !$found): ?>
    <p class="txt-err"><strong>Poukaz <?= e($lookup) ?> neexistuje.</strong></p>
  <?php elseif ($found): ?>
    <?php
      $code = preg_replace('/^(UT)?-?([A-Z0-9]{4})-?([A-Z0-9]{4})$/', 'UT-$2-$3', str_replace(' ', '', $lookup));
      $isUsed = in_array($code, voucher_redeemed($found), true);
      $paid = in_array($found['status'], ['paid', 'sent', 'redeemed'], true);
      $expired = $found['valid_until'] && $found['valid_until'] < today();
    ?>
    <div class="voucher-check <?= !$paid || $isUsed || $expired ? 'is-bad' : 'is-ok' ?>">
      <p><strong><?= e($code) ?></strong> · <?= e(fmt_price((int) $found['amount'])) ?> ·
        <?php if ($found['status'] === 'cancelled'): ?>ZRUŠENO
        <?php elseif (!$paid): ?>NEZAPLACENO
        <?php elseif ($isUsed): ?>UŽ UPLATNĚNO
        <?php elseif ($expired): ?>PROŠLÁ PLATNOST (<?= cz_date($found['valid_until']) ?>)
        <?php else: ?>PLATNÝ do <?= cz_date($found['valid_until']) ?><?php endif; ?>
        · objednal(a) <?= e($found['name']) ?><?= $found['recipient'] !== '' ? ', pro ' . e($found['recipient']) : '' ?></p>
      <form method="post" class="inline">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $found['id'] ?>"><input type="hidden" name="code" value="<?= e($code) ?>">
        <?php if ($isUsed): ?>
          <button class="linkbtn" name="action" value="unredeem">Vrátit uplatnění</button>
        <?php elseif ($paid): ?>
          <button class="btn btn-sm" name="action" value="redeem">Uplatnit poukaz</button>
        <?php endif; ?>
      </form>
    </div>
  <?php endif; ?>
</section>

<div class="voucher-bar">
  <nav class="voucher-filter">
    <a href="vouchers<?= $q !== '' ? '?q=' . e(rawurlencode($q)) : '' ?>"<?= $filter === '' ? ' aria-current="page"' : '' ?>>Vše <span class="muted">(<?= array_sum($counts) ?>)</span></a>
    <?php foreach (VOUCHER_STATUSES as $s => $l): ?>
      <a href="vouchers?status=<?= $s ?><?= $q !== '' ? '&amp;q=' . e(rawurlencode($q)) : '' ?>"<?= $filter === $s ? ' aria-current="page"' : '' ?>><?= e($l) ?> <span class="muted">(<?= (int) ($counts[$s] ?? 0) ?>)</span></a>
    <?php endforeach; ?>
  </nav>
  <form method="get" class="voucher-search">
    <?php if ($filter !== ''): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Jméno, e-mail, č. objednávky" aria-label="Hledat objednávku">
    <button class="btn btn-sm btn-outline">Hledat</button>
    <?php if ($q !== ''): ?><a class="small" href="vouchers<?= $filter !== '' ? '?status=' . e($filter) : '' ?>">Zrušit</a><?php endif; ?>
  </form>
  <?php if ($rows): ?>
    <a class="btn btn-sm btn-outline" href="vouchers?<?= e(http_build_query(array_filter(['export' => 'csv', 'status' => $filter, 'q' => $q]))) ?>" title="Tabulka pro Excel – podle aktuálního filtru">Export CSV / Excel (<?= count($rows) ?>)</a>
  <?php endif; ?>
</div>

<?php if (!$rows): ?>
  <div class="card"><p class="muted">Žádné objednávky<?= $filter !== '' || $q !== '' ? ' pro tento filtr' : '' ?>. Objednávkový formulář: <a href="../poukazy" target="_blank">/poukazy</a></p></div>
<?php else: ?>
<div class="card tbl-wrap vou-card">
  <table class="tbl vou-tbl">
    <thead><tr><th>Č.</th><th>Zákazník</th><th class="num">Poukaz</th><th>Převzetí</th><th>Stav</th><th>Kódy</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $used = voucher_redeemed($r); $extra = trim($r['recipient'] . $r['dedication'] . $r['note']) !== ''; ?>
      <tr id="v<?= (int) $r['id'] ?>" class="st-<?= e($r['status']) ?>">
        <td class="nowrap"><strong><?= e(voucher_vs($r)) ?></strong><br><small class="muted" title="<?= e(date('j. n. Y H:i', strtotime($r['created_at']))) ?>"><?= e(date('j. n.', strtotime($r['created_at']))) ?> · <?= strtoupper(e($r['lang'])) ?></small></td>
        <td>
          <strong><?= e($r['name']) ?></strong><br>
          <small><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?= $r['phone'] ? ' · <a href="tel:' . e($r['phone']) . '">' . e($r['phone']) . '</a>' : '' ?></small>
          <?php if ($extra): ?>
            <details class="vou-more"><summary>vzkaz / pozn.</summary>
              <?= $r['recipient'] !== '' ? '<div>Pro: <strong>' . e($r['recipient']) . '</strong></div>' : '' ?>
              <?= $r['dedication'] !== '' ? '<div>Vzkaz: <em>' . nl2br(e($r['dedication'])) . '</em></div>' : '' ?>
              <?= $r['note'] ? '<div class="muted">Pozn.: ' . nl2br(e($r['note'])) . '</div>' : '' ?>
            </details>
          <?php endif; ?>
        </td>
        <td class="num nowrap"><strong><?= e(fmt_price(voucher_total($r))) ?></strong><br><small class="muted"><?= (int) $r['qty'] ?> × <?= e(fmt_price((int) $r['amount'])) ?></small></td>
        <td class="nowrap small"><?= $r['delivery'] === 'email' ? 'e-mail' : 'vyzvednutí' ?><br><span class="muted"><?= $r['payment'] === 'transfer' ? 'QR / převod' : 'na místě' ?></span></td>
        <td class="nowrap">
          <span class="pill<?= $pill[$r['status']] ?? '' ?>"><?= e(VOUCHER_STATUSES[$r['status']] ?? $r['status']) ?></span>
          <?php if ($r['valid_until']): ?><br><small class="muted<?= $r['valid_until'] < today() ? ' txt-err' : '' ?>">do <?= cz_date($r['valid_until']) ?></small><?php endif; ?>
        </td>
        <td class="voucher-codes"><?php foreach (voucher_codes($r) as $c): ?><code class="<?= in_array($c, $used, true) ? 'is-used' : '' ?>" title="<?= in_array($c, $used, true) ? 'uplatněno' : 'neuplatněno' ?>"><?= e($c) ?></code><?php endforeach; ?></td>
        <td>
          <div class="actions vou-actions">
            <form method="post" class="inline">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <?php if ($r['status'] === 'new'): ?>
                <?php if ($r['delivery'] === 'email'): ?><button class="btn btn-sm" name="action" value="paid_send" title="Označí jako zaplacené a pošle zákazníkovi poukaz e-mailem">Zaplaceno + poslat</button><?php endif; ?>
                <button class="btn btn-sm btn-outline" name="action" value="paid">Zaplaceno</button>
              <?php elseif ($r['status'] === 'paid'): ?>
                <?php if ($r['delivery'] === 'email'): ?><button class="btn btn-sm" name="action" value="send">Poslat e-mailem</button>
                <?php else: ?><button class="btn btn-sm" name="action" value="handed">Předáno</button><?php endif; ?>
              <?php elseif ($r['status'] === 'sent' && $r['delivery'] === 'email'): ?>
                <button class="linkbtn" name="action" value="send" title="Poslat zákazníkovi e-mail s poukazem znovu">poslat znovu</button>
              <?php endif; ?>
            </form>
            <a class="small" href="../poukaz?t=<?= e($r['token']) ?>" target="_blank" rel="noopener" title="Zobrazit / vytisknout poukaz">tisk ↗</a>
            <form method="post" class="inline">
              <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <select name="status" onchange="this.form.submit()" aria-label="Stav">
                <?php foreach (VOUCHER_STATUSES as $s => $l): ?><option value="<?= $s ?>"<?= $r['status'] === $s ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
              </select>
            </form>
            <form method="post" class="inline" data-confirm="Smazat objednávku poukazu č. <?= e(voucher_vs($r)) ?>?">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="linkbtn danger" title="Smazat objednávku" aria-label="Smazat">×</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td colspan="2" class="muted small">Celkem <?= count($rows) ?> objednávek, <?= array_sum(array_column($rows, 'qty')) ?> poukazů</td>
      <td class="num nowrap"><strong><?= e(fmt_price(array_sum(array_map('voucher_total', $rows)))) ?></strong></td><td colspan="4"></td></tr></tfoot>
  </table>
</div>
<?php endif; ?>
<?php admin_footer();
