<?php
require __DIR__ . '/inc/bootstrap.php';

if (!private_enabled()) {
    not_found();
}

$maxGuests = (int) cfg('max_guests_private');
$errors = [];
$old = ['type' => $_GET['type'] ?? 'christmas', 'date' => '', 'guests' => '', 'name' => '', 'email' => '', 'phone' => '', 'message' => '', 'catering' => ''];
if (!in_array($old['type'], INQUIRY_TYPES, true)) {
    $old['type'] = 'christmas';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = post($k, $k === 'message' ? 2000 : 190);
    }
    if (!csrf_valid()) {
        $errors['_'] = t('err.csrf');
    } elseif (post('website') !== '') {
        redirect('private');
    } elseif (!recaptcha_ok('inquiry')) {
        $errors['_'] = t('err.recaptcha');
    } else {
        $guests = filter_var($old['guests'], FILTER_VALIDATE_INT);
        $d = DateTime::createFromFormat('!Y-m-d', $old['date']);
        if (!in_array($old['type'], INQUIRY_TYPES, true)) $errors['type'] = t('err.required');
        if (!$d || $d->format('Y-m-d') !== $old['date'] || $old['date'] < today()) $errors['date'] = t('err.date');
        if ($guests === false || $guests < 1 || $guests > $maxGuests) $errors['guests'] = t('err.guests', ['n' => $maxGuests]);
        if (!in_array($old['catering'], ['yes', 'no'], true)) $errors['catering'] = t('err.catering');
        if ($old['name'] === '') $errors['name'] = t('err.required');
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = t('err.email');
        if (empty($_POST['consent'])) $errors['consent'] = t('err.consent');

        if (!$errors) {
            db_insert('inquiries', [
                'type' => $old['type'], 'date' => $old['date'], 'guests' => $guests,
                'name' => $old['name'], 'email' => $old['email'], 'phone' => $old['phone'],
                'message' => $old['message'], 'catering' => $old['catering'] === 'yes' ? 1 : 0, 'status' => 'new', 'lang' => lang(), 'created_at' => date('Y-m-d H:i:s'),
            ]);
            $vars = ['type' => t('type.' . $old['type']), 'date' => fmt_date($old['date']), 'guests' => $guests];
            send_mail($old['email'], t('mail.inquiry.subject'), t('mail.inquiry.body', $vars));
            notify_admins('inquiry', "Nová poptávka: {$vars['type']} – {$old['date']} ({$guests} os.)",
                "Typ: {$old['type']}\nDatum: {$old['date']}\nPočet osob: $guests\nCatering: " . ($old['catering'] === 'yes' ? 'ANO' : 'ne') . "\nJméno: {$old['name']}\nE-mail: {$old['email']}\nTelefon: {$old['phone']}\n\n{$old['message']}\n",
                $old['email'], 'inquiries');
            flash('success', t('ok.inquiry'));
            redirect('private');
        }
    }
}

$active = 'private';
$title = t('private.title');
$field = fn(string $n) => isset($errors[$n]) ? ' aria-invalid="true" aria-describedby="err-' . $n . '"' : '';
$err = fn(string $n) => isset($errors[$n]) ? '<span class="field-error" id="err-' . $n . '">' . e($errors[$n]) . '</span>' : '';

require ROOT . '/inc/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <h1 class="h1"><?= e(t('private.title')) ?></h1>
    <p class="lead"><?= e(t('private.lead')) ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap event-detail">
    <div>
      <dl class="facts private-facts">
        <div><dt><?= e(t('private.area')) ?></dt><dd><?= e(setting('private_area', '50')) ?> m²</dd></div>
        <div><dt><?= e(t('private.price')) ?></dt><dd><?= e(setting('private_price', '7 000 Kč')) ?></dd></div>
        <div><dt><?= e(t('private.catering')) ?></dt><dd><?= e(t('private.catering_opt')) ?></dd></div>
      </dl>
      <ul class="checklist">
        <li><?= e(t('private.p1')) ?></li>
        <li><?= e(t('private.p2')) ?></li>
        <li><?= e(t('private.p3')) ?></li>
      </ul>
      <div class="private-art"><?= plum_visual('pv', 'plum-still') ?></div>
    </div>

    <div class="card booking">
      <h2 class="h3"><?= e(t('private.form')) ?></h2>
      <?php if ($errors): ?><div class="alert alert-error" role="alert"><?= e($errors['_'] ?? t('err.form')) ?></div><?php endif; ?>
      <form method="post" class="form" novalidate data-recaptcha="inquiry">
        <?= recaptcha_tags() ?>
        <?= csrf_field() ?>
        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <label class="field"><span><?= e(t('form.type')) ?></span>
          <select name="type"<?= $field('type') ?>>
            <?php foreach (INQUIRY_TYPES as $tp): ?>
              <option value="<?= $tp ?>"<?= $old['type'] === $tp ? ' selected' : '' ?>><?= e(t('type.' . $tp)) ?></option>
            <?php endforeach; ?>
          </select><?= $err('type') ?></label>
        <div class="field-row">
          <label class="field"><span><?= e(t('form.date')) ?></span>
            <input name="date" type="date" min="<?= today() ?>" required value="<?= e($old['date']) ?>"<?= $field('date') ?>><?= $err('date') ?></label>
          <label class="field"><span><?= e(t('form.guests')) ?></span>
            <input name="guests" type="number" min="1" max="<?= $maxGuests ?>" required value="<?= e($old['guests']) ?>"<?= $field('guests') ?>><?= $err('guests') ?></label>
        </div>
        <label class="field"><span><?= e(t('form.name')) ?></span>
          <input name="name" required maxlength="120" autocomplete="name" value="<?= e($old['name']) ?>"<?= $field('name') ?>><?= $err('name') ?></label>
        <div class="field-row">
          <label class="field"><span><?= e(t('form.email')) ?></span>
            <input name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($old['email']) ?>"<?= $field('email') ?>><?= $err('email') ?></label>
          <label class="field"><span><?= e(t('form.phone')) ?> <small>(<?= e(t('form.optional')) ?>)</small></span>
            <input name="phone" type="tel" maxlength="40" autocomplete="tel" value="<?= e($old['phone']) ?>"></label>
        </div>
        <fieldset class="field radio-set"<?= $field('catering') ?>>
          <legend><?= e(t('form.catering')) ?></legend>
          <label class="radio"><input type="radio" name="catering" value="yes"<?= $old['catering'] === 'yes' ? ' checked' : '' ?>><span><?= e(t('form.catering_yes')) ?></span></label>
          <label class="radio"><input type="radio" name="catering" value="no"<?= $old['catering'] === 'no' ? ' checked' : '' ?>><span><?= e(t('form.catering_no')) ?></span></label>
          <?= $err('catering') ?>
        </fieldset>
        <label class="field"><span><?= e(t('form.message')) ?> <small>(<?= e(t('form.optional')) ?>)</small></span>
          <textarea name="message" rows="4" maxlength="2000" placeholder="<?= e(t('form.message_ph')) ?>"><?= e($old['message']) ?></textarea></label>
        <label class="check"><input type="checkbox" name="consent" value="1"<?= !empty($_POST['consent']) ? ' checked' : '' ?><?= $field('consent') ?>>
          <span><?= e(t('form.consent')) ?> <a href="gdpr" target="_blank"><?= e(t('gdpr.more')) ?></a></span></label><?= $err('consent') ?>
        <button class="btn btn-block" type="submit"><?= e(t('form.submit_inquiry')) ?></button>
        <?php if (recaptcha_site_key()): ?><p class="recaptcha-note"><?= t('recaptcha.note') ?></p><?php endif; ?>
      </form>
    </div>
  </div>
</section>
<?php require ROOT . '/inc/footer.php';
