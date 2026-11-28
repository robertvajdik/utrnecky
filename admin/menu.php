<?php
require __DIR__ . '/_init.php';
require_admin();

$kind = 'drinks'; // jediný lístek: vína, pivo, nealko, k vínu
$label = $kind === 'drinks' ? 'Nápojový lístek' : 'Jídelní lístek';
$self = "menu.php?kind=$kind";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    switch ($_POST['action'] ?? '') {
        case 'add_cat':
            if (post('name_cs') !== '') {
                $sort = (int) q_val('SELECT COALESCE(MAX(sort), 0) + 10 FROM menu_categories WHERE kind = ?', [$kind]);
                db_insert('menu_categories', ['kind' => $kind, 'name_cs' => post('name_cs', 120), 'name_en' => post('name_en', 120), 'sort' => $sort]);
                flash('success', 'Kategorie přidána.');
            }
            break;
        case 'save_cat':
            if (post('name_cs') !== '') {
                q('UPDATE menu_categories SET name_cs = ?, name_en = ?, sort = ? WHERE id = ? AND kind = ?', [post('name_cs', 120), post('name_en', 120), (int) post('sort'), $id, $kind]);
                flash('success', 'Kategorie uložena.');
            }
            break;
        case 'del_cat':
            q('DELETE FROM menu_items WHERE category_id = ?', [$id]);
            q('DELETE FROM menu_categories WHERE id = ? AND kind = ?', [$id, $kind]);
            flash('success', 'Kategorie smazána.');
            break;
        case 'toggle_item':
            q('UPDATE menu_items SET active = 1 - active WHERE id = ?', [$id]);
            break;
        case 'del_item':
            q('DELETE FROM menu_items WHERE id = ?', [$id]);
            flash('success', 'Položka smazána.');
            break;
    }
    redirect($self);
}

$cats = q_all('SELECT * FROM menu_categories WHERE kind = ? ORDER BY sort, id', [$kind]);
$items = [];
foreach (q_all('SELECT i.* FROM menu_items i JOIN menu_categories c ON c.id = i.category_id WHERE c.kind = ? ORDER BY i.sort, i.id', [$kind]) as $it) {
    $items[$it['category_id']][] = $it;
}

admin_header($label, $kind);
?>
<div class="adm-head">
  <h1 class="adm-h1"><?= $label ?></h1>
  <a class="btn btn-outline" href="../menu" target="_blank" rel="noopener">Náhled na webu ↗</a>
</div>

<?php foreach ($cats as $c): ?>
<section class="card menu-cat-card">
  <form method="post" class="cat-form">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_cat"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
    <input name="name_cs" value="<?= e($c['name_cs']) ?>" aria-label="Název kategorie CZ" class="cat-name" required>
    <input name="name_en" value="<?= e($c['name_en']) ?>" aria-label="Název kategorie EN" placeholder="EN">
    <input name="sort" type="number" value="<?= (int) $c['sort'] ?>" aria-label="Pořadí" title="Pořadí" class="sort">
    <button class="btn btn-sm btn-outline">Uložit</button>
  </form>
  <?php if (empty($items[$c['id']])): ?>
    <p class="muted">Kategorie je prázdná.</p>
  <?php else: ?>
  <table class="tbl">
    <thead><tr><th>Množství</th><th>Název</th><th>Alergeny</th><th class="num">Cena</th><th>Na webu</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($items[$c['id']] as $it): ?>
      <tr class="<?= $it['active'] ? '' : 'is-off' ?>">
        <td class="nowrap"><?= e($it['amount']) ?></td>
        <td><strong><?= e($it['name_cs']) ?></strong><?php if ($it['name_en']): ?><br><small class="muted"><?= e($it['name_en']) ?></small><?php endif; ?></td>
        <td><?= e($it['allergens']) ?></td>
        <td class="num nowrap"><?= fmt_price((int) $it['price']) ?></td>
        <td>
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_item"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
            <button class="pill-btn <?= $it['active'] ? 'ok' : '' ?>" title="Přepnout"><?= $it['active'] ? 'Ano' : 'Skryto' ?></button></form>
        </td>
        <td class="actions">
          <a class="btn btn-sm btn-outline" href="menu-item.php?id=<?= (int) $it['id'] ?>">Upravit</a>
          <form method="post" class="inline" data-confirm="Smazat položku?"><?= csrf_field() ?><input type="hidden" name="action" value="del_item"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
            <button class="linkbtn danger">Smazat</button></form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
  <div class="cat-foot">
    <a class="btn btn-sm" href="menu-item.php?cat=<?= (int) $c['id'] ?>">+ Přidat položku</a>
    <form method="post" class="inline" data-confirm="Smazat kategorii „<?= e($c['name_cs']) ?>“ včetně všech položek?">
      <?= csrf_field() ?><input type="hidden" name="action" value="del_cat"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
      <button class="linkbtn danger">Smazat kategorii</button>
    </form>
  </div>
</section>
<?php endforeach; ?>

<section class="card">
  <h2 class="adm-h2">Nová kategorie</h2>
  <form method="post" class="cat-form">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_cat">
    <input name="name_cs" placeholder="Název CZ (např. <?= $kind === 'drinks' ? 'Teplé nápoje' : 'Dezerty' ?>)" required class="cat-name">
    <input name="name_en" placeholder="Název EN">
    <button class="btn btn-sm">Přidat kategorii</button>
  </form>
</section>
<?php admin_footer();
