<?php
require __DIR__ . '/inc/bootstrap.php';

$vc = voucher_cfg();
if (!$vc['enabled']) {
    not_found();
}
$canTransfer = $vc['account'] !== '';
// without a bank account in the settings vouchers are paid and collected in the shop
$deliveries = $canTransfer ? VOUCHER_DELIVERY : ['pickup'];
$errors = [];
$old = ['amount' => (string) ($_GET['amount'] ?? $vc['amounts'][0]), 'qty' => '1', 'delivery' => $deliveries[0], 'payment' => $canTransfer ? 'transfer' : 'shop',
        'name' => '', 'email' => '', 'phone' => '', 'recipient' => '', 'dedication' => '', 'note' => ''];

// thank-you page after the order (only for the order placed in this session)
$done = null;
if (isset($_GET['ok']) && (int) $_GET['ok'] === (int) ($_SESSION['voucher_done'] ?? 0)) {
    $done = q_one('SELECT * FROM vouchers WHERE id = ?', [(int) $_GET['ok']]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = post($k, in_array($k, ['note', 'dedication'], true) ? 300 : 190);
    }
    if (!csrf_valid()) {
        $errors['_'] = t('err.csrf');
    } elseif (post('website') !== '') {
        redirect('poukazy');
    } elseif (!recaptcha_ok('voucher')) {
        $errors['_'] = t('err.recaptcha');
    } else {
        $amount = (int) $old['amount'];
        $qty = filter_var($old['qty'], FILTER_VALIDATE_INT);
        if (!in_array($amount, $vc['amounts'], true)) $errors['amount'] = t('err.voucher_amount');
        if ($qty === false || $qty < 1 || $qty > $vc['max_qty']) $errors['qty'] = t('err.voucher_qty', ['n' => $vc['max_qty']]);
        if (!in_array($old['delivery'], $deliveries, true)) $errors['delivery'] = t('err.required');
        if (!in_array($old['payment'], VOUCHER_PAYMENT, true) || ($old['payment'] === 'transfer' && !$canTransfer)) $errors['payment'] = t('err.required');
        // an e-mailed voucher has to be paid in advance
        if ($old['delivery'] === 'email' && $old['payment'] === 'shop') $errors['payment'] = t('err.voucher_pay_email');
        if ($old['name'] === '') $errors['name'] = t('err.required');
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = t('err.email');
        if (empty($_POST['consent'])) $errors['consent'] = t('err.voucher_consent');

        if (!$errors) {
            $codes = [];
            for ($i = 0; $i < $qty; $i++) {
                $codes[] = voucher_new_code();
            }
            $id = db_insert('vouchers', [
                'vs' => voucher_new_vs(),
                'amount' => $amount, 'qty' => $qty, 'codes' => implode("\n", $codes), 'token' => bin2hex(random_bytes(16)),
                'delivery' => $old['delivery'], 'payment' => $old['payment'],
                'name' => $old['name'], 'email' => $old['email'], 'phone' => $old['phone'],
                'recipient' => mb_substr($old['recipient'], 0, 120), 'dedication' => $old['dedication'], 'note' => $old['note'],
                'redeemed' => '', 'status' => 'new', 'lang' => lang(), 'created_at' => date('Y-m-d H:i:s'),
            ]);
            $v = q_one('SELECT * FROM vouchers WHERE id = ?', [$id]);
            $vars = [
                'qty' => $qty, 'amount' => fmt_price($amount), 'total' => fmt_price(voucher_total($v)), 'vs' => voucher_vs($v),
                'delivery' => t('voucher.delivery_' . $v['delivery']), 'pay' => voucher_pay_text($v, lang()),
            ];
            if (!send_mail($old['email'], t('mail.voucher.subject', $vars), t('mail.voucher.body', $vars))) {
                mail_log("poukaz č. {$vars['vs']}: potvrzení zákazníkovi se nepodařilo odeslat");
            }
            $sentAdmins = notify_admins('voucher', "Objednávka poukazu: {$qty} × " . fmt_price($amount) . ' – ' . $old['name'],
                "Objednávka č. {$vars['vs']}\nPoukaz: {$qty} × " . fmt_price($amount) . " = {$vars['total']}\n"
                . 'Doručení: ' . ($v['delivery'] === 'email' ? 'e-mailem (k tisku)' : 'vyzvednutí ve vinotéce') . "\n"
                . 'Platba: ' . ($v['payment'] === 'transfer' ? "převodem, VS {$vars['vs']}" : 'na místě při vyzvednutí') . "\n"
                . "Jméno: {$old['name']}\nE-mail: {$old['email']}\nTelefon: {$old['phone']}\n"
                . ($old['recipient'] !== '' ? "Pro koho: {$old['recipient']}\n" : '')
                . ($old['dedication'] !== '' ? "Vzkaz na poukaz: {$old['dedication']}\n" : '')
                . ($old['note'] !== '' ? "\n{$old['note']}\n" : ''),
                $old['email'], 'vouchers#v' . $id);
            if (!$sentAdmins) {
                mail_log("poukaz č. {$vars['vs']}: notifikace správcům neodešla (žádný příjemce, vypnutý typ nebo chyba odeslání)");
            }
            $_SESSION['voucher_done'] = $id;
            redirect('poukazy?ok=' . $id);
        }
    }
}

$active = 'vouchers';
$title = t('voucher.title');
$field = fn(string $n) => isset($errors[$n]) ? ' aria-invalid="true" aria-describedby="err-' . $n . '"' : '';
$err = fn(string $n) => isset($errors[$n]) ? '<span class="field-error" id="err-' . $n . '">' . e($errors[$n]) . '</span>' : '';

require ROOT . '/inc/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <h1 class="h1"><?= e(t('voucher.title')) ?></h1>
    <p class="lead"><?= e(t('voucher.lead')) ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap event-detail">
    <div>
      <div class="voucher-preview" aria-hidden="true">
        <span class="vp-kicker"><?= e(t('voucher.card_kicker')) ?></span>
        <span class="vp-amount"><?= e(fmt_price((int) ($done['amount'] ?? $old['amount']) ?: $vc['amounts'][0])) ?></span>
        <span class="vp-for" data-vp-for><?= $old['recipient'] !== '' ? e(t('vprint.for')) . ': ' . e($old['recipient']) : '' ?></span>
        <span class="vp-msg" data-vp-msg><?= e($old['dedication']) ?></span>
        <span class="vp-brand"><?= e(cfg('site_name')) ?></span>
      </div>
      <ul class="checklist">
        <li><?= e(t('voucher.p1')) ?></li>
        <li><?= e(t('voucher.p2', ['n' => $vc['months']])) ?></li>
        <li><?= e(t('voucher.p3')) ?></li>
      </ul>
    </div>

    <div class="card booking">
    <?php if ($done): ?>
      <h2 class="h3"><?= e(t('voucher.thanks')) ?></h2>
      <p><?= e(t('voucher.thanks_text', ['qty' => (int) $done['qty'], 'amount' => fmt_price((int) $done['amount']), 'email' => $done['email']])) ?></p>
      <?= voucher_qr_html($done) ?>
      <div class="voucher-pay"><?= nl2br(e(voucher_pay_text($done, lang(), false))) ?></div>
      <p class="muted small"><?= e(t('voucher.thanks_' . $done['delivery'])) ?></p>
      <p><a class="link" href="./"><?= e(t('nav.home')) ?> →</a></p>
    <?php else: ?>
      <h2 class="h3"><?= e(t('voucher.form')) ?></h2>
      <?php if ($errors): ?><div class="alert alert-error" role="alert"><?= e($errors['_'] ?? t('err.form')) ?></div><?php endif; ?>
      <form method="post" class="form" novalidate data-recaptcha="voucher">
        <?= recaptcha_tags() ?>
        <?= csrf_field() ?>
        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <fieldset class="field radio-set voucher-amounts"<?= $field('amount') ?>>
          <legend><?= e(t('voucher.amount')) ?></legend>
          <?php foreach ($vc['amounts'] as $a): ?>
            <label class="radio"><input type="radio" name="amount" value="<?= $a ?>"<?= (int) $old['amount'] === $a ? ' checked' : '' ?>><span><?= e(fmt_price($a)) ?></span></label>
          <?php endforeach; ?>
          <?= $err('amount') ?>
        </fieldset>
        <label class="field field-qty"><span><?= e(t('voucher.qty')) ?></span>
          <input name="qty" type="number" min="1" max="<?= $vc['max_qty'] ?>" required value="<?= e($old['qty']) ?>"<?= $field('qty') ?>><?= $err('qty') ?></label>
        <fieldset class="field radio-set"<?= $field('delivery') ?>>
          <legend><?= e(t('voucher.delivery')) ?></legend>
          <?php foreach ($deliveries as $d): ?>
            <label class="radio"><input type="radio" name="delivery" value="<?= $d ?>"<?= $old['delivery'] === $d ? ' checked' : '' ?>><span><?= e(t('voucher.delivery_' . $d)) ?></span></label>
          <?php endforeach; ?>
          <?= $err('delivery') ?>
        </fieldset>
        <fieldset class="field radio-set"<?= $field('payment') ?>>
          <legend><?= e(t('voucher.payment')) ?></legend>
          <?php if ($canTransfer): ?>
            <label class="radio"><input type="radio" name="payment" value="transfer"<?= $old['payment'] === 'transfer' ? ' checked' : '' ?>><span><?= e(t('voucher.payment_transfer')) ?></span></label>
          <?php endif; ?>
          <label class="radio"><input type="radio" name="payment" value="shop"<?= $old['payment'] === 'shop' ? ' checked' : '' ?>><span><?= e(t('voucher.payment_shop')) ?></span></label>
          <?= $err('payment') ?>
        </fieldset>
        <label class="field"><span><?= e(t('voucher.recipient')) ?> <small>(<?= e(t('form.optional')) ?>)</small></span>
          <input name="recipient" data-for-label="<?= e(t('vprint.for')) ?>" maxlength="120" placeholder="<?= e(t('voucher.recipient_ph')) ?>" value="<?= e($old['recipient']) ?>"></label>
        <label class="field"><span><?= e(t('voucher.dedication')) ?> <small>(<?= e(t('form.optional')) ?>)</small></span>
          <textarea name="dedication" rows="3" maxlength="300" aria-describedby="ded-hint" placeholder="<?= e(t('voucher.dedication_ph')) ?>"><?= e($old['dedication']) ?></textarea>
          <small class="field-hint" id="ded-hint" data-tpl="<?= e(t('voucher.dedication_hint')) ?>"><?= e(t('voucher.dedication_hint', ['n' => 300 - mb_strlen($old['dedication'])])) ?></small></label>
        <label class="field"><span><?= e(t('form.name')) ?></span>
          <input name="name" required maxlength="120" autocomplete="name" value="<?= e($old['name']) ?>"<?= $field('name') ?>><?= $err('name') ?></label>
        <div class="field-row">
          <label class="field"><span><?= e(t('form.email')) ?></span>
            <input name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($old['email']) ?>"<?= $field('email') ?>><?= $err('email') ?></label>
          <label class="field"><span><?= e(t('form.phone')) ?> <small>(<?= e(t('form.optional')) ?>)</small></span>
            <input name="phone" type="tel" maxlength="40" autocomplete="tel" value="<?= e($old['phone']) ?>"></label>
        </div>
        <label class="field"><span><?= e(t('form.note')) ?> <small>(<?= e(t('form.optional')) ?>)</small></span>
          <textarea name="note" rows="2" maxlength="300"><?= e($old['note']) ?></textarea></label>
        <label class="check"><input type="checkbox" name="consent" value="1"<?= !empty($_POST['consent']) ? ' checked' : '' ?><?= $field('consent') ?>>
          <span><?= e(t('voucher.consent')) ?> <a href="gdpr" target="_blank"><?= e(t('gdpr.more')) ?></a></span></label><?= $err('consent') ?>
        <p class="voucher-total" data-voucher-total data-tpl="<?= e(t('voucher.total')) ?>" aria-live="polite"></p>
        <button class="btn btn-block" type="submit"><?= e(t('voucher.submit')) ?></button>
        <?php if (recaptcha_site_key()): ?><p class="recaptcha-note"><?= t('recaptcha.note') ?></p><?php endif; ?>
      </form>
    <?php endif; ?>
    </div>
  </div>
</section>
<?php require ROOT . '/inc/footer.php';
