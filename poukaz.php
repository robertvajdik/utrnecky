<?php
/* Printable gift voucher(s) – link from the e-mail: /poukaz?t=<token>. While unpaid it shows the QR payment. */
require __DIR__ . '/inc/bootstrap.php';

$token = (string) ($_GET['t'] ?? '');
$v = preg_match('/^[a-f0-9]{32}$/', $token) ? q_one('SELECT * FROM vouchers WHERE token = ?', [$token]) : null;
if (!$v) {
    not_found();
}
header('X-Robots-Tag: noindex, nofollow');
if (!isset($_GET['lang']) && in_array($v['lang'], LANGS, true)) {
    $_SESSION['lang'] = $v['lang'];
}
$isAdmin = !empty($_SESSION['admin_id']);
$ready = in_array($v['status'], ['paid', 'sent', 'redeemed'], true) || ($isAdmin && $v['status'] !== 'cancelled');
$used = voucher_redeemed($v);
$bw = !empty($_GET['bw']); // black & white print version
$modeUrl = fn(bool $b) => 'poukaz?' . http_build_query(['t' => $token] + ($b ? ['bw' => 1] : []));
$valid = $v['valid_until'] ?: date('Y-m-d', strtotime('+' . voucher_cfg()['months'] . ' months'));
?>
<!doctype html>
<html lang="<?= lang() ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e(t('vprint.title')) ?> · <?= e(cfg('site_name')) ?></title>
  <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Great+Vibes&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css?v=38">
</head>
<body class="vprint-page<?= $bw ? ' vprint-bw' : '' ?>">
<?php if (!$ready): ?>
  <main class="vprint-wait card">
    <img src="assets/img/logo-480.png" width="240" height="95" alt="<?= e(cfg('site_name')) ?>">
    <?php if ($v['status'] === 'cancelled'): ?>
      <p><?= e(t('vprint.cancelled')) ?></p>
    <?php else: ?>
      <p><?= e(t($v['payment'] === 'shop' ? 'vprint.pending_shop' : 'vprint.pending')) ?></p>
      <?= voucher_qr_html($v) ?>
      <div class="voucher-pay"><?= nl2br(e(voucher_pay_text($v, lang(), false))) ?></div>
    <?php endif; ?>
    <p><a class="link" href="./"><?= e(cfg('site_name')) ?> →</a></p>
  </main>
<?php else: ?>
  <div class="vprint-bar">
    <?php if ($isAdmin && !in_array($v['status'], ['paid', 'sent', 'redeemed'], true)): ?><span class="pill">Náhled – zatím nezaplaceno</span><?php endif; ?>
    <nav class="vprint-mode" aria-label="<?= e(t('vprint.mode')) ?>">
      <a href="<?= e($modeUrl(false)) ?>"<?= !$bw ? ' aria-current="true"' : '' ?>><?= e(t('vprint.color')) ?></a>
      <a href="<?= e($modeUrl(true)) ?>"<?= $bw ? ' aria-current="true"' : '' ?>><?= e(t('vprint.bw')) ?></a>
    </nav>
    <button class="btn" type="button" onclick="window.print()"><?= e(t('vprint.print')) ?></button>
  </div>
  <?php foreach (voucher_codes($v) as $code): ?>
  <article class="vprint<?= in_array($code, $used, true) ? ' is-used' : '' ?>">
    <div class="vprint-side"><?= plum_visual('vp' . substr(md5($code), 0, 6), 'plum-still') ?></div>
    <div class="vprint-main">
      <img class="vprint-logo" src="assets/img/logo-480.png" width="480" height="189" alt="<?= e(cfg('site_name')) ?>">
      <p class="vprint-kicker"><?= e(t('vprint.title')) ?></p>
      <p class="vprint-value"><small><?= e(t('vprint.value')) ?></small> <?= e(fmt_price((int) $v['amount'])) ?></p>
      <?php if ($v['recipient'] !== ''): ?><p class="vprint-for"><strong><?= e($v['recipient']) ?></strong></p><?php endif; ?>
      <?php if ($v['dedication'] !== ''): ?><p class="vprint-ded"><?= nl2br(e($v['dedication'])) ?></p><?php endif; ?>
      <dl class="vprint-meta">
        <div><dt><?= e(t('vprint.code')) ?></dt><dd class="vprint-code"><?= e($code) ?><?= in_array($code, $used, true) ? ' · ' . e(t('vprint.used')) : '' ?></dd></div>
        <div><dt><?= e(t('vprint.valid')) ?></dt><dd><?= e(fmt_date($valid)) ?></dd></div>
        <div><dt><?= e(t('vprint.where')) ?></dt><dd><?= e((string) cfg('address')) ?></dd></div>
      </dl>
    </div>
  </article>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
