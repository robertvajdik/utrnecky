<?php
require __DIR__ . '/_init.php';
require_admin();

/** ?event= filter: '' = all, 'shop' = pinned Vinotéka album, 'none' = general (no event), number = one event */
$filterRaw = (string) ($_GET['event'] ?? '');
$filter = match ($filterRaw) { 'shop' => GALLERY_SHOP, 'none' => 0, default => (int) $filterRaw ?: null };
$filterParam = fn(?int $f) => $f === null ? '' : ($f === GALLERY_SHOP ? 'shop' : ($f ?: 'none'));
$self = 'gallery' . ($filter !== null ? '?event=' . $filterParam($filter) : '');

/** Posted album select: 'shop' = pinned Vinotéka album, event id, '' = general. */
$postedShop = fn(): bool => ($_POST['event_id'] ?? '') === 'shop';
$postedEvent = function (): ?int {
    $ev = (int) ($_POST['event_id'] ?? 0);
    return $ev > 0 && q_val('SELECT COUNT(*) FROM events WHERE id = ?', [$ev]) ? $ev : null;
};

/**
 * "+ Nová akce": create a (past) event from the typed name + date, or reuse the one with the same
 * name and date (so several upload requests don't create duplicates). Returns the id or an error.
 */
$newEvent = function () {
    $title = post('new_title_cs', 200);
    $date = post('new_date', 10);
    if ($title === '') {
        return 'Zadejte prosím název akce.';
    }
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        return 'Zadejte prosím datum akce.';
    }
    if ($date > today()) {
        return 'Fotky lze přidat jen k akci, která už proběhla. Plánovanou akci založte v sekci Akce.';
    }
    $id = (int) q_val('SELECT id FROM events WHERE title_cs = ? AND date = ?', [$title, $date]);
    if (!$id) {
        // capacity 0 = no online booking; the event only serves as a photo album (editable in Akce)
        $id = db_insert('events', [
            'title_cs' => $title, 'title_en' => post('new_title_en', 200), 'desc_cs' => '', 'desc_en' => '',
            'category' => 'other', 'date' => $date, 'time_from' => '', 'time_to' => '',
            'capacity' => 0, 'price' => '', 'published' => 1, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        write_sitemap();
    }
    return $id;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'create_event' || ($_POST['event_id'] ?? '') === 'new') {
        $res = $newEvent();
        if (!is_int($res)) {
            if (is_ajax()) json_out(['ok' => false, 'error' => $res]);
            flash('error', $res);
            redirect($self);
        }
        if ($action === 'create_event') {
            json_out(['ok' => true, 'id' => $res, 'label' => fmt_date(post('new_date', 10)) . ' – ' . post('new_title_cs', 200)]);
        }
        $_POST['event_id'] = (string) $res;
        $self = 'gallery?event=' . $res;
    }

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
                    post('caption_cs', 200), post('caption_en', 200), $postedEvent(), $postedShop()
                );
                is_int($res) ? $ok++ : $fail[] = "$name: $res";
            }
        }
        if (is_ajax()) {
            json_out($fail ? ['ok' => false, 'error' => preg_replace('~^.*?: ~', '', $fail[0])] : ['ok' => (bool) $ok, 'error' => $ok ? null : 'Žádný soubor.']);
        }
        if ($ok) flash('success', "Nahráno fotek: $ok.");
        foreach ($fail as $f) flash('error', $f);
        if (!$ok && !$fail) flash('error', 'Vyberte prosím alespoň jednu fotku.');
    } elseif ($action === 'save') {
        $shop = $postedShop();
        q('UPDATE gallery SET caption_cs = ?, caption_en = ?, event_id = ?, shop = ? WHERE id = ?',
            [post('caption_cs', 200), post('caption_en', 200), $shop ? null : $postedEvent(), $shop ? 1 : 0, $id]);
        flash('success', 'Uloženo.');
    } elseif ($action === 'move') {
        // renumber everything, then swap with the neighbour above / below in the current (filtered) view
        $sorts = [];
        foreach (gallery_photos() as $i => $r) {
            $sorts[(int) $r['id']] = ($i + 1) * 10;
            q('UPDATE gallery SET sort = ? WHERE id = ?', [$sorts[(int) $r['id']], $r['id']]);
        }
        $ids = array_map('intval', array_column(gallery_photos(0, $filter), 'id'));
        $pos = array_search($id, $ids, true);
        $to = $pos === false ? false : $pos + (($_POST['dir'] ?? '') === 'up' ? -1 : 1);
        if ($pos !== false && isset($ids[$to])) {
            $other = $ids[$to];
            q('UPDATE gallery SET sort = ? WHERE id = ?', [$sorts[$other], $id]);
            q('UPDATE gallery SET sort = ? WHERE id = ?', [$sorts[$id], $other]);
        }
    } elseif ($action === 'delete') {
        gallery_delete($id);
        flash('success', 'Fotka smazána.');
    }
    redirect($self . ($action === 'move' || $action === 'save' ? '#g' . $id : ''));
}

$photos = gallery_photos(0, $filter);
$allCount = (int) q_val('SELECT COUNT(*) FROM gallery');
$noneCount = (int) q_val('SELECT COUNT(*) FROM gallery WHERE event_id IS NULL AND shop = 0');
$shopCount = (int) q_val('SELECT COUNT(*) FROM gallery WHERE shop = 1');
$withPhotos = gallery_events(false);
// events to pick from: last 2 years + upcoming, newest first
$events = q_all('SELECT id, title_cs, date, published FROM events WHERE date >= ? ORDER BY date DESC, id DESC', [date('Y-m-d', strtotime('-2 years'))]);
/** $selected: event id, GALLERY_SHOP or null (general) */
$eventOptions = function (?int $selected, string $emptyLabel) use ($events): string {
    $h = '<option value="shop"' . ($selected === GALLERY_SHOP ? ' selected' : '') . '>★ Vinotéka – fotky podniku (stálé album nahoře)</option>'
        . '<option value=""' . ($selected === null ? ' selected' : '') . '>' . e($emptyLabel) . '</option>';
    $today = today();
    $group = null;
    foreach ($events as $ev) {
        $g = $ev['date'] >= $today ? 'Plánované akce' : 'Proběhlé akce';
        if ($g !== $group) {
            $h .= ($group ? '</optgroup>' : '') . '<optgroup label="' . $g . '">';
            $group = $g;
        }
        $h .= '<option value="' . (int) $ev['id'] . '"' . ((int) $ev['id'] === $selected ? ' selected' : '') . '>'
            . e(fmt_date($ev['date']) . ' – ' . $ev['title_cs']) . ((int) $ev['published'] ? '' : ' (skrytá)') . '</option>';
    }
    return $h . ($group ? '</optgroup>' : '');
};
$maxUploads = (int) ini_get('max_file_uploads');

admin_header('Fotogalerie', 'gallery');
?>
<div class="adm-head">
  <h1 class="adm-h1">Fotogalerie</h1>
  <a class="btn btn-outline" href="../galerie" target="_blank" rel="noopener">Náhled na webu ↗</a>
</div>

<form method="post" enctype="multipart/form-data" class="card form upload-card" id="gal-upload" action="<?= e($self) ?>">
  <?= csrf_field() ?><input type="hidden" name="action" value="upload">
  <h2 class="adm-h2">Přidat fotky</h2>
  <label class="dropzone">
    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required>
    <span><strong>Vyberte fotky</strong> nebo je sem přetáhněte<br><small class="muted">JPG, PNG nebo WebP · libovolný počet · velké fotky z mobilu se před odesláním samy zmenší</small></span>
  </label>
  <label class="field"><span>Album <small>Vinotéka = stálé album s fotkami podniku, na webu vždy nahoře; fotky z akce se zobrazí i u akce</small></span>
    <select name="event_id" id="up-event"><?= $eventOptions($filter ?: null, '— Další fotky (bez alba) —') ?><option value="new">+ Nová akce – zadat název…</option></select></label>
  <fieldset class="new-event" id="new-event">
    <legend>Nová akce <small class="muted">– vytvoří se jako proběhlá akce bez rezervací, upravit ji můžete v sekci Akce</small></legend>
    <div class="field-row field-row-3">
      <label class="field"><span>Název akce (CZ)</span><input name="new_title_cs" maxlength="200" placeholder="např. Svatomartinská degustace"></label>
      <label class="field"><span>Název (EN) <small>nepovinné</small></span><input name="new_title_en" maxlength="200"></label>
      <label class="field"><span>Datum</span><input name="new_date" type="date" max="<?= e(today()) ?>" value="<?= e(today()) ?>"></label>
    </div>
  </fieldset>
  <noscript><p class="muted">Bez JavaScriptu najednou max. <?= $maxUploads ?> fotek, celkem do <?= e(ini_size_label('post_max_size')) ?>.</p></noscript>
  <ul class="up-list" hidden></ul>
  <p class="up-summary muted" hidden></p>
  <div class="field-row">
    <label class="field"><span>Popisek (CZ) <small>nepovinné, pro všechny nahrávané</small></span><input name="caption_cs" maxlength="200"></label>
    <label class="field"><span>Popisek (EN)</span><input name="caption_en" maxlength="200"></label>
  </div>
  <div class="form-actions"><button class="btn">Nahrát fotky</button></div>
</form>

<?php if ($allCount): ?>
<nav class="gal-filter" aria-label="Filtr fotek">
  <a href="gallery"<?= $filter === null ? ' aria-current="page"' : '' ?>>Vše <span><?= $allCount ?></span></a>
  <a href="gallery?event=shop" class="is-pinned"<?= $filter === GALLERY_SHOP ? ' aria-current="page"' : '' ?>>★ Vinotéka <span><?= $shopCount ?></span></a>
  <a href="gallery?event=none"<?= $filter === 0 ? ' aria-current="page"' : '' ?>>Další fotky <span><?= $noneCount ?></span></a>
  <?php foreach ($withPhotos as $ev): ?>
    <a href="gallery?event=<?= (int) $ev['id'] ?>"<?= $filter === (int) $ev['id'] ? ' aria-current="page"' : '' ?>><?= e(fmt_date($ev['date']) . ' · ' . $ev['title_cs']) ?> <span><?= (int) $ev['photos'] ?></span></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>

<?php if (!$photos): ?>
  <div class="card"><p class="muted"><?= $allCount ? 'V tomto výběru nejsou žádné fotky.' : 'Galerie je zatím prázdná. Stránka Fotogalerie se na webu zobrazí v menu, jakmile nahrajete první fotku.' ?></p></div>
<?php else: ?>
<div class="gal-admin">
  <?php foreach ($photos as $i => $p): ?>
    <article class="card gal-item<?= (int) ($p['shop'] ?? 0) ? ' is-shop' : '' ?>" id="g<?= (int) $p['id'] ?>">
      <a href="../<?= e($p['file']) ?>" target="_blank" rel="noopener"><img src="../<?= e($p['thumb']) ?>" alt="" loading="lazy"></a>
      <form method="post" class="gal-caption" action="<?= e($self) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
        <input name="caption_cs" value="<?= e($p['caption_cs']) ?>" placeholder="Popisek CZ" aria-label="Popisek CZ">
        <input name="caption_en" value="<?= e($p['caption_en']) ?>" placeholder="Popisek EN" aria-label="Popisek EN">
        <select name="event_id" aria-label="Akce"><?= $eventOptions((int) ($p['shop'] ?? 0) ? GALLERY_SHOP : ($p['event_id'] !== null ? (int) $p['event_id'] : null), '— Další fotky —') ?></select>
        <button class="btn btn-sm btn-outline">Uložit</button>
      </form>
      <div class="gal-actions">
        <form method="post" class="inline" action="<?= e($self) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="dir" value="up"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button class="linkbtn" title="Posunout dopředu"<?= $i === 0 ? ' disabled' : '' ?>>← Dopředu</button></form>
        <form method="post" class="inline" action="<?= e($self) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="dir" value="down"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button class="linkbtn" title="Posunout dozadu"<?= $i === count($photos) - 1 ? ' disabled' : '' ?>>Dozadu →</button></form>
        <form method="post" class="inline" action="<?= e($self) ?>" data-confirm="Smazat fotku?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button class="linkbtn danger">Smazat</button></form>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<script src="../assets/js/gallery-upload.js?v=3" defer></script>
<?php admin_footer();
