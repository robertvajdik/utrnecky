<?php
require __DIR__ . '/_init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'status' && in_array($_POST['status'] ?? '', STATUSES, true)) {
        q('UPDATE inquiries SET status = ? WHERE id = ?', [$_POST['status'], $id]);
        flash('success', 'Stav poptávky změněn.');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        q('DELETE FROM inquiries WHERE id = ?', [$id]);
        flash('success', 'Poptávka smazána.');
    }
    redirect('inquiries.php');
}

$types = ['christmas' => 'Vánoční večírek', 'corporate' => 'Firemní akce', 'birthday' => 'Narozeniny / oslava', 'family' => 'Rodinná oslava', 'other' => 'Jiné'];
$labels = ['new' => 'Nová', 'confirmed' => 'Vyřízená', 'cancelled' => 'Zamítnutá'];
$rows = q_all("SELECT * FROM inquiries ORDER BY CASE status WHEN 'new' THEN 0 ELSE 1 END, date");

admin_header('Poptávky', 'inquiries');
?>
<h1 class="adm-h1">Poptávky soukromých akcí</h1>
<?php if (!$rows): ?>
  <div class="card"><p class="muted">Zatím žádné poptávky.</p></div>
<?php endif; ?>
<div class="inq-list">
<?php foreach ($rows as $r): ?>
  <article class="card inq st-<?= e($r['status']) ?>" id="q<?= (int) $r['id'] ?>">
    <header class="inq-head">
      <div>
        <span class="pill<?= $r['status'] === 'new' ? ' new' : ($r['status'] === 'confirmed' ? ' ok' : '') ?>"><?= $labels[$r['status']] ?? e($r['status']) ?></span>
        <h2 class="adm-h2"><?= e($types[$r['type']] ?? $r['type']) ?> · <?= cz_date($r['date']) ?> · <?= (int) $r['guests'] ?> osob</h2>
      </div>
      <small class="muted">přijato <?= e(date('j. n. Y H:i', strtotime($r['created_at']))) ?> · <?= strtoupper(e($r['lang'])) ?></small>
    </header>
    <p><strong><?= e($r['name']) ?></strong> · <a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?php if ($r['phone']): ?> · <a href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a><?php endif; ?></p>
    <p>Catering: <?= !empty($r['catering']) ? '<span class="pill new">ANO – chtějí catering</span>' : '<span class="pill">ne, bez cateringu</span>' ?></p>
    <?php if ($r['message']): ?><p class="inq-msg"><?= nl2br(e($r['message'])) ?></p><?php endif; ?>
    <div class="actions">
      <form method="post" class="inline">
        <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <select name="status" onchange="this.form.submit()" aria-label="Stav">
          <?php foreach ($labels as $s => $l): ?><option value="<?= $s ?>"<?= $r['status'] === $s ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
        </select>
      </form>
      <form method="post" class="inline" data-confirm="Smazat poptávku?">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <button class="linkbtn danger">Smazat</button>
      </form>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php admin_footer();
