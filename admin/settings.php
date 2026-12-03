<?php
require __DIR__ . '/_init.php';
require_admin();

$errors = [];
$time = fn($v) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v);
$validDate = function (string $v): bool {
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';

    if ($action === 'test_mail') {
        $me = current_admin();
        $to = post('test_to', 190);
        if ($to === '') {
            $to = $me['email'];
        } elseif (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Neplatná e-mailová adresa pro testovací e-mail.');
            redirect('settings#notifikace');
        }
        $ok = send_mail($to, '[' . cfg('site_name') . '] Testovací e-mail',
            "Dobrý den,\n\ntoto je testovací e-mail z administrace webu " . site_url() . ".\nPokud ho čtete, odesílání e-mailů funguje.\n");
        $ok ? flash('success', "Testovací e-mail odeslán na {$to}. Zkontrolujte schránku (i spam).")
            : flash('error', 'E-mail se nepodařilo odeslat' . (!empty($GLOBALS['smtp_error']) ? ' – SMTP: ' . $GLOBALS['smtp_error'] : '. Zkontrolujte mail_from a smtp v config.php.'));
        redirect('settings#notifikace');
    }

    if ($action === 'sitemap') {
        write_sitemap()
            ? flash('success', 'Soubor sitemap.xml (a robots.txt) byl vygenerován.')
            : flash('error', 'Sitemap se nepodařilo zapsat – kořenová složka webu není zapisovatelná.');
        redirect('settings#seo');
    }

    $dayNames = [1 => 'Pondělí', 'Úterý', 'Středa', 'Čtvrtek', 'Pátek', 'Sobota', 'Neděle'];
    $hours = [];
    foreach (range(1, 7) as $d) {
        $open = !empty($_POST['hours'][$d]['open']);
        $from = trim((string) ($_POST['hours'][$d]['from'] ?? ''));
        $to = trim((string) ($_POST['hours'][$d]['to'] ?? ''));
        if ($open && (!$time($from) || !$time($to) || $from >= $to)) {
            $errors[] = "{$dayNames[$d]}: zadejte platný čas od – do.";
        }
        $hours[$d] = ['open' => $open, 'from' => $from, 'to' => $to];
    }

    $new = [
        'hours'         => $hours,
        'hours_note_cs' => post('hours_note_cs', 200),
        'hours_note_en' => post('hours_note_en', 200),

        'closed_on'     => !empty($_POST['closed_on']),
        'closed_from'   => post('closed_from', 10),
        'closed_to'     => post('closed_to', 10),
        'closed_msg_cs' => post('closed_msg_cs', 200),
        'closed_msg_en' => post('closed_msg_en', 200),

        'maint_on'     => !empty($_POST['maint_on']),
        'maint_msg_cs' => post('maint_msg_cs', 300),
        'maint_msg_en' => post('maint_msg_en', 300),

        'address'   => post('address', 200),
        'contact_name' => post('contact_name', 120),
        'phone'     => post('phone', 40),
        'whatsapp'  => post('whatsapp', 40),
        'email'     => post('email', 190),
        'map_query' => post('map_query', 200),
        'map_geo'   => post('map_geo', 500),
        'map_url'   => post('map_url', 300),
        'instagram' => post('instagram', 300),
        'facebook'  => post('facebook', 300),

        'ga_id'            => strtoupper(post('ga_id', 30)),
        'recaptcha_site'   => post('recaptcha_site', 100),
        'recaptcha_secret' => post('recaptcha_secret', 100) !== '' ? post('recaptcha_secret', 100) : (string) setting('recaptcha_secret', ''),
        'recaptcha_score'  => max(0.1, min(0.9, (float) str_replace(',', '.', post('recaptcha_score', 5) ?: '0.5'))),
        'site_url'         => rtrim(post('site_url', 200), '/'),
        'private_enabled'  => !empty($_POST['private_enabled']),
        'private_area'     => post('private_area', 10),
        'operator_name'    => post('operator_name', 200),
        'operator_ico'     => post('operator_ico', 20),
        'operator_address' => post('operator_address', 200),
        'retention_months' => max(1, min(120, (int) post('retention_months'))),
        'notify_types'     => array_values(array_intersect(array_keys(NOTIFY_TYPES), (array) ($_POST['notify_types'] ?? []))),
        'notify_known'     => array_keys(NOTIFY_TYPES),
        'voucher_enabled'  => !empty($_POST['voucher_enabled']),
        'voucher_amounts'  => array_values(array_unique(array_filter(array_map('intval', preg_split('/[,;]+/', preg_replace('/[^0-9,;]/', '', post('voucher_amounts', 100)))), fn($a) => $a >= 100))),
        'voucher_account'  => post('voucher_account', 60),
        'voucher_months'   => max(1, min(60, (int) post('voucher_months'))),
        'table_enabled'    => !empty($_POST['table_enabled']),
        'table_capacity'   => max(1, (int) post('table_capacity')),
        'table_max_guests' => max(1, (int) post('table_max_guests')),
        'table_durations'  => array_values(array_intersect([30, 60, 90, 120, 150, 180, 240], array_map('intval', (array) ($_POST['table_durations'] ?? [])))) ?: [60, 90, 120, 180],
        'table_step'       => in_array((int) post('table_step'), [15, 30, 60], true) ? (int) post('table_step') : 30,
        'table_lead'       => max(0, (int) post('table_lead')),
        'table_days_ahead' => max(1, min(365, (int) post('table_days_ahead'))),
        'private_price'    => post('private_price', 60),
        'beer_show'        => !empty($_POST['beer_show']),
        'beer_min'         => max(0, min(20, round((float) str_replace(',', '.', post('beer_min', 6) ?: '6'), 1))),
        'beer_max'         => max(0, min(20, round((float) str_replace(',', '.', post('beer_max', 6) ?: '7'), 1))),
    ];
    if ($new['beer_max'] < $new['beer_min']) {
        [$new['beer_min'], $new['beer_max']] = [$new['beer_max'], $new['beer_min']];
    }
    // Plum photo upload (validated now, stored only when the whole form is valid)
    $upload = null;
    $file = $_FILES['hero_photo'] ?? null;
    if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $info = $file['error'] === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
        $ext = $info ? ([IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null) : null;
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 6 * 1024 * 1024) {
            $errors[] = 'Fotku se nepodařilo nahrát (maximálně 6 MB).';
        } elseif (!$ext) {
            $errors[] = 'Fotka musí být ve formátu JPG, PNG nebo WebP.';
        } else {
            $upload = ['tmp' => $file['tmp_name'], 'ext' => $ext];
        }
    }
    $new['hero_photo_round'] = !empty($_POST['hero_photo_round']);

    if (!empty($_POST['recaptcha_clear'])) {
        $new['recaptcha_site'] = $new['recaptcha_secret'] = '';
    }

    foreach (['closed_from' => 'Zavřeno od', 'closed_to' => 'Zavřeno do'] as $k => $l) {
        if ($new[$k] !== '' && !$validDate($new[$k])) $errors[] = "$l: neplatné datum.";
    }
    if ($new['closed_from'] !== '' && $new['closed_to'] !== '' && $new['closed_from'] > $new['closed_to']) $errors[] = 'Uzavření: datum „od“ je po datu „do“.';
    if ($new['email'] !== '' && !filter_var($new['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Neplatný e-mail.';
    foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook'] as $k => $l) {
        if ($new[$k] !== '' && !preg_match('~^https://[^\s"<>]+$~', $new[$k])) $errors[] = "$l: zadejte celou adresu začínající https://";
    }
    if ($new['map_geo'] !== '') {
        $g = parse_geo($new['map_geo']);
        if ($g) $new['map_geo'] = $g['lat'] . ', ' . $g['lng'];
        else $errors[] = 'GPS souřadnice: zadejte např. 49.0702956, 17.458466 (nebo vložte odkaz z Google Map se souřadnicemi).';
    }
    if ($new['map_url'] !== '' && !preg_match('~^https://[^\s"<>]+$~', $new['map_url'])) $errors[] = 'Odkaz na Google Mapy: zadejte celou adresu začínající https://';
    if ($new['ga_id'] !== '' && !preg_match('/^G-[A-Z0-9]{4,20}$/', $new['ga_id'])) $errors[] = 'Google Analytics: ID má tvar G-XXXXXXXXXX.';
    if ($new['site_url'] !== '' && !preg_match('~^https?://[a-z0-9.\-]+(:\d+)?(/[^\s]*)?$~i', $new['site_url'])) $errors[] = 'Adresa webu musí začínat http:// nebo https://';
    if (!$new['voucher_amounts']) $errors[] = 'Dárkové poukazy: zadejte aspoň jednu hodnotu (např. 1000, 2000, 3000).';
    if ($new['voucher_account'] !== '' && !voucher_iban($new['voucher_account'])) $errors[] = 'Dárkové poukazy: číslo účtu zadejte jako 123456789/0800, 19-123456789/0800 nebo IBAN (kvůli QR platbě).';
    if (($new['recaptcha_site'] === '') !== ($new['recaptcha_secret'] === '')) $errors[] = 'reCAPTCHA: vyplňte oba klíče (Site key i Secret key), nebo žádný.';

    if (!$errors) {
        $old = (string) setting('hero_photo', '');
        $dropOld = false;
        if ($upload) {
            $dir = ROOT . '/assets/uploads';
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $name = 'plum-' . bin2hex(random_bytes(5)) . '.' . $upload['ext'];
            if (move_uploaded_file($upload['tmp'], "$dir/$name")) {
                $new['hero_photo'] = "assets/uploads/$name";
                $dropOld = true;
            } else {
                flash('error', 'Fotku se nepodařilo uložit – složka assets/uploads není zapisovatelná.');
            }
        } elseif (!empty($_POST['hero_photo_remove'])) {
            $new['hero_photo'] = '';
            $dropOld = true;
        }
        if ($dropOld && preg_match('~^assets/uploads/plum-[a-f0-9]+\.(jpg|png|webp)$~', $old)) {
            @unlink(ROOT . '/' . $old);
        }
        save_settings($new);
        $msg = 'Nastavení uloženo.';
        if (write_sitemap()) {
            $msg .= ' Sitemap aktualizována.';
        }
        flash('success', $msg);
        redirect('settings');
    }
    $s = array_merge(settings(), $new);
} else {
    $s = settings();
}

$hours = opening_hours();
if (isset($new)) {
    $hours = $new['hours'];
}
$v = fn(string $k, $d = '') => e($s[$k] ?? $d);
$dayNames = [1 => 'Pondělí', 'Úterý', 'Středa', 'Čtvrtek', 'Pátek', 'Sobota', 'Neděle'];
$sitemapAt = setting('sitemap_at');
$closure = closure();

admin_header('Nastavení', 'settings');
?>
<h1 class="adm-h1">Nastavení</h1>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

<form method="post" class="settings-form" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <section class="card" id="hodiny">
    <h2 class="adm-h2">Otevírací doba</h2>
    <div class="hours-edit">
      <?php foreach ($hours as $d => $h): ?>
        <div class="hours-row">
          <label class="check"><input type="checkbox" name="hours[<?= $d ?>][open]" value="1"<?= $h['open'] ? ' checked' : '' ?>><span><?= $dayNames[$d] ?></span></label>
          <input type="time" name="hours[<?= $d ?>][from]" value="<?= e($h['from']) ?>" aria-label="<?= $dayNames[$d] ?> od">
          <span>–</span>
          <input type="time" name="hours[<?= $d ?>][to]" value="<?= e($h['to']) ?>" aria-label="<?= $dayNames[$d] ?> do">
        </div>
      <?php endforeach; ?>
    </div>
    <p class="muted small">Nezaškrtnutý den = zavřeno.</p>
    <div class="field-row">
      <label class="field"><span>Poznámka k otevírací době (CZ) <small>nepovinné</small></span><input name="hours_note_cs" value="<?= $v('hours_note_cs') ?>" placeholder="Např. Soukromé akce i mimo otevírací dobu po domluvě."></label>
      <label class="field"><span>Poznámka (EN)</span><input name="hours_note_en" value="<?= $v('hours_note_en') ?>"></label>
    </div>
  </section>

  <section class="card<?= !empty($s['maint_on']) ? ' card-warn' : '' ?>" id="pripravujeme">
    <h2 class="adm-h2">Web připravujeme (režim údržby)
      <?php if (!empty($s['maint_on'])): ?><span class="pill new">Zapnuto</span><?php endif; ?></h2>
    <label class="check"><input type="checkbox" name="maint_on" value="1"<?= !empty($s['maint_on']) ? ' checked' : '' ?>><span><strong>Zapnout „Web připravujeme“</strong> – návštěvníci uvidí jen stránku s adresou, kontaktem, otevírací dobou a mapou. Vy jako přihlášený správce vidíte web normálně (s upozorněním nahoře).</span></label>
    <div class="field-row">
      <label class="field"><span>Text (CZ) <small>nepovinné</small></span><input name="maint_msg_cs" value="<?= $v('maint_msg_cs') ?>" placeholder="Nové stránky vinotéky pro vás právě chystáme. Mezitím se zastavte osobně – rádi vás uvidíme."></label>
      <label class="field"><span>Text (EN)</span><input name="maint_msg_en" value="<?= $v('maint_msg_en') ?>" placeholder="We are preparing a new website for our wine bar. In the meantime, drop by in person."></label>
    </div>
  </section>

  <section class="card<?= $closure ? ' card-warn' : '' ?>" id="zavreno">
    <h2 class="adm-h2">Vinotéka zavřená (dovolená, mimořádné uzavření)
      <?php if ($closure): ?><span class="pill new">Právě zavřeno</span><?php endif; ?></h2>
    <label class="check"><input type="checkbox" name="closed_on" value="1"<?= !empty($s['closed_on']) ? ' checked' : '' ?>><span><strong>Zapnout oznámení o uzavření</strong> – na webu se zobrazí pruh se zprávou a dnešní menu se skryje.</span></label>
    <div class="field-row">
      <label class="field"><span>Zavřeno od <small>(prázdné = hned)</small></span><input type="date" name="closed_from" value="<?= $v('closed_from') ?>"></label>
      <label class="field"><span>Zavřeno do (včetně) <small>(prázdné = do odvolání)</small></span><input type="date" name="closed_to" value="<?= $v('closed_to') ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Zpráva (CZ) <small>nepovinné</small></span><input name="closed_msg_cs" value="<?= $v('closed_msg_cs') ?>" placeholder="Čerpáme síly na dovolené, těšíme se na vás!"></label>
      <label class="field"><span>Zpráva (EN)</span><input name="closed_msg_en" value="<?= $v('closed_msg_en') ?>" placeholder="We’re on holiday – see you soon!"></label>
    </div>
    <p class="muted small">Pruh se zobrazuje už 14 dní předem a po datu „do“ sám zmizí.</p>
  </section>

  <section class="card" id="kontakt">
    <h2 class="adm-h2">Adresa, kontakt a sociální sítě</h2>
    <div class="field-row">
      <label class="field"><span>Adresa</span><input name="address" value="<?= $v('address', cfg('address')) ?>" placeholder="Ulice č. p., 686 01 Uherské Hradiště"></label>
      <label class="field"><span>Hledání na Google Maps <small>(prázdné = adresa)</small></span><input name="map_query" value="<?= $v('map_query') ?>" placeholder="<?= e(cfg('address')) ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>GPS souřadnice vchodu <small>(prázdné = z config.php)</small></span><input name="map_geo" value="<?= $v('map_geo') ?>" placeholder="<?= ($g = $GLOBALS['config']['geo'] ?? null) ? e($g['lat'] . ', ' . $g['lng']) : '49.0702956, 17.458466' ?>"></label>
      <label class="field"><span>Odkaz „Otevřít v Google Mapách“ <small>(prázdné = z config.php)</small></span><input name="map_url" type="url" value="<?= $v('map_url') ?>" placeholder="<?= e((string) ($GLOBALS['config']['map_url'] ?? 'https://maps.app.goo.gl/…')) ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Kontaktní osoba</span><input name="contact_name" value="<?= $v('contact_name', cfg('contact_name')) ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>WhatsApp (číslo)</span><input name="whatsapp" type="tel" value="<?= $v('whatsapp', cfg('whatsapp')) ?>" placeholder="+420 …"></label>
      <label class="field"><span>Telefon</span><input name="phone" type="tel" value="<?= $v('phone', cfg('phone')) ?>" placeholder="+420 …"></label>
      <label class="field"><span>E-mail</span><input name="email" type="email" value="<?= $v('email', cfg('email')) ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Instagram</span><input name="instagram" type="url" value="<?= $v('instagram') ?>" placeholder="https://www.instagram.com/utrnecky/"></label>
      <label class="field"><span>Facebook</span><input name="facebook" type="url" value="<?= $v('facebook') ?>" placeholder="https://www.facebook.com/…"></label>
    </div>
    <div class="map-preview">
      <iframe title="Náhled mapy" src="https://maps.google.com/maps?q=<?= e(map_target()) ?>&amp;z=17&amp;output=embed&amp;hl=cs" loading="lazy"></iframe>
    </div>
    <p class="muted small">Náhled mapy podle uložených GPS souřadnic (bez nich podle adresy). Souřadnice určují špendlík na webu i cíl navigace – v Google Mapách klikněte pravým tlačítkem na vchod a zkopírujte čísla (např. <code>49.0702956, 17.458466</code>), nebo vložte celý odkaz z adresního řádku. Odkaz „Otevřít v Google Mapách“ získáte v Google Mapách přes Sdílet → Kopírovat odkaz.<br>
      Aktuálně: <a href="<?= e(map_route_url()) ?>" target="_blank" rel="noopener">navigace</a> · <a href="<?= e(map_place_url()) ?>" target="_blank" rel="noopener">otevřít v Google Mapách</a></p>
  </section>

  <section class="card" id="ga">
    <h2 class="adm-h2">Google Analytics</h2>
    <label class="field"><span>Measurement ID</span><input name="ga_id" value="<?= $v('ga_id') ?>" placeholder="G-XXXXXXXXXX" style="max-width:260px"></label>
    <p class="muted small">Najdete v Google Analytics → Správce → Datové proudy. Měření se spustí až po souhlasu návštěvníka s cookies (lišta se zobrazí automaticky) – v souladu s pravidly EU. Prázdné = vypnuto.</p>
  </section>

  <section class="card" id="recaptcha">
    <h2 class="adm-h2">Google reCAPTCHA v3 (ochrana formulářů proti spamu)
      <?= recaptcha_site_key() ? '<span class="pill ok">Zapnuto</span>' : '<span class="pill">Vypnuto</span>' ?></h2>
    <div class="field-row">
      <label class="field"><span>Site key</span><input name="recaptcha_site" value="<?= $v('recaptcha_site') ?>" autocomplete="off"></label>
      <label class="field"><span>Secret key <small><?= !empty($s['recaptcha_secret']) ? '(uložen – prázdné = ponechat)' : '' ?></small></span><input name="recaptcha_secret" type="password" value="" autocomplete="new-password"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Minimální skóre (0,1–0,9)</span><input name="recaptcha_score" value="<?= e(str_replace('.', ',', (string) ($s['recaptcha_score'] ?? '0.5'))) ?>" style="max-width:120px"></label>
      <label class="check" style="align-self:end"><input type="checkbox" name="recaptcha_clear" value="1"><span>Vypnout a smazat klíče</span></label>
    </div>
    <p class="muted small">Klíče typu <strong>reCAPTCHA v3</strong> vytvoříte na <a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener">google.com/recaptcha/admin</a> – do domén přidejte adresu webu. Chrání rezervace i poptávky; návštěvníci nic neopisují.</p>
  </section>

  <section class="card" id="foto">
    <h2 class="adm-h2">Fotka švestky (logo na úvodní stránce)</h2>
    <?php $photo = hero_photo(); ?>
    <div class="photo-edit">
      <div class="photo-preview<?= $photo && $photo['round'] ? ' is-round' : '' ?>">
        <?= $photo ? '<img src="../' . e($photo['url']) . '" alt="Aktuální fotka">' : plum_svg('adm', 'plum-still') ?>
      </div>
      <div>
        <label class="field"><span><?= $photo ? 'Nahradit fotku' : 'Nahrát fotku' ?> <small>(JPG, PNG nebo WebP, max. 6 MB)</small></span>
          <input type="file" name="hero_photo" accept="image/jpeg,image/png,image/webp"></label>
        <label class="check"><input type="checkbox" name="hero_photo_round" value="1"<?= ($photo ? $photo['round'] : true) ? ' checked' : '' ?>>
          <span>Oříznout do kruhu <small>(pro běžnou fotku; vypněte u PNG s průhledným pozadím)</small></span></label>
        <?php if ($photo): ?>
          <label class="check"><input type="checkbox" name="hero_photo_remove" value="1"><span>Odstranit fotku (vrátí se kreslená švestka)</span></label>
        <?php endif; ?>
        <p class="muted small">Ideálně čtvercová fotka cca 800 × 800 px, švestka uprostřed. Zobrazí se na úvodní stránce, v hlavičce webu a u soukromých akcí.</p>
      </div>
    </div>
  </section>

  <?php
    $nt = setting('notify_types');
    $nt = is_array($nt) ? $nt : array_keys(NOTIFY_TYPES);
    // a type added after the last save (e.g. vouchers) is on by default
    $nt = array_merge($nt, array_diff(array_keys(NOTIFY_TYPES), (array) setting('notify_known', ['table', 'event', 'inquiry'])));
    $rcp = admin_emails();
    $mailLog = is_file(ROOT . '/data/mail.log') ? array_slice(file(ROOT . '/data/mail.log', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], -8) : [];
  ?>
  <section class="card" id="notifikace">
    <h2 class="adm-h2">E-mailové notifikace pro správce</h2>
    <fieldset class="alg-set">
      <legend>Posílat e-mail při</legend>
      <?php foreach (NOTIFY_TYPES as $k => $l): ?>
        <label class="alg-chip"><input type="checkbox" name="notify_types[]" value="<?= $k ?>"<?= in_array($k, $nt, true) ? ' checked' : '' ?>><span><?= e($l) ?></span></label>
      <?php endforeach; ?>
    </fieldset>
    <p class="small">Příjemci: <?= $rcp ? '<strong>' . e(implode(', ', $rcp)) . '</strong>' : '<span class="txt-err">nikdo – zapněte notifikace u některého správce</span>' ?>
      · <a href="users">upravit v sekci Správci</a></p>
    <p class="muted small">Odesílatel: <code><?= e((string) cfg('mail_from') ?: 'nenastaven (mail_from v config.php)') ?></code>
      <?= !empty(cfg('smtp')['host']) ? '· přes SMTP <code>' . e(cfg('smtp')['host']) . '</code>' : '· přes PHP mail()' ?>
      · odpovědi na <code><?= e((string) cfg('mail_reply_to')) ?></code>. Hosté zároveň dostávají potvrzení o přijetí rezervace.</p>
    <div class="test-mail-row" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
      <input type="email" name="test_to" form="test-mail-form" maxlength="190" placeholder="<?= e(current_admin()['email']) ?>" aria-label="Adresa pro testovací e-mail" style="max-width:320px">
      <button class="btn btn-sm btn-outline" form="test-mail-form">Poslat testovací e-mail</button>
    </div>
    <p class="muted small">Prázdné = pošle se na váš e-mail (<?= e(current_admin()['email']) ?>). Pro kontrolu doručitelnosti můžete zadat adresu z <a href="https://www.mail-tester.com/" target="_blank" rel="noopener">mail-tester.com</a>.</p>
    <?php if ($mailLog): ?>
      <details class="mail-log">
        <summary class="txt-err small">Poslední chyby odesílání (<?= count($mailLog) ?>)</summary>
        <pre class="small"><?= e(implode("\n", array_reverse($mailLog))) ?></pre>
      </details>
    <?php endif; ?>
  </section>

  <?php $bc = booking_cfg(); ?>
  <section class="card" id="rezervace">
    <h2 class="adm-h2">Online rezervace stolů</h2>
    <label class="check"><input type="checkbox" name="table_enabled" value="1"<?= $bc['enabled'] ? ' checked' : '' ?>><span><strong>Zapnout online rezervace</strong> (vypnuto = na webu se zobrazí jen telefon)</span></label>
    <div class="field-row field-row-3">
      <label class="field"><span>Kapacita podniku (míst)</span><input type="number" name="table_capacity" min="1" value="<?= $bc['capacity'] ?>"></label>
      <label class="field"><span>Max. osob na 1 rezervaci</span><input type="number" name="table_max_guests" min="1" value="<?= $bc['max_guests'] ?>"></label>
      <label class="field"><span>Rezervovat nejméně předem (minut)</span><input type="number" name="table_lead" min="0" step="15" value="<?= $bc['lead'] ?>"></label>
    </div>
    <fieldset class="alg-set">
      <legend>Nabízená doba trvání</legend>
      <?php foreach ([30, 60, 90, 120, 150, 180, 240] as $d): ?>
        <label class="alg-chip"><input type="checkbox" name="table_durations[]" value="<?= $d ?>"<?= in_array($d, $bc['durations'], true) ? ' checked' : '' ?>><span><?= e(str_replace('.', ',', (string) ($d / 60))) ?> h</span></label>
      <?php endforeach; ?>
    </fieldset>
    <div class="field-row">
      <label class="field"><span>Časy příchodu po</span>
        <select name="table_step"><?php foreach ([15, 30, 60] as $st): ?><option value="<?= $st ?>"<?= $bc['step'] === $st ? ' selected' : '' ?>><?= $st ?> minutách</option><?php endforeach; ?></select></label>
      <label class="field"><span>Kolik dní dopředu lze rezervovat</span><input type="number" name="table_days_ahead" min="1" max="365" value="<?= $bc['days_ahead'] ?>"></label>
    </div>
    <p class="muted small">Volné časy se počítají z otevírací doby, uzavření vinotéky a kapacity: v každém okamžiku nesmí být rezervováno víc míst, než je kapacita. Celý pobyt se musí vejít do otevírací doby.</p>
  </section>

  <?php $op = gdpr_operator(); ?>
  <section class="card" id="gdpr">
    <h2 class="adm-h2">GDPR – provozovatel a uchovávání údajů</h2>
    <div class="field-row field-row-3">
      <label class="field"><span>Provozovatel (jméno / firma)</span><input name="operator_name" value="<?= $v('operator_name', $op['name']) ?>"></label>
      <label class="field"><span>IČO</span><input name="operator_ico" value="<?= $v('operator_ico') ?>" placeholder="12345678"></label>
      <label class="field"><span>Sídlo provozovatele</span><input name="operator_address" value="<?= $v('operator_address', $op['address']) ?>"></label>
    </div>
    <label class="field"><span>Mazat rezervace a poptávky starší než (měsíců)</span><input type="number" name="retention_months" min="1" max="120" value="<?= gdpr_retention_months() ?>" style="max-width:140px"></label>
    <p class="muted small">Údaje se zobrazují na stránce <a href="../gdpr" target="_blank" rel="noopener">Ochrana osobních údajů</a>. Staré záznamy se mažou automaticky jednou denně. Žádost hosta o přehled či smazání údajů vyřídíte v sekci <a href="gdpr">GDPR</a>.</p>
  </section>

  <section class="card" id="soukrome">
    <h2 class="adm-h2">Soukromé akce</h2>
    <label class="check"><input type="checkbox" name="private_enabled" value="1"<?= private_enabled() ? ' checked' : '' ?>><span><strong>Zobrazovat stránku Soukromé akce</strong> (stránka <a href="../private" target="_blank" rel="noopener">/private</a> s poptávkovým formulářem; vypnuto = stránka i odkazy na ni jsou skryté)</span></label>
    <div class="field-row">
      <label class="field"><span>Plocha prostoru (m²)</span><input name="private_area" value="<?= $v('private_area', '50') ?>" style="max-width:140px"></label>
      <label class="field"><span>Cena pronájmu</span><input name="private_price" value="<?= $v('private_price', '7 000 Kč') ?>" placeholder="7 000 Kč"></label>
    </div>
    <p class="muted small">Zobrazuje se na stránce Soukromé akce. Hosté ve formuláři volí, zda chtějí catering.</p>
  </section>

  <?php $vc = voucher_cfg(); ?>
  <section class="card" id="poukazy">
    <h2 class="adm-h2">Dárkové poukazy</h2>
    <label class="check"><input type="checkbox" name="voucher_enabled" value="1"<?= $vc['enabled'] ? ' checked' : '' ?>><span><strong>Prodávat poukazy online</strong> (stránka <a href="../poukazy" target="_blank" rel="noopener">/poukazy</a>)</span></label>
    <div class="field-row field-row-3">
      <label class="field"><span>Hodnoty poukazů (Kč, oddělené čárkou)</span><input name="voucher_amounts" value="<?= e(implode(', ', $vc['amounts'])) ?>" placeholder="1000, 2000, 3000"></label>
      <label class="field"><span>Číslo účtu pro platby</span><input name="voucher_account" value="<?= e($vc['account']) ?>" placeholder="123456789/0800"></label>
      <label class="field"><span>Platnost (měsíců od zaplacení)</span><input type="number" name="voucher_months" min="1" max="60" value="<?= $vc['months'] ?>"></label>
    </div>
    <p class="muted small">Z čísla účtu se zákazníkovi vytvoří <strong>QR platba</strong> (částka + variabilní symbol = číslo objednávky). Bez čísla účtu jde poukaz jen vyzvednout a zaplatit na místě.
      Platby kontrolujte na účtu a potvrďte je v sekci <a href="vouchers">Dárkové poukazy</a> – poukaz k tisku pak odejde zákazníkovi e-mailem.</p>
  </section>

  <section class="card" id="pivo">
    <h2 class="adm-h2">Teplota piva Bernard</h2>
    <label class="check"><input type="checkbox" name="beer_show" value="1"<?= ($s['beer_show'] ?? true) ? ' checked' : '' ?>><span><strong>Zobrazovat na webu</strong> („Váš Bernard má dnes 6,6 °C“ na úvodní stránce a u Bernarda v nápojovém lístku)</span></label>
    <div class="field-row">
      <label class="field"><span>Náhodně od (°C)</span><input name="beer_min" inputmode="decimal" value="<?= e(str_replace('.', ',', (string) ($s['beer_min'] ?? 6))) ?>" style="max-width:120px"></label>
      <label class="field"><span>do (°C)</span><input name="beer_max" inputmode="decimal" value="<?= e(str_replace('.', ',', (string) ($s['beer_max'] ?? 7))) ?>" style="max-width:120px"></label>
    </div>
    <p class="muted small">Každý den se vybere jedna hodnota z rozsahu a platí celý den. Přesnou dnešní teplotu můžete zadat na <a href="./#pivo">Přehledu</a>. Dnes: <strong><?= e(beer_temp('cs') ?: 'skryto') ?><?= beer_temp() !== '' ? ' °C' : '' ?></strong></p>
  </section>

  <section class="card" id="seo">
    <h2 class="adm-h2">Adresa webu a sitemap</h2>
    <label class="field"><span>Adresa webu</span><input name="site_url" type="url" value="<?= $v('site_url') ?>" placeholder="<?= e(detected_base_url()) ?>"></label>
    <p class="muted small">Použije se v sitemap.xml, robots.txt a odkazech pro vyhledávače. Prázdné = <code><?= e(detected_base_url()) ?></code>.</p>
  </section>

  <div class="form-actions sticky-save"><button class="btn">Uložit nastavení</button></div>
</form>

<form method="post" id="test-mail-form" hidden><?= csrf_field() ?><input type="hidden" name="action" value="test_mail"></form>

<section class="card">
  <h2 class="adm-h2">Sitemap pro vyhledávače</h2>
  <p>
    <?php if ($sitemapAt && is_file(ROOT . '/sitemap.xml')): ?>
      Naposledy vygenerováno <strong><?= e(date('j. n. Y H:i', strtotime($sitemapAt))) ?></strong> ·
      <a href="../sitemap.xml" target="_blank" rel="noopener">sitemap.xml</a> · <a href="../robots.txt" target="_blank" rel="noopener">robots.txt</a>
    <?php else: ?>
      Sitemap zatím nebyla vygenerována.
    <?php endif; ?>
  </p>
  <p class="muted small">Obsahuje úvod, lístky, akce a soukromé akce v obou jazycích. Aktualizuje se automaticky při uložení akce nebo nastavení. Adresu <code><?= e(site_url()) ?>/sitemap.xml</code> vložte do Google Search Console.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="sitemap"><button class="btn btn-outline">Vygenerovat sitemap.xml</button></form>
</section>
<?php admin_footer();
