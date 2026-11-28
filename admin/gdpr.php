<?php
require __DIR__ . '/_init.php';
require_admin();

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$valid = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    if (($_POST['action'] ?? '') === 'erase') {
        $n = gdpr_erase($email);
        flash('success', "Smazáno záznamů: $n (e-mail $email).");
        redirect('gdpr.php');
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
$labels = ['table' => 'Rezervace stolů', 'event' => 'Rezervace na akce', 'inquiry' => 'Poptávky soukromých akcí'];

admin_header('GDPR', 'gdpr');
?>
<h1 class="adm-h1">GDPR – osobní údaje hostů</h1>
<p class="muted">Když vás host požádá o přehled nebo smazání svých údajů, vyhledejte jeho e-mail. Údaje můžete stáhnout (export pro hosta) nebo trvale smazat.
  Staré rezervace a poptávky se navíc mažou automaticky po <strong><?= gdpr_retention_months() ?> měsících</strong> (nastavíte v <a href="settings.php#gdpr">Nastavení</a>).</p>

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
<?php admin_footer();
