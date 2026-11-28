<?php
/**
 * One-time move of the website data from SQLite to MySQL / MariaDB.
 * 1) create an empty MySQL database at your hosting, 2) open this page, 3) fill in the access details,
 * 4) put the same details into config.php ('driver' => 'mysql'), 5) delete the install/ folder.
 */
require dirname(__DIR__) . '/inc/bootstrap.php';
require __DIR__ . '/copy.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$current = cfg('db');
$error = '';
$result = null;
$f = ['host' => 'localhost', 'port' => '', 'name' => '', 'user' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) {
        $f[$k] = post($k, 190);
    }
    $pass = (string) ($_POST['pass'] ?? '');
    if (!csrf_valid()) {
        $error = 'Platnost formuláře vypršela, zkuste to znovu.';
    } elseif (!hash_equals((string) cfg('admin_setup_key'), (string) ($_POST['setup_key'] ?? ''))) {
        sleep(2);
        $error = 'Neplatný instalační klíč (najdete jej v config.php jako admin_setup_key).';
    } elseif ($current['driver'] !== 'sqlite') {
        $error = 'Web už používá MySQL – není co přenášet.';
    } elseif ($f['name'] === '' || $f['user'] === '') {
        $error = 'Vyplňte název databáze a uživatele.';
    } else {
        try {
            $target = ['driver' => 'mysql', 'host' => $f['host'] ?: 'localhost', 'port' => $f['port'], 'name' => $f['name'], 'user' => $f['user'], 'pass' => $pass];
            $src = db();                       // current SQLite (brought up to the latest version first)
            $dst = db_connect($target);        // MySQL
            db_migrate($dst, 'mysql');         // create all tables
            $result = db_copy_all($src, $dst, 'mysql');
        } catch (Throwable $e) {
            $error = 'Chyba: ' . $e->getMessage();
        }
    }
}
$ok = $result && !array_filter($result, fn($c) => $c[0] !== $c[1]);
?>
<!doctype html>
<html lang="cs">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Přechod na MySQL · U Trnečky</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=23">
  <link rel="stylesheet" href="../assets/css/admin.css?v=6">
</head>
<body class="admin">
<main class="adm-main" style="max-width:760px;margin:0 auto">
  <h1 class="adm-h1">Přechod databáze na MySQL</h1>
  <p class="muted">Přenese všechna data webu (rezervace, akce, poptávky, nápojový lístek, galerii, správce a nastavení) ze SQLite do MySQL / MariaDB. Současná data zůstanou beze změny jako záloha.</p>

  <?php if (!$https): ?>
    <div class="alert alert-error">Stránka neběží přes HTTPS – heslo k databázi by šlo sítí nešifrovaně. Nejdřív obnovte SSL certifikát, nebo přenos spusťte z bezpečné sítě.</div>
  <?php endif; ?>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

  <?php if ($result): ?>
    <section class="card">
      <h2 class="adm-h2"><?= $ok ? '✅ Data přenesena' : '⚠️ Přenos dokončen s rozdíly' ?></h2>
      <table class="tbl">
        <thead><tr><th>Tabulka</th><th class="num">SQLite</th><th class="num">MySQL</th></tr></thead>
        <tbody>
        <?php foreach ($result as $t => [$a, $b]): ?>
          <tr><td><?= e($t) ?></td><td class="num"><?= $a ?></td><td class="num"><?= $a === $b ? $b : '<strong class="txt-err">' . $b . '</strong>' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </section>
    <?php if ($ok): ?>
    <section class="card">
      <h2 class="adm-h2">Poslední krok: přepnout web na MySQL</h2>
      <p>V souboru <code>config.php</code> upravte část <code>'db'</code> takto (heslo doplňte ručně):</p>
      <pre class="code"><?= e("'db' => [\n    'driver' => 'mysql',\n    'path'   => __DIR__ . '/data/utrnecky.sqlite',\n    'host'   => '" . ($f['host'] ?: 'localhost') . "',\n    'port'   => '" . $f['port'] . "',\n    'name'   => '" . $f['name'] . "',\n    'user'   => '" . $f['user'] . "',\n    'pass'   => '…vaše heslo…',\n],") ?></pre>
      <ol>
        <li>Nahrajte upravený <code>config.php</code> a zkontrolujte web i administraci.</li>
        <li><strong>Smažte složku <code>install/</code></strong> ze serveru.</li>
        <li>Soubor <code>data/utrnecky.sqlite</code> si stáhněte jako zálohu a pak ho ze serveru můžete smazat.</li>
      </ol>
    </section>
    <?php endif; ?>
  <?php else: ?>
    <form method="post" class="card form" autocomplete="off">
      <?= csrf_field() ?>
      <p class="small">Údaje k databázi najdete v administraci hostingu (sekce Databáze / MySQL). Databáze musí existovat a být prázdná – případný obsah se přepíše.</p>
      <div class="field-row">
        <label class="field"><span>Server (host)</span><input name="host" value="<?= e($f['host']) ?>" required></label>
        <label class="field"><span>Port <small>(obvykle prázdné)</small></span><input name="port" value="<?= e($f['port']) ?>" inputmode="numeric"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>Název databáze</span><input name="name" value="<?= e($f['name']) ?>" required></label>
        <label class="field"><span>Uživatel</span><input name="user" value="<?= e($f['user']) ?>" required></label>
      </div>
      <label class="field"><span>Heslo k databázi</span><input name="pass" type="password" autocomplete="new-password"></label>
      <label class="field"><span>Instalační klíč <small>(admin_setup_key z config.php)</small></span><input name="setup_key" required></label>
      <div class="form-actions"><button class="btn">Vytvořit tabulky a přenést data</button></div>
    </form>
  <?php endif; ?>
  <p class="muted small">Aktuálně web používá: <strong><?= e($current['driver']) ?></strong></p>
</main>
</body>
</html>
