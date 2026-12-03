<?php
/**
 * "Web připravujeme" page – shown to visitors while maintenance mode is on (admin → Nastavení).
 * Logged-in admins and the administration itself are not affected.
 */
http_response_code(503);
header('Retry-After: 86400');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$msg = trim((string) setting('maint_msg_' . lang(), ''));
$mapQ = map_target();
?>
<!doctype html>
<html lang="<?= lang() ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(cfg('site_name')) ?> – <?= e(t('maint.title')) ?></title>
  <meta name="robots" content="noindex">
  <meta name="theme-color" content="#0b1636">
  <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
  <link rel="apple-touch-icon" sizes="180x180" href="assets/apple-touch-icon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Great+Vibes&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css?v=38">
  <style>
    body.page-maint { background: var(--cream); min-height: 100vh; display: flex; flex-direction: column; }
    .maint { flex: 1; display: grid; align-content: center; padding: clamp(2rem, 6vw, 4rem) 0; }
    .maint-head { text-align: center; margin-bottom: clamp(1.6rem, 4vw, 2.6rem); }
    .maint-logo { width: min(320px, 70vw); height: auto; margin: 0 auto 1.2rem; display: block; }
    .maint-script { font: 400 clamp(1.8rem, 5vw, 2.6rem)/1 var(--script); color: var(--blue-600); margin: 0 0 .3rem; }
    .maint-head .lead { margin: .8rem auto 0; }
    .maint-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr); gap: clamp(1.2rem, 3vw, 2rem); align-items: stretch; }
    .maint-card { background: #fff; border-radius: var(--radius); box-shadow: var(--shadow); padding: clamp(1.2rem, 3vw, 1.8rem); }
    .maint-card .contact-actions { display: flex; flex-wrap: wrap; gap: .6rem; margin-top: 1rem; }
    .maint-lang { text-align: center; margin-top: 1.6rem; font-size: .9rem; }
    .maint-lang a { margin: 0 .35rem; }
    @media (max-width: 760px) { .maint-grid { grid-template-columns: 1fr; } }
  </style>
</head>
<body class="page-maint">
<main class="maint">
  <div class="wrap">
    <header class="maint-head">
      <img class="maint-logo" src="assets/img/logo-480.png" width="480" height="189" alt="<?= e(cfg('site_name')) ?>">
      <p class="maint-script"><?= e(t('maint.script')) ?></p>
      <h1 class="h1"><?= e(t('maint.title')) ?></h1>
      <p class="lead"><?= e($msg !== '' ? $msg : t('maint.text')) ?></p>
    </header>

    <div class="maint-grid">
      <div class="maint-card">
        <h2 class="h3"><?= e(t('map.title')) ?></h2>
        <p class="contact-line"><strong><?= e(cfg('site_name')) ?></strong><br><?= address_html() ?></p>
        <?php if (cfg('phone')): ?><p class="contact-line"><?= protected_contact('phone') ?></p><?php endif; ?>
        <?php if (cfg('email')): ?><p class="contact-line"><?= protected_contact('email') ?></p><?php endif; ?>
        <h3 class="footer-h contact-h"><?= e(t('info.hours')) ?></h3>
        <?= hours_html() ?>
        <div class="contact-actions">
          <a class="btn" href="<?= e(map_route_url()) ?>" target="_blank" rel="noopener"><?= e(t('map.navigate')) ?></a>
          <a class="btn btn-outline" href="<?= e(map_place_url()) ?>" target="_blank" rel="noopener"><?= e(t('map.open')) ?></a>
        </div>
        <?= social_links('contact-social') ?>
      </div>
      <div class="map">
        <iframe title="<?= e(t('map.title')) ?>" src="https://maps.google.com/maps?q=<?= e($mapQ) ?>&amp;z=17&amp;output=embed&amp;hl=<?= lang() ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      </div>
    </div>

    <p class="maint-lang">
      <?php foreach (LANGS as $l): ?>
        <a href="?lang=<?= $l ?>"<?= lang() === $l ? ' aria-current="true"' : '' ?>><?= strtoupper($l) ?></a>
      <?php endforeach; ?>
    </p>
  </div>
</main>
<script src="assets/js/main.js?v=13" defer></script>
</body>
</html>
