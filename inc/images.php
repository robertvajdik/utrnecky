<?php
declare(strict_types=1);

const GALLERY_DIR = 'assets/uploads/gallery';
/** gallery_photos() filter value for the pinned "Vinotéka" album (photos of the place; DB column `shop`) */
const GALLERY_SHOP = -1;

/**
 * Save an uploaded image resized to max $max px on the longer side (keeps format; JPEG/PNG/WebP).
 * Fixes phone-photo rotation from EXIF. Without the GD extension the original is copied as-is.
 * Returns [width, height] or null on failure.
 */
function image_save_resized(string $src, string $dst, int $type, int $max): ?array
{
    if (!function_exists('imagecreatefromstring')) {
        $info = @getimagesize($src);
        return copy($src, $dst) && $info ? [$info[0], $info[1]] : null;
    }
    $im = @imagecreatefromstring((string) file_get_contents($src));
    if (!$im) {
        return null;
    }
    if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (int) (@exif_read_data($src)['Orientation'] ?? 1);
        $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($rot) {
            $im = imagerotate($im, $rot, 0);
        }
    }
    $w = imagesx($im);
    $h = imagesy($im);
    $scale = min(1, $max / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $out = imagecreatetruecolor($nw, $nh);
    if ($type !== IMAGETYPE_JPEG) {
        imagealphablending($out, false);
        imagesavealpha($out, true);
    }
    imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $ok = match ($type) {
        IMAGETYPE_PNG  => imagepng($out, $dst, 7),
        IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($out, $dst, 82) : imagejpeg($out, $dst, 84),
        default        => imagejpeg($out, $dst, 84),
    };
    imagedestroy($im);
    imagedestroy($out);
    return $ok ? [$nw, $nh] : null;
}

/** Store one uploaded gallery photo; returns the new gallery row id or an error message. */
function gallery_add_upload(array $f, string $caption_cs = '', string $caption_en = '', ?int $eventId = null, bool $shop = false)
{
    $err = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err !== UPLOAD_ERR_OK) {
        return match ($err) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'soubor je větší než limit serveru (' . ini_size_label('upload_max_filesize') . ')',
            UPLOAD_ERR_PARTIAL => 'nahrávání se přerušilo, zkuste to znovu',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'chyba serveru při ukládání souboru',
            default => 'soubor se nepodařilo nahrát',
        };
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return 'neplatný soubor';
    }
    if ($f['size'] > 15 * 1024 * 1024) {
        return 'soubor je větší než 15 MB';
    }
    $info = @getimagesize($f['tmp_name']);
    $ext = $info ? ([IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null) : null;
    if (!$ext) {
        return 'není to obrázek JPG, PNG ani WebP (fotky z iPhonu ve formátu HEIC převeďte na JPG)';
    }
    // a 12–50 Mpx phone photo needs ~4–5 bytes per pixel in GD
    if (ini_bytes('memory_limit') > 0 && ini_bytes('memory_limit') < 512 << 20) {
        @ini_set('memory_limit', '512M');
    }
    $dir = ROOT . '/' . GALLERY_DIR;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = date('Ymd') . '-' . bin2hex(random_bytes(5));
    if (!is_writable($dir)) {
        return 'složka pro fotky není zapisovatelná (' . GALLERY_DIR . ')';
    }
    $big = "$name.$ext";
    $thumb = "$name-t.$ext";
    $size = image_save_resized($f['tmp_name'], "$dir/$big", $info[2], 1800);
    $tsize = $size ? image_save_resized($f['tmp_name'], "$dir/$thumb", $info[2], 640) : null;
    if (!$size || !$tsize) {
        @unlink("$dir/$big");
        @unlink("$dir/$thumb");
        return 'obrázek se nepodařilo zpracovat';
    }
    $sort = (int) q_val('SELECT COALESCE(MAX(sort), 0) + 10 FROM gallery');
    return db_insert('gallery', [
        'file' => GALLERY_DIR . "/$big", 'thumb' => GALLERY_DIR . "/$thumb", 'width' => $size[0], 'height' => $size[1],
        'caption_cs' => mb_substr($caption_cs, 0, 200), 'caption_en' => mb_substr($caption_en, 0, 200),
        'sort' => $sort, 'created_at' => date('Y-m-d H:i:s'), 'event_id' => $shop ? null : ($eventId ?: null), 'shop' => $shop ? 1 : 0,
    ]);
}

function gallery_delete(int $id): void
{
    $r = q_one('SELECT * FROM gallery WHERE id = ?', [$id]);
    if (!$r) {
        return;
    }
    foreach (['file', 'thumb'] as $k) {
        if (preg_match('~^' . preg_quote(GALLERY_DIR, '~') . '/[a-z0-9-]+\.(jpg|png|webp)$~', $r[$k])) {
            @unlink(ROOT . '/' . $r[$k]);
        }
    }
    q('DELETE FROM gallery WHERE id = ?', [$id]);
}

/**
 * Gallery photos in admin order. $eventId: null = all, 0 = general photos (no event, not shop),
 * GALLERY_SHOP = the pinned "Vinotéka" album, >0 = one event.
 * Rows of published events carry ev_title_cs/ev_title_en/ev_date.
 */
function gallery_photos(int $limit = 0, ?int $eventId = null): array
{
    $where = '';
    $params = [];
    if ($eventId === GALLERY_SHOP) {
        $where = ' WHERE g.shop = 1';
    } elseif ($eventId === 0) {
        $where = ' WHERE g.event_id IS NULL AND g.shop = 0';
    } elseif ($eventId !== null) {
        $where = ' WHERE g.event_id = ?';
        $params[] = $eventId;
    }
    return q_all('SELECT g.*, e.title_cs AS ev_title_cs, e.title_en AS ev_title_en, e.date AS ev_date
        FROM gallery g LEFT JOIN events e ON e.id = g.event_id AND e.published = 1' . $where .
        ' ORDER BY g.sort, g.id' . ($limit ? ' LIMIT ' . $limit : ''), $params);
}

/** Events that have photos: [id, title_cs, title_en, date, published, photos], newest first. */
function gallery_events(bool $publishedOnly = true): array
{
    return q_all('SELECT e.id, e.title_cs, e.title_en, e.date, e.published, COUNT(g.id) AS photos
        FROM events e JOIN gallery g ON g.event_id = e.id' . ($publishedOnly ? ' WHERE e.published = 1' : '') . '
        GROUP BY e.id, e.title_cs, e.title_en, e.date, e.published ORDER BY e.date DESC, e.id DESC');
}

/** Short public link; ?lang=en only for English (Czech is the default). */
function gallery_link(string $query): string
{
    return site_url() . '/galerie?' . $query . (lang() === 'cs' ? '' : '&lang=' . lang());
}

/** Public link to one photo (opens it in the gallery; previews well on Facebook / WhatsApp). */
function gallery_share_url(int $photoId): string
{
    return gallery_link('foto=' . $photoId);
}

/**
 * Album slugs for events with photos: [event id => slug] from the Czech title ("svatomartinska-degustace").
 * The oldest album keeps the plain slug, later ones with the same name get "-2026", then the full date,
 * so a link that was already shared never changes.
 */
function gallery_event_slugs(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $map = [];
    $used = ['vinoteka' => true, 'dalsi-fotky' => true, 'prodejna' => true];
    $events = gallery_events();
    usort($events, fn($a, $b) => [$a['date'], $a['id']] <=> [$b['date'], $b['id']]);
    foreach ($events as $ev) {
        $base = slugify((string) $ev['title_cs']);
        foreach ([$base, $base . '-' . substr($ev['date'], 0, 4), $base . '-' . $ev['date'], $base . '-' . $ev['id']] as $slug) {
            if (!isset($used[$slug])) {
                break;
            }
        }
        $used[$slug] = true;
        $map[(int) $ev['id']] = $slug;
    }
    return $map;
}

/** Album slug: 'vinoteka' (pinned), 'dalsi-fotky' (general) or the event's slug for an event id. */
function gallery_album_slug(string $album): string
{
    return ctype_digit($album) ? (gallery_event_slugs()[(int) $album] ?? 'akce-' . $album) : $album;
}

/** Public link to one album, e.g. https://…/galerie?album=svatomartinska-degustace */
function gallery_album_url(string $album): string
{
    return gallery_link('album=' . rawurlencode(gallery_album_slug($album)));
}

/** "Share" button: native share sheet on phones, Facebook / WhatsApp / e-mail / copy link elsewhere. */
function share_button(string $url, string $title, string $class = ''): string
{
    return '<button type="button" class="share-btn ' . e($class) . '" data-share-url="' . e($url) . '" data-share-title="' . e($title) . '">'
        . '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>' . '<span>' . e(t('share.button')) . '</span></button>';
}

/** "1 fotka", "3 fotky", "7 fotek" / "1 photo", "7 photos" */
function photo_count(int $n): string
{
    $key = $n === 1 ? 'gal.count1' : ($n >= 2 && $n <= 4 ? 'gal.count2' : 'gal.count');
    return t($key, ['n' => $n]);
}

/** Caption shown on the web: own caption, else the event title. */
function gallery_caption(array $p): string
{
    $c = loc($p, 'caption');
    if ($c === '' && !empty($p['ev_date'])) {
        $c = loc(['title_cs' => $p['ev_title_cs'], 'title_en' => $p['ev_title_en']], 'title');
    }
    return $c;
}
