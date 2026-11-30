<?php
require __DIR__ . '/_init.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$ev = $id ? q_one('SELECT * FROM events WHERE id = ?', [$id]) : null;
if ($id && !$ev) {
    redirect('events.php');
}
$ev ??= ['title_cs' => '', 'title_en' => '', 'desc_cs' => '', 'desc_en' => '', 'category' => 'christmas', 'date' => '', 'time_from' => '18:00', 'time_to' => '', 'capacity' => 40, 'price' => '', 'published' => 1];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete' && $id) {
        q('DELETE FROM reservations WHERE event_id = ?', [$id]);
        q('UPDATE gallery SET event_id = NULL WHERE event_id = ?', [$id]); // photos stay in the gallery
        q('DELETE FROM events WHERE id = ?', [$id]);
        write_sitemap();
        flash('success', 'Akce byla smazána.');
        redirect('events.php');
    }
    $data = [
        'title_cs' => post('title_cs', 200), 'title_en' => post('title_en', 200),
        'desc_cs' => post('desc_cs', 5000), 'desc_en' => post('desc_en', 5000),
        'category' => in_array($_POST['category'] ?? '', EVENT_CATEGORIES, true) ? $_POST['category'] : 'other',
        'date' => post('date', 10), 'time_from' => post('time_from', 5), 'time_to' => post('time_to', 5),
        'capacity' => max(0, (int) post('capacity')), 'price' => post('price', 100),
        'published' => empty($_POST['published']) ? 0 : 1,
    ];
    $d = DateTime::createFromFormat('!Y-m-d', $data['date']);
    if ($data['title_cs'] === '') $errors[] = 'Vyplňte název (česky).';
    if (!$d || $d->format('Y-m-d') !== $data['date']) $errors[] = 'Zadejte platné datum.';
    foreach (['time_from', 'time_to'] as $tk) {
        if ($data[$tk] !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $data[$tk])) $errors[] = 'Čas zadejte ve formátu HH:MM.';
    }
    if ($data['capacity'] < 1) $errors[] = 'Kapacita musí být alespoň 1.';

    if (!$errors) {
        if ($id) {
            db_update('events', $id, $data);
        } else {
            $id = db_insert('events', $data + ['created_at' => date('Y-m-d H:i:s')]);
        }
        write_sitemap();
        flash('success', 'Akce uložena.');
        redirect('events.php');
    }
    $ev = $data;
}

admin_header($id ? 'Upravit akci' : 'Nová akce', 'events');
?>
<div class="adm-head">
  <h1 class="adm-h1"><?= $id ? 'Upravit akci' : 'Nová akce' ?></h1>
  <a href="events.php">← Zpět na akce</a>
</div>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="card form adm-form">
  <?= csrf_field() ?>
  <div class="field-row">
    <label class="field"><span>Název (CZ)</span><input name="title_cs" required value="<?= e($ev['title_cs']) ?>"></label>
    <label class="field"><span>Název (EN)</span><input name="title_en" value="<?= e($ev['title_en']) ?>" placeholder="Když zůstane prázdné, použije se čeština"></label>
  </div>
  <div class="field-row">
    <label class="field"><span>Popis (CZ)</span><textarea name="desc_cs" rows="6"><?= e($ev['desc_cs']) ?></textarea></label>
    <label class="field"><span>Popis (EN)</span><textarea name="desc_en" rows="6"><?= e($ev['desc_en']) ?></textarea></label>
  </div>
  <div class="field-row field-row-4">
    <label class="field"><span>Typ</span>
      <select name="category">
        <?php foreach (['christmas' => 'Vánoční večírek', 'tasting' => 'Degustace', 'party' => 'Večírek', 'other' => 'Jiná akce'] as $k => $l): ?>
          <option value="<?= $k ?>"<?= $ev['category'] === $k ? ' selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
      </select></label>
    <label class="field"><span>Datum</span><input name="date" type="date" required value="<?= e($ev['date']) ?>"></label>
    <label class="field"><span>Od</span><input name="time_from" type="time" value="<?= e($ev['time_from']) ?>"></label>
    <label class="field"><span>Do</span><input name="time_to" type="time" value="<?= e($ev['time_to']) ?>"></label>
  </div>
  <div class="field-row">
    <label class="field"><span>Kapacita (míst)</span><input name="capacity" type="number" min="1" required value="<?= (int) $ev['capacity'] ?>"></label>
    <label class="field"><span>Cena (text, např. „690 Kč“)</span><input name="price" value="<?= e($ev['price']) ?>"></label>
  </div>
  <label class="check"><input type="checkbox" name="published" value="1"<?= $ev['published'] ? ' checked' : '' ?>><span>Zveřejnit na webu (a povolit rezervace)</span></label>
  <div class="form-actions"><button class="btn">Uložit akci</button></div>
</form>
<?php if ($id): ?>
<form method="post" class="danger-zone" data-confirm="Opravdu smazat akci včetně všech jejích rezervací?">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <button class="btn btn-sm btn-danger">Smazat akci</button>
</form>
<?php endif; ?>
<?php admin_footer();
