<?php
require __DIR__ . '/_init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'upload') {
        $files = $_FILES['photos'] ?? null;
        $ok = 0;
        $fail = [];
        if ($files && is_array($files['name'])) {
            foreach ($files['name'] as $i => $name) {
                if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $res = gallery_add_upload(
                    ['tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]],
                    post('caption_cs', 200), post('caption_en', 200)
                );
                is_int($res) ? $ok++ : $fail[] = "$name: $res";
            }
        }
        if ($ok) flash('success', "Nahráno fotek: $ok.");
        foreach ($fail as $f) flash('error', $f);
        if (!$ok && !$fail) flash('error', 'Vyberte prosím alespoň jednu fotku.');
    } elseif ($action === 'save') {
        q('UPDATE gallery SET caption_cs = ?, caption_en = ? WHERE id = ?', [post('caption_cs', 200), post('caption_en', 200), $id]);
        flash('success', 'Popisek uložen.');
    } elseif ($action === 'move') {
        // swap sort with the neighbour above / below
        $rows = gallery_photos();
        $ids = array_column($rows, 'id');
        $pos = array_search($id, array_map('intval', $ids), true);
        $to = $pos === false ? false : $pos + (($_POST['dir'] ?? '') === 'up' ? -1 : 1);
        if ($pos !== false && isset($rows[$to])) {
            [$rows[$pos], $rows[$to]] = [$rows[$to], $rows[$pos]];
            foreach ($rows as $i => $r) {
                q('UPDATE gallery SET sort = ? WHERE id = ?', [($i + 1) * 10, $r['id']]);
            }
        }
    } elseif ($action === 'delete') {
        gallery_delete($id);
        flash('success', 'Fotka smazána.');
    }
    redirect('gallery.php' . ($action === 'move' || $action === 'save' ? '#g' . $id : ''));
}

$photos = gallery_photos();
$maxUploads = (int) ini_get('max_file_uploads');

admin_header('Fotogalerie', 'gallery');
?>
<div class="adm-head">
  <h1 class="adm-h1">Fotogalerie</h1>
  <a class="btn btn-outline" href="../galerie" target="_blank" rel="noopener">Náhled na webu ↗</a>
</div>

<form method="post" enctype="multipart/form-data" class="card form upload-card">
  <?= csrf_field() ?><input type="hidden" name="action" value="upload">
  <h2 class="adm-h2">Přidat fotky</h2>
  <label class="dropzone">
    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required>
    <span><strong>Vyberte fotky</strong> nebo je sem přetáhněte<br><small class="muted">JPG, PNG nebo WebP · najednou až <?= $maxUploads ?> fotek · zmenší se automaticky</small></span>
  </label>
  <div class="field-row">
    <label class="field"><span>Popisek (CZ) <small>nepovinné, pro všechny nahrávané</small></span><input name="caption_cs" maxlength="200"></label>
    <label class="field"><span>Popisek (EN)</span><input name="caption_en" maxlength="200"></label>
  </div>
  <div class="form-actions"><button class="btn">Nahrát fotky</button></div>
</form>

<?php if (!$photos): ?>
  <div class="card"><p class="muted">Galerie je zatím prázdná. Stránka Fotogalerie se na webu zobrazí v menu, jakmile nahrajete první fotku.</p></div>
<?php else: ?>
<div class="gal-admin">
  <?php foreach ($photos as $i => $p): ?>
    <article class="card gal-item" id="g<?= (int) $p['id'] ?>">
      <a href="../<?= e($p['file']) ?>" target="_blank" rel="noopener"><img src="../<?= e($p['thumb']) ?>" alt="" loading="lazy"></a>
      <form method="post" class="gal-caption">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
        <input name="caption_cs" value="<?= e($p['caption_cs']) ?>" placeholder="Popisek CZ" aria-label="Popisek CZ">
        <input name="caption_en" value="<?= e($p['caption_en']) ?>" placeholder="Popisek EN" aria-label="Popisek EN">
        <button class="btn btn-sm btn-outline">Uložit</button>
      </form>
      <div class="gal-actions">
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="dir" value="up"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button class="linkbtn" title="Posunout dopředu"<?= $i === 0 ? ' disabled' : '' ?>>← Dopředu</button></form>
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="dir" value="down"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button class="linkbtn" title="Posunout dozadu"<?= $i === count($photos) - 1 ? ' disabled' : '' ?>>Dozadu →</button></form>
        <form method="post" class="inline" data-confirm="Smazat fotku?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button class="linkbtn danger">Smazat</button></form>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php admin_footer();
