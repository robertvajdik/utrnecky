<?php
require __DIR__ . '/inc/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$ev = q_one('SELECT * FROM events WHERE id = ? AND published = 1', [$id]);
if (!$ev) {
    not_found();
}
$open = $ev['date'] >= today();
$maxPer = (int) cfg('max_guests_per_booking');
$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'guests' => '2', 'note' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $open) {
    foreach ($old as $k => $_) {
        $old[$k] = post($k, $k === 'note' ? 1000 : 190);
    }
    if (!csrf_valid()) {
        $errors['_'] = t('err.csrf');
    } elseif (post('website') !== '') {
        redirect("event?id=$id"); // honeypot
    } elseif (!recaptcha_ok('booking')) {
        $errors['_'] = t('err.recaptcha');
    } else {
        $guests = filter_var($old['guests'], FILTER_VALIDATE_INT);
        if ($old['name'] === '') $errors['name'] = t('err.required');
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = t('err.email');
        if ($guests === false || $guests < 1 || $guests > $maxPer) $errors['guests'] = t('err.guests', ['n' => $maxPer]);
        if (empty($_POST['consent'])) $errors['consent'] = t('err.consent');

        if (!$errors) {
            // Capacity check + insert inside one write transaction (no overbooking).
            $pdo = db();
            is_mysql() ? $pdo->beginTransaction() : $pdo->exec('BEGIN IMMEDIATE');
            try {
                if (is_mysql()) {
                    q('SELECT id FROM events WHERE id = ? FOR UPDATE', [$id]);
                }
                $left = (int) $ev['capacity'] - event_booked($id);
                if ($guests > $left) {
                    $errors['guests'] = t('err.capacity', ['n' => max(0, $left)]);
                } else {
                    db_insert('reservations', [
                        'event_id' => $id, 'name' => $old['name'], 'email' => $old['email'], 'phone' => $old['phone'],
                        'guests' => $guests, 'note' => $old['note'], 'status' => 'new', 'lang' => lang(),
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
                is_mysql() ? $pdo->commit() : $pdo->exec('COMMIT');
            } catch (Throwable $ex) {
                is_mysql() ? $pdo->rollBack() : $pdo->exec('ROLLBACK');
                throw $ex;
            }
        }

        if (!$errors) {
            $vars = ['event' => loc($ev, 'title'), 'date' => fmt_date($ev['date']), 'time' => fmt_time_range($ev), 'guests' => $guests];
            send_mail($old['email'], t('mail.booking.subject', $vars), t('mail.booking.body', $vars));
            notify_admins('event', "Nová rezervace na akci: {$ev['title_cs']} ({$guests} os.)",
                "Akce: {$ev['title_cs']} – {$ev['date']}\nJméno: {$old['name']}\nE-mail: {$old['email']}\nTelefon: {$old['phone']}\nPočet osob: $guests\nPoznámka: {$old['note']}\n",
                $old['email'], "reservations?event=$id");
            flash('success', t('ok.booking', ['name' => $old['name'], 'guests' => $guests]));
            redirect("event?id=$id");
        }
    }
}

$ev['booked'] = event_booked($id);
$evPhotos = gallery_photos(0, $id);
$left = seats_left($ev);
$cat = in_array($ev['category'], EVENT_CATEGORIES, true) ? $ev['category'] : 'other';
$active = 'events';
$title = loc($ev, 'title');
$metaDesc = loc($ev, 'desc');
$seoKey = 'event';
$jsonld = [ld_event($ev)];

$field = function (string $name) use ($errors): string {
    return isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="err-' . $name . '"' : '';
};
$err = function (string $name) use ($errors): string {
    return isset($errors[$name]) ? '<span class="field-error" id="err-' . $name . '">' . e($errors[$name]) . '</span>' : '';
};

require ROOT . '/inc/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <a class="back" href="events"><?= e(t('events.back')) ?></a>
    <span class="tag tag-light"><?= e(t('cat.' . $cat)) ?></span>
    <h1 class="h1"><?= e(loc($ev, 'title')) ?></h1>
  </div>
</section>

<section class="section">
  <div class="wrap event-detail">
    <div class="event-info">
      <dl class="facts">
        <div><dt><?= e(t('events.date')) ?></dt><dd><?= e(fmt_date($ev['date'])) ?></dd></div>
        <?php if (fmt_time_range($ev)): ?><div><dt><?= e(t('events.time')) ?></dt><dd><?= e(fmt_time_range($ev)) ?></dd></div><?php endif; ?>
        <?php if ($ev['price'] !== ''): ?><div><dt><?= e(t('events.price')) ?></dt><dd><?= e($ev['price']) ?></dd></div><?php endif; ?>
      </dl>
      <div class="prose"><?= nl2br(e(loc($ev, 'desc'))) ?></div>
    </div>

    <aside class="card booking">
      <h2 class="h3"><?= e(t('events.form_title')) ?></h2>
      <?php if (!$open): ?>
        <p><?= e(t('events.closed')) ?></p>
      <?php elseif ($left <= 0): ?>
        <p class="seats full"><?= e(t('events.sold_out')) ?></p>
        <?php if (private_enabled()): ?><p><a href="private"><?= e(t('nav.private')) ?> →</a></p><?php endif; ?>
      <?php else: ?>
        <p class="seats"><?= e(t('events.seats_left', ['n' => $left])) ?></p>
        <?php if ($errors): ?><div class="alert alert-error" role="alert"><?= e($errors['_'] ?? t('err.form')) ?></div><?php endif; ?>
        <form method="post" class="form" novalidate data-recaptcha="booking">
          <?= recaptcha_tags() ?>
          <?= csrf_field() ?>
          <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <label class="field"><span><?= e(t('form.name')) ?></span>
            <input name="name" required maxlength="120" autocomplete="name" value="<?= e($old['name']) ?>"<?= $field('name') ?>><?= $err('name') ?></label>
          <label class="field"><span><?= e(t('form.email')) ?></span>
            <input name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($old['email']) ?>"<?= $field('email') ?>><?= $err('email') ?></label>
          <div class="field-row">
            <label class="field"><span><?= e(t('form.phone')) ?> <small>(<?= e(t('form.optional')) ?>)</small></span>
              <input name="phone" type="tel" maxlength="40" autocomplete="tel" value="<?= e($old['phone']) ?>"></label>
            <label class="field"><span><?= e(t('form.guests')) ?></span>
              <input name="guests" type="number" min="1" max="<?= min($maxPer, $left) ?>" required value="<?= e($old['guests']) ?>"<?= $field('guests') ?>><?= $err('guests') ?></label>
          </div>
          <label class="field"><span><?= e(t('form.note')) ?> <small>(<?= e(t('form.optional')) ?>)</small></span>
            <textarea name="note" rows="3" maxlength="1000" placeholder="<?= e(t('form.note_ph')) ?>"><?= e($old['note']) ?></textarea></label>
          <label class="check"><input type="checkbox" name="consent" value="1"<?= !empty($_POST['consent']) ? ' checked' : '' ?><?= $field('consent') ?>>
            <span><?= e(t('form.consent')) ?> <a href="gdpr" target="_blank"><?= e(t('gdpr.more')) ?></a></span></label><?= $err('consent') ?>
          <button class="btn btn-block" type="submit"><?= e(t('form.submit_booking')) ?></button>
          <?php if (recaptcha_site_key()): ?><p class="recaptcha-note"><?= t('recaptcha.note') ?></p><?php endif; ?>
        </form>
      <?php endif; ?>
    </aside>
  </div>
</section>
<?php if ($evPhotos): ?>
<section class="section event-photos">
  <div class="wrap">
    <div class="gal-album-head">
      <h2 class="h2"><?= e(t('gal.event_photos')) ?></h2>
      <?= share_button(gallery_album_url((string) $id), loc($ev, 'title') . ' · ' . cfg('site_name')) ?>
    </div>
    <ul class="gallery" data-lightbox>
      <?php foreach ($evPhotos as $i => $p): $cap = loc($p, 'caption'); ?>
        <li>
          <a href="<?= e($p['file']) ?>" data-index="<?= $i ?>" data-id="<?= (int) $p['id'] ?>" data-caption="<?= e($cap) ?>" data-share="<?= e(gallery_share_url((int) $p['id'])) ?>">
            <img src="<?= e($p['thumb']) ?>" alt="<?= e($cap !== '' ? $cap : loc($ev, 'title') . ' – ' . t('gal.photo', ['n' => $i + 1])) ?>" loading="lazy" decoding="async"
                 width="<?= (int) $p['width'] ?>" height="<?= (int) $p['height'] ?>">
            <?php if ($cap !== ''): ?><span class="gallery-cap"><?= e($cap) ?></span><?php endif; ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php require ROOT . '/inc/lightbox.php'; ?>
<?php endif; ?>
<?php require ROOT . '/inc/footer.php';
