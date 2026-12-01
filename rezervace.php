<?php
require __DIR__ . '/inc/bootstrap.php';

$cfg = booking_cfg();

// JSON for the time picker: rezervace?slots=1&date=…&duration=…&guests=…
if (isset($_GET['slots'])) {
    header('Content-Type: application/json; charset=utf-8');
    $dur = (int) ($_GET['duration'] ?? 0);
    $g = (int) ($_GET['guests'] ?? 1);
    $date = (string) ($_GET['date'] ?? '');
    $ok = in_array($dur, $cfg['durations'], true) && $g >= 1 && $g <= $cfg['max_guests'];
    echo json_encode(['slots' => $ok ? table_slots($date, $dur, $g) : [], 'open' => booking_date_ok($date)]);
    exit;
}

$errors = [];
$old = [
    'date' => $_GET['date'] ?? '', 'guests' => $_GET['guests'] ?? '2', 'duration' => $_GET['duration'] ?? (string) ($cfg['durations'][1] ?? $cfg['durations'][0]),
    'time' => '', 'name' => '', 'email' => '', 'phone' => '', 'note' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cfg['enabled']) {
    foreach ($old as $k => $_) {
        $old[$k] = post($k, $k === 'note' ? 1000 : 190);
    }
    $guests = filter_var($old['guests'], FILTER_VALIDATE_INT);
    $dur = (int) $old['duration'];
    if (!csrf_valid()) {
        $errors['_'] = t('err.csrf');
    } elseif (post('website') !== '') {
        redirect('rezervace');
    } elseif (!recaptcha_ok('table')) {
        $errors['_'] = t('err.recaptcha');
    } else {
        if (!booking_date_ok($old['date'])) $errors['date'] = t('tb.err_date');
        if ($guests === false || $guests < 1 || $guests > $cfg['max_guests']) $errors['guests'] = t('err.guests', ['n' => $cfg['max_guests']]);
        if (!in_array($dur, $cfg['durations'], true)) $errors['duration'] = t('err.required');
        if ($old['time'] === '') $errors['time'] = t('tb.err_time');
        if ($old['name'] === '') $errors['name'] = t('err.required');
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = t('err.email');
        if ($old['phone'] === '') $errors['phone'] = t('err.required');
        if (empty($_POST['consent'])) $errors['consent'] = t('err.consent');

        if (!$errors) {
            // re-check availability inside a write transaction (no double booking)
            $pdo = db();
            is_mysql() ? $pdo->beginTransaction() : $pdo->exec('BEGIN IMMEDIATE');
            try {
                if (is_mysql()) {
                    q('SELECT id FROM table_bookings WHERE date = ? FOR UPDATE', [$old['date']]);
                }
                $slot = array_values(array_filter(table_slots($old['date'], $dur, $guests), fn($s) => $s['time'] === $old['time']));
                if (!$slot || !$slot[0]['ok']) {
                    $errors['time'] = t('tb.err_full');
                } else {
                    db_insert('table_bookings', [
                        'date' => $old['date'], 'time' => $old['time'], 'duration' => $dur, 'guests' => $guests,
                        'name' => $old['name'], 'email' => $old['email'], 'phone' => $old['phone'], 'note' => $old['note'],
                        'status' => 'new', 'lang' => lang(), 'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
                is_mysql() ? $pdo->commit() : $pdo->exec('COMMIT');
            } catch (Throwable $ex) {
                is_mysql() ? $pdo->rollBack() : $pdo->exec('ROLLBACK');
                throw $ex;
            }
        }

        if (!$errors) {
            $end = min_to_hm(hm_to_min($old['time']) + $dur);
            $vars = ['date' => fmt_date($old['date']), 'time' => $old['time'] . ' – ' . $end, 'guests' => $guests];
            send_mail($old['email'], t('tb.mail_subject', $vars), t('tb.mail_body', $vars));
            notify_admins('table', "Nová rezervace stolu: {$old['date']} {$old['time']}–$end, $guests os.",
                "Datum: {$old['date']}\nČas: {$old['time']} – $end\nPočet osob: $guests\nJméno: {$old['name']}\nE-mail: {$old['email']}\nTelefon: {$old['phone']}\nPoznámka: {$old['note']}\n",
                $old['email'], 'tables?from=' . $old['date']);
            flash('success', t('tb.ok', $vars + ['name' => $old['name']]));
            redirect('rezervace');
        }
    }
}

if (!booking_date_ok((string) $old['date'])) {
    $old['date'] = booking_next_date();
}
$selGuests = max(1, min($cfg['max_guests'], (int) $old['guests']));
$selDur = in_array((int) $old['duration'], $cfg['durations'], true) ? (int) $old['duration'] : $cfg['durations'][0];
$slots = table_slots($old['date'], $selDur, $selGuests);

$active = 'booking';
$title = t('tb.title');
$field = fn(string $n) => isset($errors[$n]) ? ' aria-invalid="true" aria-describedby="err-' . $n . '"' : '';
$err = fn(string $n) => isset($errors[$n]) ? '<span class="field-error" id="err-' . $n . '">' . e($errors[$n]) . '</span>' : '';

require ROOT . '/inc/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <h1 class="h1"><?= e(t('tb.title')) ?></h1>
    <p class="lead"><?= e(t('tb.lead')) ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap event-detail">
    <div class="card booking-card">
      <?php if (!$cfg['enabled']): ?>
        <p><?= e(t('tb.disabled')) ?></p>
        <?php if (cfg('phone')): ?><p><?= protected_contact('phone') ?></p><?php endif; ?>
      <?php else: ?>
      <?php if ($errors): ?><div class="alert alert-error" role="alert"><?= e($errors['_'] ?? t('err.form')) ?></div><?php endif; ?>
      <form method="post" class="form" novalidate data-recaptcha="table" id="tb-form"
            data-slots-url="rezervace?slots=1" data-none="<?= e(t('tb.no_slots')) ?>" data-closed="<?= e(t('tb.closed_day')) ?>">
        <?= csrf_field() ?>
        <?= recaptcha_tags() ?>
        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <h2 class="step-h"><span>1</span><?= e(t('tb.step1')) ?></h2>
        <div class="field-row">
          <label class="field"><span><?= e(t('tb.date')) ?></span>
            <input type="date" name="date" required value="<?= e($old['date']) ?>" min="<?= today() ?>" max="<?= date('Y-m-d', strtotime('+' . $cfg['days_ahead'] . ' days')) ?>"<?= $field('date') ?>><?= $err('date') ?></label>
          <label class="field"><span><?= e(t('form.guests')) ?></span>
            <select name="guests"<?= $field('guests') ?>>
              <?php for ($g = 1; $g <= $cfg['max_guests']; $g++): ?><option value="<?= $g ?>"<?= $g === $selGuests ? ' selected' : '' ?>><?= $g ?></option><?php endfor; ?>
            </select><?= $err('guests') ?></label>
        </div>
        <fieldset class="chips"<?= $field('duration') ?>>
          <legend><?= e(t('tb.duration')) ?></legend>
          <?php foreach ($cfg['durations'] as $d): ?>
            <label class="chip"><input type="radio" name="duration" value="<?= $d ?>"<?= $d === $selDur ? ' checked' : '' ?>><span><?= e(fmt_duration($d)) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <p class="muted small"><?= e(t('tb.bigger', ['n' => $cfg['max_guests']])) ?><?php if (private_enabled()): ?> <a href="private"><?= e(t('nav.private')) ?> →</a><?php endif; ?></p>

        <h2 class="step-h"><span>2</span><?= e(t('tb.step2')) ?></h2>
        <fieldset class="chips time-chips" id="tb-times"<?= $field('time') ?>>
          <legend class="sr-only"><?= e(t('tb.time')) ?></legend>
          <?php if (!$slots): ?>
            <p class="muted"><?= e(booking_date_ok($old['date']) ? t('tb.no_slots') : t('tb.closed_day')) ?></p>
          <?php endif; ?>
          <?php foreach ($slots as $s): ?>
            <label class="chip<?= $s['ok'] ? '' : ' is-full' ?>"><input type="radio" name="time" value="<?= e($s['time']) ?>"<?= $s['ok'] ? '' : ' disabled' ?><?= $old['time'] === $s['time'] && $s['ok'] ? ' checked' : '' ?>><span><?= e($s['time']) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <?= $err('time') ?>

        <h2 class="step-h"><span>3</span><?= e(t('tb.step3')) ?></h2>
        <label class="field"><span><?= e(t('form.name')) ?></span>
          <input name="name" required maxlength="120" autocomplete="name" value="<?= e($old['name']) ?>"<?= $field('name') ?>><?= $err('name') ?></label>
        <div class="field-row">
          <label class="field"><span><?= e(t('form.email')) ?></span>
            <input name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($old['email']) ?>"<?= $field('email') ?>><?= $err('email') ?></label>
          <label class="field"><span><?= e(t('form.phone')) ?></span>
            <input name="phone" type="tel" required maxlength="40" autocomplete="tel" value="<?= e($old['phone']) ?>"<?= $field('phone') ?>><?= $err('phone') ?></label>
        </div>
        <label class="field"><span><?= e(t('form.note')) ?> <small>(<?= e(t('form.optional')) ?>)</small></span>
          <textarea name="note" rows="2" maxlength="1000" placeholder="<?= e(t('tb.note_ph')) ?>"><?= e($old['note']) ?></textarea></label>
        <label class="check"><input type="checkbox" name="consent" value="1"<?= !empty($_POST['consent']) ? ' checked' : '' ?><?= $field('consent') ?>>
          <span><?= e(t('form.consent')) ?> <a href="gdpr" target="_blank"><?= e(t('gdpr.more')) ?></a></span></label><?= $err('consent') ?>
        <button class="btn btn-block" type="submit"><?= e(t('tb.submit')) ?></button>
        <?php if (recaptcha_site_key()): ?><p class="recaptcha-note"><?= t('recaptcha.note') ?></p><?php endif; ?>
      </form>
      <?php endif; ?>
    </div>

    <aside class="tb-aside">
      <div class="card">
        <h2 class="h3"><?= e(t('info.hours')) ?></h2>
        <?= hours_html() ?>
      </div>
      <div class="private-art"><?= plum_visual('tb', 'plum-still') ?></div>
    </aside>
  </div>
</section>
<?php require ROOT . '/inc/footer.php';
