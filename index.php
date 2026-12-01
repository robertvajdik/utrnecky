<?php
require __DIR__ . '/inc/bootstrap.php';

$active = 'home';
$title = null;
$events = upcoming_events(3);
$jsonld = array_map('ld_event', $events);
$today = today();
$closure = closure();
$todayHours = opening_hours()[(int) date('N')];
$isOpen = !$closure && $todayHours['open'];
// exact coordinates from config (pin is always right); fallback: street address only –
// with the bar name Google may pin the old listing instead of the new place
$geo = $GLOBALS['config']['geo'] ?? null;
$mapQ = $geo ? $geo['lat'] . ',' . $geo['lng'] : urlencode((string) cfg('address') ?: map_query());

require ROOT . '/inc/header.php';
?>
<section class="hero">
  <div class="hero-glow" aria-hidden="true"></div>
  <div class="wrap hero-inner">
    <div class="hero-logo">
      <h1 class="hero-title"><img class="hero-logo-img" src="assets/img/logo-1200.png" width="1200" height="471" alt="<?= e(cfg('site_name')) ?>" fetchpriority="high"></h1>
      <?= grape_divider('grape-hero') ?>
      <p class="hero-tag"><span><?= e(t('brand.tagline')) ?></span><span class="dot">·</span><span><?= e(t('hero.kicker')) ?></span></p>
    </div>
    <p class="hero-lead"><?= e(t('hero.lead')) ?></p>
    <div class="hero-cta">
      <a class="btn btn-light" href="rezervace"><?= e(t('hero.cta_table')) ?></a>
      <a class="btn btn-ghost" href="events"><?= e(t('hero.cta_events')) ?></a>
      <a class="btn btn-ghost" href="menu"><?= e(t('hero.cta_menu')) ?></a>
    </div>
  </div>
</section>

<section class="info-strip">
  <div class="wrap info-grid">
    <div class="info-card">
      <h2 class="info-h"><?= e(t('info.hours')) ?></h2>
      <?= hours_html('hours hours-dark') ?>
    </div>
    <div class="info-card today">
      <h2 class="info-h"><?= e(t('today.title')) ?> <span class="muted">· <?= e(fmt_date($today, false)) ?></span></h2>
      <?= weather_html() ?>
      <?php if ($closure): ?>
        <p class="today-status"><strong><?= e(closure_text($closure)) ?></strong></p>
      <?php elseif ($isOpen): ?>
        <p class="today-status"><?= e(t('today.open', ['from' => $todayHours['from'], 'to' => $todayHours['to']])) ?></p>
      <?php else: ?>
        <p class="today-status"><?= e(t('today.closed')) ?></p>
      <?php endif; ?>
      <?php if ($isOpen && beer_temp() !== ''): ?>
        <p class="today-beer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h10v12a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2z"/><path d="M15 10h2a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-2"/><path d="M5 7a2.5 2.5 0 0 1 2.5-3 3 3 0 0 1 5 0A2.5 2.5 0 0 1 15 7"/></svg><span><?= t('today.beer', ['t' => '<strong>' . e(beer_temp()) . '&nbsp;°C</strong>']) ?></span></p>
      <?php endif; ?>
      <p><?= e(t('today.offer')) ?></p>
      <p class="today-links">
        <a class="link" href="menu"><?= e(t('menu.title')) ?> →</a>
      </p>
    </div>
    <div class="info-card">
      <h2 class="info-h"><?= e(t('info.payment')) ?></h2>
      <ul class="pay-list">
        <li><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/></svg><?= e(t('pay.cash')) ?></li>
        <li><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/></svg><?= e(t('pay.card')) ?></li>
        <li><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM18 18h3v3h-3z"/></svg><?= e(t('pay.qr')) ?></li>
      </ul>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head">
      <div>
        <h2 class="h2"><?= e(t('events.title')) ?></h2>
        <p class="lead"><?= e(t('events.lead')) ?></p>
      </div>
      <a class="link" href="events"><?= e(t('events.all')) ?> →</a>
    </div>
    <?php if (!$events): ?>
      <p class="empty"><?= e(t('events.none')) ?><?php if (private_enabled()): ?> <a href="private"><?= e(t('nav.private')) ?> →</a><?php endif; ?></p>
    <?php else: ?>
      <div class="event-grid">
        <?php foreach ($events as $ev) { require ROOT . '/inc/event-card.php'; } ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section section-tint">
  <div class="wrap two-col">
    <div>
      <h2 class="h2"><?= e(t('services.title')) ?></h2>
      <div class="feature">
        <svg class="feature-ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="4" r="2"/><path d="M12 7v6h5l2 6M12 10H8M10 21a6 6 0 1 1 0-12"/></svg>
        <div>
          <h3><?= e(t('services.access.title')) ?></h3>
          <p><?= e(t('services.access.text')) ?></p>
        </div>
      </div>
      <div class="feature">
        <svg class="feature-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3h8l-1 7a3 3 0 0 1-6 0L8 3zM12 13v7M8 21h8"/></svg>
        <div>
          <h3><?= e(t('services.private.title')) ?></h3>
          <p><?= e(t('services.private.text')) ?></p>
          <?php if (private_enabled()): ?><a class="link" href="private"><?= e(t('services.private.cta')) ?> →</a><?php endif; ?>
        </div>
      </div>
      <?php if (voucher_cfg()['enabled']): ?>
      <div class="feature">
        <svg class="feature-ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="8" width="18" height="13" rx="1.5"/><path d="M3 12h18M12 8v13M12 8c-1.5-3-5-4-5.5-2S9 8 12 8zm0 0c1.5-3 5-4 5.5-2S15 8 12 8z"/></svg>
        <div>
          <h3><?= e(t('services.voucher.title')) ?></h3>
          <p><?= e(t('services.voucher.text')) ?></p>
          <a class="link" href="poukazy"><?= e(t('services.voucher.cta')) ?> →</a>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <div>
      <h2 class="h2"><?= e(t('offer.title')) ?></h2>
      <div class="feature">
        <svg class="feature-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2h10l-.5 6a4.5 4.5 0 0 1-9 0L7 2zM12 12.5V21M8 21h8M7.3 6h9.4"/></svg>
        <div>
          <h3><?= e(t('offer.wine.title')) ?></h3>
          <p><?= e(t('offer.wine.text')) ?></p>
        </div>
      </div>
      <div class="feature">
        <svg class="feature-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 6h11v13a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6zM16 9h2a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-2M5 6a3 3 0 0 1 5.5-1.5A3 3 0 0 1 16 6"/></svg>
        <div>
          <h3><?= e(t('offer.beer.title')) ?></h3>
          <p><?= e(t('offer.beer.text')) ?></p>
        </div>
      </div>
      <div class="feature">
        <svg class="feature-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 15h18l-1.5 4a2 2 0 0 1-1.9 1.3H6.4A2 2 0 0 1 4.5 19L3 15zM6 15c0-3 2-5 4-5M11 15c0-4 3-7 7-7M8 6.5a1.5 1.5 0 1 0 0-.01M15 4a1 1 0 1 0 0-.01"/></svg>
        <div>
          <h3><?= e(t('offer.snack.title')) ?></h3>
          <p><?= e(t('offer.snack.text')) ?></p>
          <a class="link" href="menu"><?= e(t('offer.cta')) ?> →</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php $strip = gallery_photos(4); if ($strip): ?>
<section class="section gallery-teaser">
  <div class="wrap">
    <div class="section-head">
      <h2 class="h2"><?= e(t('gal.title')) ?></h2>
      <a class="link" href="galerie"><?= e(t('gal.all')) ?> →</a>
    </div>
    <ul class="gallery-strip">
      <?php foreach ($strip as $p): ?>
        <li><a href="galerie"><img src="<?= e($p['thumb']) ?>" alt="<?= e(loc($p, 'caption')) ?>" loading="lazy"></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<section class="section" id="kontakt">
  <div class="wrap two-col contact">
    <div itemscope itemtype="https://schema.org/BarOrPub" itemid="<?= e(site_url()) ?>/#business">
      <link itemprop="url" href="<?= e(site_url()) ?>/">
      <h2 class="h2"><?= e(t('map.title')) ?></h2>
      <p class="contact-line"><strong itemprop="name"><?= e(cfg('site_name')) ?></strong><br><?= address_structured('microdata') ?></p>
      <?php if (cfg('contact_name')): ?><p class="contact-line contact-person"><?= e(cfg('contact_name')) ?></p><?php endif; ?>
      <?php if (cfg('phone')): ?><p class="contact-line"><meta itemprop="telephone" content="<?= e(preg_replace('/[^+0-9]/', '', (string) cfg('phone'))) ?>"><?= protected_contact('phone') ?></p><?php endif; ?>
      <?php if (cfg('whatsapp')): ?><p class="contact-line wa-line"><svg class="wa-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.3-4A8 8 0 1 1 8.4 19L4 20z"/><path class="fill" d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8a4 4 0 0 1-1.8-1.8l.8-1-1-2L9 9.5z"/></svg><?= protected_contact('whatsapp') ?></p><?php endif; ?>
      <?php if (cfg('email')): ?><p class="contact-line"><?= protected_contact('email') ?></p><?php endif; ?>
      <h3 class="footer-h contact-h"><?= e(t('info.hours')) ?></h3>
      <?= hours_html() ?>
      <div class="contact-actions">
        <a class="btn" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e($mapQ) ?>" target="_blank" rel="noopener"><?= e(t('map.navigate')) ?></a>
        <a class="btn btn-outline" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e($mapQ) ?>" target="_blank" rel="noopener"><?= e(t('map.open')) ?></a>
      </div>
      <?= social_links('contact-social') ?>
    </div>
    <div class="contact-media">
    <figure class="storefront">
      <img src="assets/img/prodejna.jpg" width="1000" height="913" alt="<?= e(t('map.photo_alt')) ?>" loading="lazy">
      <figcaption><?= address_html() ?></figcaption>
    </figure>
    <div class="map">
      <iframe title="<?= e(t('map.title')) ?>" src="https://maps.google.com/maps?q=<?= e($mapQ) ?>&amp;z=17&amp;output=embed&amp;hl=<?= lang() ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
    </div>
  </div>
</section>
<?php require ROOT . '/inc/footer.php';
