<?php
declare(strict_types=1);

require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/xlsx.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

/** Logged-in admin account (re-checked on every request, so a deleted admin is logged out). */
function current_admin(): ?array
{
    static $me = false;
    if ($me === false) {
        $id = (int) ($_SESSION['admin_id'] ?? 0);
        $me = $id ? q_one('SELECT id, name, email, notify FROM admins WHERE id = ?', [$id]) : null;
    }
    return $me;
}

function is_admin(): bool
{
    return current_admin() !== null;
}

function login_admin(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $id;
    q('UPDATE admins SET last_login = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
}

function require_admin(): void
{
    if (!is_admin()) {
        redirect('./');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $msg = 'Odesílaná data jsou příliš velká (limit serveru ' . ini_size_label('post_max_size') . '). Nahrajte prosím méně fotek najednou.';
        if (is_ajax()) json_out(['ok' => false, 'error' => $msg], 413);
        flash('error', $msg);
        redirect($_SERVER['REQUEST_URI']);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid()) {
        if (is_ajax()) json_out(['ok' => false, 'error' => 'Platnost formuláře vypršela – obnovte prosím stránku.'], 403);
        flash('error', 'Platnost formuláře vypršela, zkuste to prosím znovu.');
        redirect($_SERVER['REQUEST_URI']);
    }
}

function status_label(string $s): string
{
    return ['new' => 'Nová', 'confirmed' => 'Potvrzená', 'cancelled' => 'Zrušená'][$s] ?? $s;
}

function cz_date(string $ymd): string
{
    return date('j. n. Y', strtotime($ymd));
}

function admin_header(string $title, string $active = ''): void
{
    $newInq = is_admin() ? (int) q_val("SELECT COUNT(*) FROM inquiries WHERE status = 'new'") : 0;
    $newRes = is_admin() ? (int) q_val("SELECT COUNT(*) FROM reservations WHERE status = 'new'") : 0;
    $newVou = is_admin() ? (int) q_val("SELECT COUNT(*) FROM vouchers WHERE status IN ('new', 'paid')") : 0;
    $newTab = is_admin() ? (int) q_val("SELECT COUNT(*) FROM table_bookings WHERE status = 'new' AND date >= ?", [today()]) : 0;
    $nav = [
        'dashboard' => ['./', 'Přehled', 0],
        'tables'    => ['tables', 'Rezervace stolů', $newTab],
        'events'    => ['events', 'Akce a rezervace', $newRes],
        'inquiries' => ['inquiries', 'Poptávky', $newInq],
        'vouchers'  => ['vouchers', 'Dárkové poukazy', $newVou],
        'drinks'    => ['menu', 'Nápojový lístek', 0],
        'gallery'   => ['gallery', 'Fotogalerie', 0],
        'users'     => ['users', 'Správci', 0],
        'seo'       => ['seo', 'SEO', 0],
        'gdpr'      => ['gdpr', 'GDPR', 0],
        'settings'  => ['settings', 'Nastavení', closure() ? '!' : 0],
    ];
    ?>
<!doctype html>
<html lang="cs">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · Administrace U Trnečky</title>
  <link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=Great+Vibes&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css?v=37">
  <link rel="stylesheet" href="../assets/css/admin.css?v=11">
</head>
<body class="admin">
<?php if (is_admin()): ?>
<div class="adm-topbar">
  <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav"><span class="nav-toggle-bar"></span><span class="sr-only">Menu</span></button>
  <span class="brand-script">U Trnečky</span>
</div>
<aside class="adm-side nav" id="site-nav">
  <button class="nav-close" type="button" aria-label="Zavřít menu">×</button>
  <a class="adm-brand" href="./"><span class="brand-script">U Trnečky</span><span class="brand-sub">Administrace</span></a>
  <nav class="adm-nav">
    <?php foreach ($nav as $k => [$href, $label, $badge]): ?>
      <a href="<?= e($href) ?>"<?= $active === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($badge): ?><span class="badge"><?= $badge ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="adm-side-foot">
    <span class="adm-me">Přihlášen: <strong><?= e(current_admin()['name']) ?></strong></span>
    <a href="../" target="_blank" rel="noopener">Zobrazit web ↗</a>
    <form method="post" action="logout"><?= csrf_field() ?><button class="linkbtn" type="submit">Odhlásit</button></form>
  </div>
</aside>
<div class="nav-overlay" hidden></div>
<?php endif; ?>
<main class="adm-main<?= is_admin() ? '' : ' adm-center' ?>">
  <?php foreach (flashes() as [$type, $msg]): ?>
    <div class="alert alert-<?= e($type) ?>" role="status"><?= e($msg) ?></div>
  <?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    echo "</main>\n<script src=\"../assets/js/main.js?v=13\" defer></script>\n</body>\n</html>";
}
