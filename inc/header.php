<?php
/** @var string|null $title  @var string|null $active */
require_once ROOT . '/inc/plum.php';
$title  = $title ?? null;
$active = $active ?? '';
$nav = [
    'home'    => ['./', t('nav.home')],
    'booking' => ['rezervace', t('nav.booking')],
    'menu'    => ['menu', t('nav.menu')],
    'events'  => ['events', t('nav.events')],
    'private' => ['private', t('nav.private')],
    'vouchers' => ['poukazy', t('nav.vouchers')],
    'gallery' => ['galerie', t('nav.gallery')],
    'contact' => ['./#kontakt', t('nav.contact')],
];
if (!private_enabled()) {
    unset($nav['private']);
}
if (!voucher_cfg()['enabled']) {
    unset($nav['vouchers']);
}
if (!q_val('SELECT COUNT(*) FROM gallery')) {
    unset($nav['gallery']); // shown once the first photo is uploaded
}
$selfPath = preg_replace('/\.php$/', '', basename($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
$selfQuery = $_GET;
unset($selfQuery['lang']);
$selfUrl = site_url() . '/' . ($selfPath === 'index' ? '' : $selfPath) . ($selfQuery ? '?' . http_build_query($selfQuery) : '');
$notice = closure_notice();
$seoKey = $seoKey ?? ($active ?: 'other');
$seo = seo_meta($seoKey, $title, $metaDesc ?? null);
// a page can set its own share preview (gallery photo / album): $ogImage = ['url', 'w', 'h'], $ogTitle
$seo['image_w'] = 800;
$seo['image_h'] = 800;
if (!empty($ogImage['url'])) {
    $seo['image'] = $ogImage['url'];
    $seo['image_w'] = (int) ($ogImage['w'] ?? 0) ?: 800;
    $seo['image_h'] = (int) ($ogImage['h'] ?? 0) ?: 800;
}
if (!empty($ogTitle)) {
    $seo['og_title'] = $ogTitle;
}
$canonical = with_lang($selfUrl, lang());
?>
<!doctype html>
<html lang="<?= lang() ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($seo['title']) ?></title>
  <meta name="description" content="<?= e($seo['description']) ?>">
  <?php if ($seo['keywords'] !== ''): ?><meta name="keywords" content="<?= e($seo['keywords']) ?>"><?php endif; ?>
  <meta name="author" content="Ing. Robert Vajdík">
  <meta name="robots" content="<?= e($seo['robots']) ?>">
  <?php if (seo_gsc_code()): ?><meta name="google-site-verification" content="<?= e(seo_gsc_code()) ?>"><?php endif; ?>
  <meta property="og:type" content="<?= $seoKey === 'event' ? 'article' : 'website' ?>">
  <meta property="og:site_name" content="<?= e(cfg('site_name')) ?>">
  <meta property="og:title" content="<?= e($seo['og_title']) ?>">
  <meta property="og:description" content="<?= e($seo['description']) ?>">
  <meta property="og:url" content="<?= e($canonical) ?>">
  <meta property="og:image" content="<?= e($seo['image']) ?>">
  <meta property="og:image:width" content="<?= (int) $seo['image_w'] ?>">
  <meta property="og:image:height" content="<?= (int) $seo['image_h'] ?>">
  <meta property="og:locale" content="<?= lang() === 'en' ? 'en_GB' : 'cs_CZ' ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="theme-color" content="#0b1636">
  <meta name="format-detection" content="telephone=no">
  <?php foreach (LANGS as $l): ?>
  <link rel="alternate" hreflang="<?= $l ?>" href="<?= e(with_lang($selfUrl, $l)) ?>">
  <?php endforeach; ?>
  <link rel="alternate" hreflang="x-default" href="<?= e(with_lang($selfUrl, 'cs')) ?>">
  <link rel="canonical" href="<?= e($canonical) ?>">
  <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
  <link rel="apple-touch-icon" sizes="180x180" href="assets/apple-touch-icon.png">
  <meta name="apple-mobile-web-app-title" content="<?= e(cfg('site_name')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Great+Vibes&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css?v=38">
  <?= json_ld(ld_business()) ?>
  <?php foreach ($jsonld ?? [] as $ld) echo json_ld($ld); ?>
</head>
<body class="page-<?= e($active ?: 'other') ?>"<?= ga_id() ? ' data-ga="' . e(ga_id()) . '"' : '' ?>>
<a class="skip" href="#main"><?= e(t('skip')) ?></a>
<?php if (setting('maint_on')): ?>
  <div class="closure-bar is-active" role="status"><div class="wrap"><?= e(t('maint.admin_bar')) ?> <a href="admin/settings#pripravujeme" style="color:inherit">Nastavení</a></div></div>
<?php endif; ?>
<?php if ($notice): ?>
  <div class="closure-bar<?= $notice['active'] ? ' is-active' : '' ?>" role="status"><div class="wrap"><?= e(closure_text($notice)) ?></div></div>
<?php endif; ?>
<header class="site-header">
  <div class="wrap header-inner">
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
      <span class="nav-toggle-bar"></span><span class="sr-only"><?= e(t('menu.toggle')) ?></span>
    </button>
    <a class="brand" href="./">
      <img class="brand-logo" src="assets/img/logo-480.png" width="480" height="189" alt="<?= e(cfg('site_name')) ?>">
    </a>
    <nav id="site-nav" class="nav" aria-label="<?= e(t('menu.toggle')) ?>">
      <div class="nav-drawer-head">
        <img class="brand-logo" src="assets/img/logo-480.png" width="480" height="189" alt="" aria-hidden="true">
        <button class="nav-close" type="button" aria-label="<?= e(t('nav.close')) ?>">×</button>
      </div>
      <?php foreach ($nav as $key => [$href, $label]): ?>
        <a class="nav-link" href="<?= e($href) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <span class="lang-switch">
        <?php foreach (LANGS as $l): ?>
          <a href="<?= e(lang_url($l)) ?>" hreflang="<?= $l ?>"<?= lang() === $l ? ' class="is-active" aria-current="true"' : '' ?>><?= strtoupper($l) ?></a>
        <?php endforeach; ?>
      </span>
      <?= social_links('nav-social') ?>
      <div class="nav-drawer-foot"><?= hours_html('hours hours-sm') ?></div>
    </nav>
    <div class="nav-overlay" hidden></div>
  </div>
</header>
<main id="main">
<?php foreach (flashes() as [$type, $msg]): ?>
  <div class="wrap"><div class="alert alert-<?= e($type) ?>" role="status"><?= e($msg) ?></div></div>
<?php endforeach; ?>
