<?php
require __DIR__ . '/_init.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$it = $id ? q_one('SELECT * FROM menu_items WHERE id = ?', [$id]) : null;
if ($id && !$it) {
    redirect('index.php');
}
$catId = $it ? (int) $it['category_id'] : (int) ($_GET['cat'] ?? 0);
$cat = q_one('SELECT * FROM menu_categories WHERE id = ?', [$catId]);
if (!$cat) {
    redirect('menu.php');
}
$kind = $cat['kind'];
$cats = q_all('SELECT * FROM menu_categories WHERE kind = ? ORDER BY sort, id', [$kind]);
$it ??= ['category_id' => $catId, 'name_cs' => '', 'name_en' => '', 'desc_cs' => '', 'desc_en' => '', 'amount' => '', 'price' => '', 'allergens' => '', 'active' => 1, 'sort' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newCat = (int) ($_POST['category_id'] ?? 0);
    $validCat = in_array($newCat, array_map('intval', array_column($cats, 'id')), true);
    $alg = isset($_POST['alg']) && is_array($_POST['alg']) ? implode(',', $_POST['alg']) : '';
    $data = [
        'category_id' => $validCat ? $newCat : $catId,
        'name_cs' => post('name_cs', 200), 'name_en' => post('name_en', 200),
        'desc_cs' => post('desc_cs', 400), 'desc_en' => post('desc_en', 400),
        'amount' => post('amount', 40), 'price' => max(0, (int) post('price')),
        'allergens' => clean_allergens($alg), 'active' => empty($_POST['active']) ? 0 : 1,
        'sort' => post('sort') === '' ? null : (int) post('sort'),
    ];
    if ($data['name_cs'] === '') $errors[] = 'Vyplňte název (česky).';
    if (!$errors) {
        if ($data['sort'] === null) {
            $data['sort'] = $id ? (int) $it['sort'] : (int) q_val('SELECT COALESCE(MAX(sort), 0) + 10 FROM menu_items WHERE category_id = ?', [$data['category_id']]);
        }
        $id ? db_update('menu_items', $id, $data) : db_insert('menu_items', $data);
        flash('success', 'Položka uložena.');
        redirect("menu.php?kind=$kind#");
    }
    $it = $data;
}
$selAlg = array_map('intval', array_filter(explode(',', (string) $it['allergens'])));

admin_header($id ? 'Upravit položku' : 'Nová položka', $kind);
?>
<div class="adm-head">
  <h1 class="adm-h1"><?= $id ? 'Upravit položku' : 'Nová položka' ?></h1>
  <a href="menu.php?kind=<?= $kind ?>">← <?= $kind === 'drinks' ? 'Nápojový lístek' : 'Jídelní lístek' ?></a>
</div>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="card form adm-form">
  <?= csrf_field() ?>
  <div class="field-row field-row-3">
    <label class="field"><span>Kategorie</span>
      <select name="category_id"><?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $it['category_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name_cs']) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Množství</span><input name="amount" value="<?= e($it['amount']) ?>" placeholder="<?= $kind === 'drinks' ? '0,5 l' : '150 g' ?>"></label>
    <label class="field"><span>Cena (Kč)</span><input name="price" type="number" min="0" step="1" required value="<?= e($it['price']) ?>"></label>
  </div>
  <div class="field-row">
    <label class="field"><span>Název (CZ)</span><input name="name_cs" required value="<?= e($it['name_cs']) ?>"></label>
    <label class="field"><span>Název (EN)</span><input name="name_en" value="<?= e($it['name_en']) ?>"></label>
  </div>
  <div class="field-row">
    <label class="field"><span>Popis / příloha (CZ)</span><input name="desc_cs" value="<?= e($it['desc_cs']) ?>"></label>
    <label class="field"><span>Popis / příloha (EN)</span><input name="desc_en" value="<?= e($it['desc_en']) ?>"></label>
  </div>
  <fieldset class="alg-set">
    <legend>Alergeny</legend>
    <?php $names = [1 => 'lepek', 'korýši', 'vejce', 'ryby', 'arašídy', 'sója', 'mléko', 'skořápk. plody', 'celer', 'hořčice', 'sezam', 'siřičitany', 'vlčí bob', 'měkkýši']; ?>
    <?php foreach ($names as $n => $nm): ?>
      <label class="alg-chip"><input type="checkbox" name="alg[]" value="<?= $n ?>"<?= in_array($n, $selAlg, true) ? ' checked' : '' ?>><span><?= $n ?> <small><?= $nm ?></small></span></label>
    <?php endforeach; ?>
  </fieldset>
  <div class="field-row">
    <label class="field"><span>Pořadí <small>(nižší číslo = výš)</small></span><input name="sort" type="number" value="<?= e($it['sort']) ?>"></label>
    <label class="check" style="align-self:end"><input type="checkbox" name="active" value="1"<?= $it['active'] ? ' checked' : '' ?>><span>Zobrazit na webu</span></label>
  </div>
  <div class="form-actions"><button class="btn">Uložit položku</button></div>
</form>
<?php admin_footer();
