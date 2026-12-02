<?php
declare(strict_types=1);

const LANGS = ['cs', 'en'];
const EVENT_CATEGORIES = ['christmas', 'tasting', 'party', 'other'];
const INQUIRY_TYPES = ['christmas', 'corporate', 'birthday', 'family', 'other'];
const STATUSES = ['new', 'confirmed', 'cancelled'];
const ALLERGENS = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14];

/** Config value; contact details and open days can be overridden in admin → Nastavení. */
function cfg(string $key)
{
    if (in_array($key, ['address', 'contact_name', 'phone', 'whatsapp', 'email', 'map_query'], true)) {
        $v = setting($key);
        if (is_string($v) && $v !== '') {
            return $v;
        }
    }
    if ($key === 'open_days') {
        return array_keys(array_filter(opening_hours(), fn($d) => $d['open']));
    }
    return $GLOBALS['config'][$key] ?? null;
}

/* ---------- admin settings (stored as JSON in meta table) ---------- */

function settings(bool $reload = false): array
{
    static $s = null;
    if ($s === null || $reload) {
        $s = json_decode(meta_get('settings') ?? '{}', true) ?: [];
    }
    return $s;
}

function setting(string $key, $default = null)
{
    return settings()[$key] ?? $default;
}

function save_settings(array $new): void
{
    meta_set('settings', json_encode(array_merge(settings(), $new), JSON_UNESCAPED_UNICODE));
    settings(true);
}

/** [1..7 => ['open' => bool, 'from' => 'HH:MM', 'to' => 'HH:MM']] (1 = Monday) */
function opening_hours(): array
{
    $hours = [];
    foreach (range(1, 7) as $d) {
        $hours[$d] = $d <= 4
            ? ['open' => true, 'from' => '10:30', 'to' => '16:00']   // po–čt
            : ['open' => true, 'from' => '13:00', 'to' => '22:00'];  // pá–ne
    }
    $saved = setting('hours');
    if (is_array($saved)) {
        foreach ($hours as $d => $_) {
            $x = $saved[$d] ?? $saved[(string) $d] ?? null;
            if (is_array($x)) {
                $hours[$d] = ['open' => !empty($x['open']), 'from' => (string) ($x['from'] ?? ''), 'to' => (string) ($x['to'] ?? '')];
            }
        }
    }
    return $hours;
}

/** Consecutive days with identical hours merged: [[label, time, isOpen], ...] */
function hours_lines(): array
{
    $lines = [];
    $group = null;
    foreach (opening_hours() as $d => $h) {
        $sig = $h['open'] ? $h['from'] . '-' . $h['to'] : 'closed';
        if ($group && $group['sig'] === $sig) {
            $group['to'] = $d;
            continue;
        }
        if ($group) $lines[] = $group;
        $group = ['sig' => $sig, 'from' => $d, 'to' => $d, 'h' => $h];
    }
    $lines[] = $group;
    return array_map(fn($g) => [
        t('day.' . $g['from']) . ($g['to'] !== $g['from'] ? ' – ' . t('day.' . $g['to']) : ''),
        $g['h']['open'] ? $g['h']['from'] . ' – ' . $g['h']['to'] : t('info.closed'),
        $g['h']['open'],
    ], $lines);
}

function hours_html(string $class = 'hours'): string
{
    $out = '<dl class="' . e($class) . '">';
    foreach (hours_lines() as [$days, $time, $open]) {
        $out .= '<div><dt>' . e($days) . '</dt><dd' . ($open ? '' : ' class="closed"') . '>' . e($time) . '</dd></div>';
    }
    $out .= '</dl>';
    $note = loc(settings(), 'hours_note');
    return $out . ($note !== '' ? '<p class="hours-note">' . e($note) . '</p>' : '');
}

/** Active temporary closure (holiday etc.) or null. ['until' => ?date, 'message' => string] */
function closure(?string $day = null): ?array
{
    $day ??= today();
    $s = settings();
    if (empty($s['closed_on'])) {
        return null;
    }
    $from = (string) ($s['closed_from'] ?? '');
    $to = (string) ($s['closed_to'] ?? '');
    if (($from !== '' && $day < $from) || ($to !== '' && $day > $to)) {
        return null;
    }
    return ['from' => $from, 'until' => $to, 'message' => loc($s, 'closed_msg')];
}

/** Upcoming closure that should be announced (active now or starting within 14 days). */
function closure_notice(): ?array
{
    $s = settings();
    if (empty($s['closed_on'])) {
        return null;
    }
    $to = (string) ($s['closed_to'] ?? '');
    if ($to !== '' && $to < today()) {
        return null;
    }
    $from = (string) ($s['closed_from'] ?? '');
    if ($from !== '' && $from > date('Y-m-d', strtotime('+14 days'))) {
        return null;
    }
    return ['from' => $from, 'until' => $to, 'message' => loc($s, 'closed_msg'), 'active' => closure() !== null];
}

function closure_text(array $c): string
{
    $d = fn($ymd) => date('j. n. Y', strtotime($ymd));
    if ($c['from'] !== '' && $c['until'] !== '') {
        $txt = t('closed.range', ['from' => $d($c['from']), 'to' => $d($c['until'])]);
    } elseif ($c['until'] !== '') {
        $txt = t('closed.until', ['to' => $d($c['until'])]);
    } elseif ($c['from'] !== '' && $c['from'] > today()) {
        $txt = t('closed.from', ['from' => $d($c['from'])]);
    } else {
        $txt = t('closed.now');
    }
    return $txt . ($c['message'] !== '' ? ' ' . $c['message'] : '');
}

function map_query(): string
{
    $q = (string) setting('map_query', '');
    if ($q !== '') {
        return $q;
    }
    $addr = (string) setting('address', '');
    return $addr !== '' ? $addr : (string) $GLOBALS['config']['map_query'];
}

/** Parse "49.07, 17.45" (or a Google Maps link with @lat,lng / !3dlat!4dlng) into ['lat'=>, 'lng'=>] */
function parse_geo(string $s): ?array
{
    if (preg_match('~!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)~', $s, $m)
        || preg_match('~@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)~', $s, $m)
        || preg_match('~^\s*(-?\d+(?:[.,]\d+)?)\s*[,;\s]\s*(-?\d+(?:[.,]\d+)?)\s*$~', $s, $m)) {
        $lat = (float) str_replace(',', '.', $m[1]);
        $lng = (float) str_replace(',', '.', $m[2]);
        if (abs($lat) <= 90 && abs($lng) <= 180) return ['lat' => $lat, 'lng' => $lng];
    }
    return null;
}

/** Exact entrance position: admin setting, else config.php, else null */
function map_geo(): ?array
{
    $g = parse_geo((string) setting('map_geo', ''));
    return $g ?: ($GLOBALS['config']['geo'] ?? null);
}

/** URL-encoded target for map embed/navigation: exact coordinates when configured, else the address */
function map_target(): string
{
    $geo = map_geo();
    if ($geo) return $geo['lat'] . ',' . $geo['lng'];
    return urlencode((string) cfg('address') ?: map_query());
}

/** Navigation link (desktop and mobile; Google Maps app opens it with route to the pin) */
function map_route_url(): string
{
    return 'https://www.google.com/maps/dir/?api=1&destination=' . map_target();
}

/** "Open in Google Maps" – the shared place link when configured, else a search for the target */
function map_place_url(): string
{
    $url = (string) setting('map_url', '') ?: (string) ($GLOBALS['config']['map_url'] ?? '');
    return $url !== '' ? $url : 'https://www.google.com/maps/search/?api=1&query=' . map_target();
}

/* ---------- reCAPTCHA v3 ---------- */

function recaptcha_site_key(): string
{
    return trim((string) setting('recaptcha_site', '')) !== '' && trim((string) setting('recaptcha_secret', '')) !== ''
        ? trim((string) setting('recaptcha_site')) : '';
}

/** Script + hidden field for a form; the form needs data-recaptcha="action". */
function recaptcha_tags(): string
{
    $key = recaptcha_site_key();
    if ($key === '') {
        return '';
    }
    return '<input type="hidden" name="g-recaptcha-response" value="">'
         . '<script src="https://www.google.com/recaptcha/api.js?render=' . e(urlencode($key)) . '&amp;hl=' . lang() . '" async defer></script>';
}

/** True when reCAPTCHA is disabled, or the token is valid with a human-like score. */
function recaptcha_ok(string $action): bool
{
    if (recaptcha_site_key() === '') {
        return true;
    }
    $token = $_POST['g-recaptcha-response'] ?? '';
    if (!is_string($token) || $token === '') {
        return false;
    }
    $payload = http_build_query(['secret' => trim((string) setting('recaptcha_secret')), 'response' => $token, 'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '']);
    $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8]);
    $res = curl_exec($ch);
    curl_close($ch);
    if (!is_string($res)) {
        return true; // Google unreachable – don't block real guests; CSRF + honeypot still apply
    }
    $r = json_decode($res, true);
    return !empty($r['success']) && ($r['action'] ?? '') === $action && (float) ($r['score'] ?? 0) >= (float) setting('recaptcha_score', 0.5);
}

/** Social icons (Instagram, Facebook) for links set in admin → Nastavení. */
function social_links(string $class = 'social'): string
{
    $icons = [
        'instagram' => ['Instagram', '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.6" r="1.1" class="fill"/></svg>'],
        'facebook'  => ['Facebook', '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/></svg>'],
    ];
    $out = '';
    foreach ($icons as $key => [$label, $svg]) {
        $url = (string) setting($key, '');
        if ($url !== '' && preg_match('~^https://~', $url)) {
            $out .= '<a href="' . e($url) . '" target="_blank" rel="noopener" aria-label="' . $label . '" title="' . $label . '">' . $svg . '</a>';
        }
    }
    return $out !== '' ? '<span class="social ' . e($class) . '">' . $out . '</span>' : '';
}

function ga_id(): string
{
    $id = (string) setting('ga_id', '');
    return preg_match('/^G-[A-Z0-9]{4,20}$/', $id) ? $id : '';
}

/* ---------- SEO: base URL, sitemap, robots ---------- */

function detected_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $host = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if (str_ends_with($dir, '/admin')) {
        $dir = substr($dir, 0, -6);
    }
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

function site_url(): string
{
    $u = rtrim((string) setting('site_url', ''), '/');
    return $u !== '' ? $u : detected_base_url();
}

/** "Svatomartinská degustace 2026" -> "svatomartinska-degustace-2026" */
function slugify(string $s): string
{
    $s = strtr(mb_strtolower(trim($s)), [
        'á' => 'a', 'ä' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'ě' => 'e', 'ë' => 'e', 'í' => 'i', 'ľ' => 'l', 'ĺ' => 'l',
        'ň' => 'n', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ř' => 'r', 'ŕ' => 'r', 'š' => 's', 'ť' => 't', 'ú' => 'u', 'ů' => 'u',
        'ü' => 'u', 'ý' => 'y', 'ž' => 'z', 'ß' => 'ss', '&' => '-a-',
    ]);
    $s = trim((string) preg_replace('~[^a-z0-9]+~', '-', $s), '-');
    return substr($s, 0, 80) ?: 'album';
}

function with_lang(string $url, string $l): string
{
    return $url . (str_contains($url, '?') ? '&' : '?') . 'lang=' . $l;
}

function build_sitemap(): string
{
    $base = site_url() . '/';
    $pages = [['', 'weekly', '1.0'], ['rezervace', 'weekly', '0.9'], ['menu', 'monthly', '0.9'],
              ['events', 'weekly', '0.8'], ['gdpr', 'yearly', '0.2']];
    if (private_enabled()) {
        $pages[] = ['private', 'monthly', '0.7'];
    }
    if (voucher_cfg()['enabled']) {
        $pages[] = ['poukazy', 'monthly', '0.7'];
    }
    if (q_val('SELECT COUNT(*) FROM gallery')) {
        $pages[] = ['galerie', 'monthly', '0.6'];
    }
    foreach (q_all('SELECT id FROM events WHERE published = 1 AND date >= ? ORDER BY date', [today()]) as $ev) {
        $pages[] = ['event?id=' . $ev['id'], 'weekly', '0.6'];
    }
    $x = fn(string $s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
         . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
    foreach ($pages as [$path, $freq, $prio]) {
        foreach (LANGS as $l) {
            $xml .= "  <url>\n    <loc>" . $x(with_lang($base . $path, $l)) . "</loc>\n";
            foreach (LANGS as $alt) {
                $xml .= '    <xhtml:link rel="alternate" hreflang="' . $alt . '" href="' . $x(with_lang($base . $path, $alt)) . '"/>' . "\n";
            }
            $xml .= "    <changefreq>$freq</changefreq>\n    <priority>$prio</priority>\n  </url>\n";
        }
    }
    return $xml . "</urlset>\n";
}

/** Writes sitemap.xml (+ robots.txt unless it was edited by hand). Returns false when the web root is not writable. */
function write_sitemap(): bool
{
    $ok = @file_put_contents(ROOT . '/sitemap.xml', build_sitemap(), LOCK_EX) !== false;
    $robots = ROOT . '/robots.txt';
    if (!is_file($robots) || str_contains((string) file_get_contents($robots), '# generated')) {
        @file_put_contents($robots, seo_noindex()
            ? "# generated by U Trnečky admin – web je skrytý před vyhledávači\nUser-agent: *\nDisallow: /\n"
            : "# generated by U Trnečky admin\nUser-agent: *\nDisallow: /admin/\nDisallow: /install/\n\nSitemap: " . site_url() . "/sitemap.xml\n");
    }
    if ($ok) {
        save_settings(['sitemap_at' => date('Y-m-d H:i:s')]);
    }
    return $ok;
}

function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------- language ---------- */

function lang(): string
{
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }
    if (isset($_GET['lang']) && in_array($_GET['lang'], LANGS, true)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
    if (empty($_SESSION['lang'])) {
        $accept = strtolower($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
        $_SESSION['lang'] = ($accept !== '' && !str_starts_with($accept, 'cs') && !str_starts_with($accept, 'sk')) ? 'en' : 'cs';
    }
    return $lang = $_SESSION['lang'];
}

function t(string $key, array $vars = []): string
{
    return t_lang(lang(), $key, $vars);
}

/** Translation in a given language (e-mails sent from admin in the guest's language). */
function t_lang(string $l, string $key, array $vars = []): string
{
    static $dict = [];
    $l = in_array($l, LANGS, true) ? $l : 'cs';
    $dict[$l] ??= require ROOT . "/inc/lang/$l.php";
    $s = $dict[$l][$key] ?? $key;
    foreach ($vars as $k => $v) {
        $s = str_replace('{' . $k . '}', (string) $v, $s);
    }
    return $s;
}

/** Localised DB field: falls back to Czech when the English text is empty. */
function loc(array $row, string $field): string
{
    $v = (string) ($row[$field . '_' . lang()] ?? '');
    return $v !== '' ? $v : (string) ($row[$field . '_cs'] ?? '');
}

function lang_url(string $l): string
{
    $q = $_GET;
    $q['lang'] = $l;
    return '?' . http_build_query($q);
}

/* ---------- formatting ---------- */

function fmt_date(string $ymd, bool $withYear = true): string
{
    $ts = strtotime($ymd);
    if (lang() === 'en') {
        return date($withYear ? 'l, j F Y' : 'l, j F', $ts);
    }
    $days = ['neděle', 'pondělí', 'úterý', 'středa', 'čtvrtek', 'pátek', 'sobota'];
    $months = ['ledna', 'února', 'března', 'dubna', 'května', 'června', 'července', 'srpna', 'září', 'října', 'listopadu', 'prosince'];
    return $days[(int) date('w', $ts)] . ' ' . date('j', $ts) . '. ' . $months[(int) date('n', $ts) - 1] . ($withYear ? ' ' . date('Y', $ts) : '');
}

function fmt_month_short(string $ymd): string
{
    $ts = strtotime($ymd);
    if (lang() === 'en') {
        return date('M', $ts);
    }
    return ['led', 'úno', 'bře', 'dub', 'kvě', 'čvn', 'čvc', 'srp', 'zář', 'říj', 'lis', 'pro'][(int) date('n', $ts) - 1];
}

function fmt_weekday(string $ymd): string
{
    $ts = strtotime($ymd);
    if (lang() === 'en') {
        return date('l', $ts);
    }
    return ['Neděle', 'Pondělí', 'Úterý', 'Středa', 'Čtvrtek', 'Pátek', 'Sobota'][(int) date('w', $ts)];
}

function fmt_price(int $p): string
{
    return number_format($p, 0, ',', ' ') . ' Kč';
}

function fmt_time_range(array $ev): string
{
    return trim($ev['time_from'] . ($ev['time_to'] !== '' ? ' – ' . $ev['time_to'] : ''));
}

/* ---------- security & flow ---------- */

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf']) && is_string($_POST['csrf']) && hash_equals(csrf_token(), $_POST['csrf']);
}

function post(string $key, int $max = 2000): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Request sent by our fetch/XHR code (gallery uploader). */
function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** php.ini size ("8M") -> bytes. */
function ini_bytes(string $key): int
{
    $v = trim((string) ini_get($key));
    $n = (int) $v;
    return match (strtolower(substr($v, -1))) { 'g' => $n << 30, 'm' => $n << 20, 'k' => $n << 10, default => $n };
}

function ini_size_label(string $key): string
{
    $b = ini_bytes($key);
    return $b > 0 ? round($b / 1048576, 1) . ' MB' : 'neomezeno';
}

function redirect(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

/** Is the Private events page (/private) switched on? (admin → Nastavení → Soukromé akce) */
function private_enabled(): bool
{
    return (bool) setting('private_enabled', false);
}

function not_found(): never
{
    http_response_code(404);
    $title = t('notfound.title');
    require ROOT . '/inc/header.php';
    echo '<section class="section"><div class="wrap narrow center"><h1 class="h2">' . e(t('notfound.title')) . '</h1><p>' . e(t('notfound.text')) . '</p><p><a class="btn" href="./">' . e(t('nav.home')) . '</a></p></div></section>';
    require ROOT . '/inc/footer.php';
    exit;
}

/* ---------- domain ---------- */

/**
 * Today's Bernard temperature in °C, or null when hidden (admin → Nastavení).
 * Admin can set today's value on the dashboard; otherwise random in the min–max range
 * (default 6–7 °C), but the same all day (seeded by the date).
 */
function beer_value(): ?float
{
    if (!setting('beer_show', true)) {
        return null;
    }
    $fixed = setting('beer_today');
    if (is_array($fixed) && ($fixed['date'] ?? '') === today() && is_numeric($fixed['t'] ?? null)) {
        return round((float) $fixed['t'], 1);
    }
    $min = (float) setting('beer_min', 6);
    $max = max($min, (float) setting('beer_max', 7));
    $steps = (int) round(($max - $min) * 10);
    return round($min + (crc32('bernard-' . today()) % ($steps + 1)) / 10, 1);
}

/** Formatted temperature without unit ("6,6"), or '' when hidden. */
function beer_temp(?string $lang = null): string
{
    $t = beer_value();
    return $t === null ? '' : number_format($t, 1, ($lang ?? lang()) === 'cs' ? ',' : '.', '');
}

function today(): string
{
    return date('Y-m-d');
}

function upcoming_events(int $limit = 0): array
{
    $sql = 'SELECT e.*, COALESCE((SELECT SUM(guests) FROM reservations r WHERE r.event_id = e.id AND r.status <> \'cancelled\'), 0) AS booked
            FROM events e WHERE e.published = 1 AND e.date >= ? ORDER BY e.date, e.time_from';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit;
    }
    return q_all($sql, [today()]);
}

function event_booked(int $eventId): int
{
    return (int) q_val("SELECT COALESCE(SUM(guests), 0) FROM reservations WHERE event_id = ? AND status <> 'cancelled'", [$eventId]);
}

function seats_left(array $ev): int
{
    return max(0, (int) $ev['capacity'] - (int) ($ev['booked'] ?? event_booked((int) $ev['id'])));
}

/** Normalise "1, 3,7" -> "1,3,7" keeping only valid allergen numbers. */
function clean_allergens(string $s): string
{
    $nums = array_unique(array_filter(array_map('intval', preg_split('/[^0-9]+/', $s)), fn($n) => $n >= 1 && $n <= 14));
    sort($nums);
    return implode(',', $nums);
}

/* ---------- mail ---------- */

function send_mail(string $to, string $subject, string $body, ?string $replyTo = null): bool
{
    $from = (string) cfg('mail_from');
    if ($from === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        mail_log($from === '' ? 'není nastaven odesílatel (mail_from v config.php)' : 'neplatný e-mail příjemce');
        return false;
    }
    // replies go to the guest (admin notifications) or to the venue mailbox (guest confirmations)
    $replyTo = $replyTo ?: ((string) cfg('mail_reply_to') ?: null);
    if (!empty(cfg('smtp')['host'])) {
        if (smtp_send($to, $subject, $body, $from, (string) cfg('site_name'), $replyTo)) {
            return true;
        }
        // SMTP server unreachable from this web server (blocked port / no route): try the hosting's own mail()
        if (!str_starts_with((string) ($GLOBALS['smtp_error'] ?? ''), 'připojení')) {
            return false; // login or recipient rejected – mail() would not help
        }
        mail_log('zkouším náhradní odeslání přes PHP mail()');
    }
    $headers = [
        'From: ' . mb_encode_mimeheader(cfg('site_name')) . " <$from>",
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = "Reply-To: $replyTo";
    }
    // -f sets the envelope sender (better delivery / SPF on most hosts)
    $ok = @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $body, implode("\r\n", $headers), '-f' . $from);
    if (!$ok) {
        mail_log('PHP mail() selhalo (' . $subject . ')');
    }
    return $ok;
}

/** Short log of failed e-mails in data/mail.log (no message content, no passwords) – shown in admin → Nastavení. */
function mail_log(string $msg): void
{
    @file_put_contents(ROOT . '/data/mail.log', date('Y-m-d H:i:s') . ' ' . preg_replace('/\s+/', ' ', $msg) . "\n", FILE_APPEND | LOCK_EX);
}

const NOTIFY_TYPES = ['table' => 'Rezervace stolu', 'event' => 'Rezervace na akci', 'inquiry' => 'Poptávka soukromé akce', 'voucher' => 'Objednávka dárkového poukazu'];

/** E-mails of admins who want notifications (admin → Správci); falls back to notify_email in config.php. */
function admin_emails(): array
{
    $list = array_column(q_all('SELECT email FROM admins WHERE notify = 1 ORDER BY id'), 'email');
    if (!$list && cfg('notify_email')) {
        $list = [(string) cfg('notify_email')];
    }
    return array_values(array_unique($list));
}

/** Send a notification to every admin (each gets their own e-mail). Returns how many were sent. */
function notify_admins(string $type, string $subject, string $body, ?string $replyTo = null, string $adminPath = ''): int
{
    $types = setting('notify_types');
    // a type added after the settings were last saved stays on until the admin turns it off
    $known = (array) setting('notify_known', ['table', 'event', 'inquiry']);
    if (is_array($types) && in_array($type, $known, true) && !in_array($type, $types, true)) {
        return 0;
    }
    if ($adminPath !== '') {
        $body .= "\n--\nOtevřít v administraci: " . site_url() . '/admin/' . $adminPath . "\n";
    }
    $sent = 0;
    foreach (admin_emails() as $to) {
        $sent += send_mail($to, '[' . cfg('site_name') . '] ' . $subject, $body, $replyTo) ? 1 : 0;
    }
    return $sent;
}

/**
 * E-mail / phone link hidden from spam bots: the real value is stored reversed + base64
 * and decoded by assets/js/main.js. Without JavaScript a readable fallback is shown.
 */
function protected_contact(string $type, string $class = ''): string
{
    $v = trim((string) cfg($type));
    if ($v === '') {
        return '';
    }
    if ($type === 'whatsapp') {
        // click-to-chat link; the number stays encoded in the page like phone / e-mail
        $href = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $v);
        return '<a class="protected wa-link ' . e($class) . '" href="#" target="_blank" rel="nofollow noopener" data-x="' . base64_encode(strrev($href))
             . '" data-y="' . base64_encode(strrev('WhatsApp')) . '">WhatsApp</a>';
    }
    $href = $type === 'email' ? 'mailto:' . $v : 'tel:' . preg_replace('/[^+0-9]/', '', $v);
    if ($type === 'email') {
        $fallback = lang() === 'en' ? str_replace(['@', '.'], [' (at) ', ' (dot) '], $v) : str_replace(['@', '.'], [' (zavináč) ', ' (tečka) '], $v);
        $fallback = e($fallback);
    } else {
        $fallback = implode('', array_map(fn($c) => '&#' . mb_ord($c) . ';', mb_str_split($v)));
    }
    return '<a class="protected ' . e($class) . '" href="#" rel="nofollow" data-x="' . base64_encode(strrev($href)) . '" data-y="' . base64_encode(strrev($v)) . '">' . $fallback . '</a>';
}

/**
 * Address as schema.org PostalAddress, rendered like address_html().
 * $syntax 'rdfa' (inside an element with vocab="https://schema.org/") or 'microdata' (inside an itemscope).
 */
function address_structured(string $syntax = 'rdfa'): string
{
    $md = $syntax === 'microdata';
    $p = fn(string $name) => $md ? 'itemprop="' . $name . '"' : 'property="' . $name . '"';
    $parts = array_map('trim', explode(',', (string) cfg('address'), 2));
    $html = '<span ' . $p('streetAddress') . '>' . e($parts[0]) . '</span>';
    if (isset($parts[1])) {
        $html .= '<br>';
        if (preg_match('/^(\d{3}\s?\d{2})\s+(.+)$/u', $parts[1], $m)) {
            $html .= '<span ' . $p('postalCode') . '>' . e($m[1]) . '</span> <span ' . $p('addressLocality') . '>' . e($m[2]) . '</span>';
        } else {
            $html .= '<span ' . $p('addressLocality') . '>' . e($parts[1]) . '</span>';
        }
    }
    $scope = $md ? 'itemprop="address" itemscope itemtype="https://schema.org/PostalAddress"' : 'property="address" typeof="PostalAddress"';
    return '<span ' . $scope . '>' . $html . '<meta ' . $p('addressCountry') . ' content="CZ"></span>';
}

/** Address on two lines: "Jindřicha Pruchy 76<br>686 01 Uherské Hradiště" (split at the first comma). */
function address_html(): string
{
    return implode('<br>', array_map(fn($p) => e(trim($p)), explode(',', (string) cfg('address'), 2)));
}
