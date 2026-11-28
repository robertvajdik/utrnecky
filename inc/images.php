<?php
declare(strict_types=1);

const GALLERY_DIR = 'assets/uploads/gallery';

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
function gallery_add_upload(array $f, string $caption_cs = '', string $caption_en = '')
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return 'soubor se nepodařilo nahrát (příliš velký?)';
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
        return 'není to obrázek JPG, PNG ani WebP';
    }
    $dir = ROOT . '/' . GALLERY_DIR;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = date('Ymd') . '-' . bin2hex(random_bytes(5));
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
        'sort' => $sort, 'created_at' => date('Y-m-d H:i:s'),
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

function gallery_photos(int $limit = 0): array
{
    return q_all('SELECT * FROM gallery ORDER BY sort, id' . ($limit ? ' LIMIT ' . $limit : ''));
}
