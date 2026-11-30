<?php
require __DIR__ . '/_init.php';

$hasAdmins = (int) q_val('SELECT COUNT(*) FROM admins') > 0;
$error = '';
$oldEmail = '';

/** Failed logins per IP (stored in DB, so clearing cookies doesn't help a password guesser). */
function login_fail_count(string $ip): int
{
    $all = json_decode(meta_get('login_fails') ?? '{}', true) ?: [];
    $rec = $all[$ip] ?? null;
    return $rec && $rec[1] > time() - 900 ? (int) $rec[0] : 0; // counter resets after 15 min
}

function login_fail_set(string $ip, ?int $count): void
{
    $all = json_decode(meta_get('login_fails') ?? '{}', true) ?: [];
    $all = array_filter($all, fn($r) => $r[1] > time() - 900);
    if ($count === null) {
        unset($all[$ip]);
    } else {
        $all[$ip] = [$count, time()];
    }
    meta_set('login_fails', json_encode($all));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !is_admin()) {
    $oldEmail = strtolower(post('email', 190));
    $pw = (string) ($_POST['password'] ?? '');
    $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');

    if (!csrf_valid()) {
        $error = 'Platnost formuláře vypršela, zkuste to znovu.';
    } elseif (!$hasAdmins) {
        // First-time setup – protected by the setup key from config.php; creates the first admin
        if (!hash_equals((string) cfg('admin_setup_key'), (string) ($_POST['setup_key'] ?? ''))) {
            $error = 'Neplatný instalační klíč (najdete jej v souboru config.php).';
        } elseif (post('name', 120) === '') {
            $error = 'Vyplňte jméno.';
        } elseif (!filter_var($oldEmail, FILTER_VALIDATE_EMAIL)) {
            $error = 'Zadejte platný e-mail.';
        } elseif (mb_strlen($pw) < 10) {
            $error = 'Heslo musí mít alespoň 10 znaků.';
        } elseif ($pw !== ($_POST['password2'] ?? '')) {
            $error = 'Hesla se neshodují.';
        } else {
            $id = db_insert('admins', ['name' => post('name', 120), 'email' => $oldEmail, 'password' => password_hash($pw, PASSWORD_DEFAULT),
                                       'notify' => 1, 'created_at' => date('Y-m-d H:i:s')]);
            login_admin($id);
            flash('success', 'Účet vytvořen. Vítejte v administraci. Další správce přidáte v sekci Správci.');
            redirect('./');
        }
    } else {
        $fails = login_fail_count($ip);
        if ($fails >= 3) {
            sleep(min(10, $fails)); // slow down password guessing
        }
        $acc = q_one('SELECT id, password FROM admins WHERE email = ?', [$oldEmail]);
        if ($acc && password_verify($pw, $acc['password'])) {
            if (password_needs_rehash($acc['password'], PASSWORD_DEFAULT)) {
                q('UPDATE admins SET password = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $acc['id']]);
            }
            login_fail_set($ip, null);
            login_admin((int) $acc['id']);
            redirect('./');
        }
        login_fail_set($ip, $fails + 1);
        $error = 'Nesprávný e-mail nebo heslo.';
    }
}

if (!is_admin()) {
    admin_header('Přihlášení');
    ?>
    <div class="card adm-login">
      <div class="adm-login-head">
        <span class="brand-script">U Trnečky</span>
        <span class="brand-sub">Administrace</span>
      </div>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <?php if (!$hasAdmins): ?>
          <p class="muted">První spuštění: zadejte instalační klíč z <code>config.php</code> a vytvořte první účet správce.</p>
          <label class="field"><span>Instalační klíč</span><input name="setup_key" required autocomplete="off"></label>
          <label class="field"><span>Vaše jméno</span><input name="name" required maxlength="120" value="<?= e(post('name', 120)) ?>"></label>
          <label class="field"><span>E-mail (přihlašovací jméno)</span><input name="email" type="email" required value="<?= e($oldEmail) ?>" autocomplete="username"></label>
          <label class="field"><span>Heslo (min. 10 znaků)</span><input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
          <label class="field"><span>Heslo znovu</span><input name="password2" type="password" required autocomplete="new-password"></label>
          <button class="btn btn-block">Vytvořit účet</button>
        <?php else: ?>
          <label class="field"><span>E-mail</span><input name="email" type="email" required autofocus value="<?= e($oldEmail) ?>" autocomplete="username"></label>
          <label class="field"><span>Heslo</span><input name="password" type="password" required autocomplete="current-password"></label>
          <button class="btn btn-block">Přihlásit</button>
        <?php endif; ?>
      </form>
    </div>
    <?php
    admin_footer();
    exit;
}

require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'beer_today') {
    $raw = str_replace(',', '.', post('beer_t', 6));
    if (!empty($_POST['random'])) {
        save_settings(['beer_today' => null]);
        flash('success', 'Teplota piva: zpět na náhodnou hodnotu.');
    } elseif (is_numeric($raw) && (float) $raw >= 0 && (float) $raw <= 20) {
        save_settings(['beer_today' => ['date' => today(), 't' => round((float) $raw, 1)]]);
        flash('success', 'Teplota piva pro dnešek uložena.');
    } else {
        flash('error', 'Zadejte teplotu 0–20 °C, např. 6,5.');
    }
    redirect('./#pivo');
}
gdpr_cleanup_daily(); // delete bookings older than the retention period
$upcoming = upcoming_events(5);
$newRes = q_all("SELECT r.*, e.title_cs, e.date AS event_date FROM reservations r JOIN events e ON e.id = r.event_id WHERE r.status = 'new' ORDER BY r.created_at DESC LIMIT 8");
$newInq = q_all("SELECT * FROM inquiries WHERE status = 'new' ORDER BY created_at DESC LIMIT 8");

admin_header('Přehled', 'dashboard');
?>
<h1 class="adm-h1">Přehled</h1>
<div class="stat-grid">
  <a class="stat" href="tables"><span class="stat-n"><?= (int) q_val("SELECT COALESCE(SUM(guests), 0) FROM table_bookings WHERE date = ? AND status <> 'cancelled'", [today()]) ?></span><span>hostů dnes (rezervace stolů)</span></a>
  <a class="stat" href="events"><span class="stat-n"><?= count(upcoming_events()) ?></span><span>nadcházejících akcí</span></a>
  <a class="stat" href="events"><span class="stat-n"><?= (int) q_val("SELECT COUNT(*) FROM reservations WHERE status = 'new'") ?></span><span>nových rezervací</span></a>
  <a class="stat" href="inquiries"><span class="stat-n"><?= (int) q_val("SELECT COUNT(*) FROM inquiries WHERE status = 'new'") ?></span><span>nových poptávek</span></a>
  <a class="stat" href="vouchers"><span class="stat-n"><?= (int) q_val("SELECT COUNT(*) FROM vouchers WHERE status IN ('new', 'paid')") ?></span><span>poukazů k vyřízení</span></a>
  <a class="stat" href="menu"><span class="stat-n"><?= (int) q_val('SELECT COUNT(*) FROM menu_items WHERE active = 1') ?></span><span>položek na lístku</span></a>
  <?php $beerFixed = setting('beer_today'); $beerFixed = is_array($beerFixed) && ($beerFixed['date'] ?? '') === today(); ?>
  <div class="stat stat-beer" id="pivo">
    <?php if (beer_temp() === ''): ?>
      <span class="stat-n">–</span><span>Bernard: teplota skrytá · <a href="settings#pivo">zapnout</a></span>
    <?php else: ?>
      <span class="stat-n"><?= e(beer_temp('cs')) ?>&nbsp;°C</span>
      <span>Bernard dnes · <?= $beerFixed ? 'zadáno ručně' : 'náhodně ' . e(str_replace('.', ',', (string) setting('beer_min', 6))) . '–' . e(str_replace('.', ',', (string) setting('beer_max', 7))) . ' °C' ?></span>
      <form method="post" class="beer-form">
        <?= csrf_field() ?><input type="hidden" name="action" value="beer_today">
        <input name="beer_t" inputmode="decimal" placeholder="6,5" aria-label="Dnešní teplota piva (°C)" value="<?= $beerFixed ? e(beer_temp('cs')) : '' ?>">
        <button class="btn btn-sm">Uložit</button>
        <?php if ($beerFixed): ?><button class="linkbtn" name="random" value="1">Náhodně</button><?php endif; ?>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="adm-cols">
  <section class="card">
    <h2 class="adm-h2">Nové rezervace</h2>
    <?php if (!$newRes): ?><p class="muted">Žádné nové rezervace.</p><?php else: ?>
    <table class="tbl"><tbody>
      <?php foreach ($newRes as $r): ?>
        <tr><td><a href="reservations?event=<?= (int) $r['event_id'] ?>"><?= e($r['name']) ?></a><br><small class="muted"><?= e($r['title_cs']) ?> · <?= cz_date($r['event_date']) ?></small></td><td class="num"><?= (int) $r['guests'] ?> os.</td></tr>
      <?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
  <section class="card">
    <h2 class="adm-h2">Nové poptávky soukromých akcí</h2>
    <?php if (!$newInq): ?><p class="muted">Žádné nové poptávky.</p><?php else: ?>
    <table class="tbl"><tbody>
      <?php foreach ($newInq as $r): ?>
        <tr><td><a href="inquiries#q<?= (int) $r['id'] ?>"><?= e($r['name']) ?></a><br><small class="muted"><?= e(['christmas' => 'Vánoční večírek', 'corporate' => 'Firemní akce', 'birthday' => 'Narozeniny', 'family' => 'Rodinná oslava', 'other' => 'Jiné'][$r['type']] ?? $r['type']) ?> · <?= cz_date($r['date']) ?></small></td><td class="num"><?= (int) $r['guests'] ?> os.</td></tr>
      <?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
</div>
<?php admin_footer();
