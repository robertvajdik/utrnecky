<?php
require __DIR__ . '/_init.php';
require_admin();

$me = current_admin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'add') {
        $name = post('name', 120);
        $email = strtolower(post('email', 190));
        $pw = (string) ($_POST['password'] ?? '');
        if ($name === '') $errors[] = 'Vyplňte jméno.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Zadejte platný e-mail.';
        elseif (q_val('SELECT COUNT(*) FROM admins WHERE email = ?', [$email])) $errors[] = 'Správce s tímto e-mailem už existuje.';
        if (mb_strlen($pw) < 10) $errors[] = 'Heslo musí mít alespoň 10 znaků.';
        if (!$errors) {
            db_insert('admins', ['name' => $name, 'email' => $email, 'password' => password_hash($pw, PASSWORD_DEFAULT),
                                 'notify' => empty($_POST['notify']) ? 0 : 1, 'created_at' => date('Y-m-d H:i:s')]);
            flash('success', "Správce $name přidán. Pošlete mu přihlašovací e-mail a heslo.");
            redirect('users.php');
        }
    } elseif ($action === 'save') {
        $name = post('name', 120);
        $email = strtolower(post('email', 190));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Vyplňte jméno a platný e-mail.';
        } elseif (q_val('SELECT COUNT(*) FROM admins WHERE email = ? AND id <> ?', [$email, $id])) {
            $errors[] = 'Tento e-mail už používá jiný správce.';
        } else {
            q('UPDATE admins SET name = ?, email = ?, notify = ? WHERE id = ?', [$name, $email, empty($_POST['notify']) ? 0 : 1, $id]);
            flash('success', 'Uloženo.');
            redirect('users.php');
        }
    } elseif ($action === 'password') {
        $pw = (string) ($_POST['password'] ?? '');
        if (mb_strlen($pw) < 10) {
            $errors[] = 'Heslo musí mít alespoň 10 znaků.';
        } elseif ($pw !== ($_POST['password2'] ?? '')) {
            $errors[] = 'Hesla se neshodují.';
        } else {
            q('UPDATE admins SET password = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
            flash('success', $id === (int) $me['id'] ? 'Vaše heslo bylo změněno.' : 'Heslo správce bylo změněno.');
            redirect('users.php');
        }
    } elseif ($action === 'delete') {
        if ($id === (int) $me['id']) {
            flash('error', 'Sami sebe smazat nemůžete.');
        } elseif ((int) q_val('SELECT COUNT(*) FROM admins') <= 1) {
            flash('error', 'Musí zůstat alespoň jeden správce.');
        } else {
            q('DELETE FROM admins WHERE id = ?', [$id]);
            flash('success', 'Správce smazán – už se nepřihlásí.');
        }
        redirect('users.php');
    }
}

$admins = q_all('SELECT id, name, email, notify, last_login, created_at FROM admins ORDER BY name');

admin_header('Správci', 'users');
?>
<h1 class="adm-h1">Správci</h1>
<p class="muted">Každý správce se přihlašuje svým e-mailem a heslem a má přístup do celé administrace. Kdo má zapnuté notifikace, dostane e-mail o každé nové rezervaci a poptávce (které druhy, nastavíte v <a href="settings.php#notifikace">Nastavení</a>).</p>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

<div class="user-list">
<?php foreach ($admins as $a): $isMe = (int) $a['id'] === (int) $me['id']; ?>
  <section class="card user-card">
    <header class="user-head">
      <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($a['name'], 0, 1))) ?></span>
      <div>
        <strong><?= e($a['name']) ?></strong><?= $isMe ? ' <span class="pill ok">to jste vy</span>' : '' ?><br>
        <small class="muted">poslední přihlášení: <?= $a['last_login'] ? e(date('j. n. Y H:i', strtotime($a['last_login']))) : 'zatím nikdy' ?></small>
      </div>
    </header>
    <form method="post" class="form user-form">
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
      <div class="field-row">
        <label class="field"><span>Jméno</span><input name="name" value="<?= e($a['name']) ?>" required></label>
        <label class="field"><span>E-mail (přihlášení i notifikace)</span><input name="email" type="email" value="<?= e($a['email']) ?>" required></label>
      </div>
      <label class="check"><input type="checkbox" name="notify" value="1"<?= $a['notify'] ? ' checked' : '' ?>><span>Posílat e-mail o nových rezervacích a poptávkách</span></label>
      <div class="form-actions"><button class="btn btn-sm btn-outline">Uložit</button></div>
    </form>
    <details class="user-pw">
      <summary><?= $isMe ? 'Změnit moje heslo' : 'Nastavit nové heslo' ?></summary>
      <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
        <div class="field-row">
          <label class="field"><span>Nové heslo (min. 10 znaků)</span><input name="password" type="password" minlength="10" required autocomplete="new-password"></label>
          <label class="field"><span>Heslo znovu</span><input name="password2" type="password" required autocomplete="new-password"></label>
        </div>
        <div class="form-actions"><button class="btn btn-sm">Změnit heslo</button></div>
      </form>
    </details>
    <?php if (!$isMe): ?>
      <form method="post" class="user-del" data-confirm="Opravdu smazat správce <?= e($a['name']) ?>? Už se nebude moci přihlásit.">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
        <button class="linkbtn danger">Smazat správce</button>
      </form>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
</div>

<section class="card">
  <h2 class="adm-h2">Přidat správce</h2>
  <form method="post" class="form">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="field-row field-row-3">
      <label class="field"><span>Jméno</span><input name="name" required maxlength="120" value="<?= e(($_POST['action'] ?? '') === 'add' ? post('name', 120) : '') ?>"></label>
      <label class="field"><span>E-mail</span><input name="email" type="email" required value="<?= e(($_POST['action'] ?? '') === 'add' ? post('email', 190) : '') ?>" autocomplete="off"></label>
      <label class="field"><span>Heslo (min. 10 znaků)</span><input name="password" type="password" minlength="10" required autocomplete="new-password"></label>
    </div>
    <label class="check"><input type="checkbox" name="notify" value="1" checked><span>Posílat e-mail o nových rezervacích a poptávkách</span></label>
    <div class="form-actions"><button class="btn">Přidat správce</button></div>
  </form>
</section>
<?php admin_footer();
