</main>
<footer class="site-footer">
  <div class="wrap footer-grid">
    <div>
      <img class="footer-logo" src="assets/img/logo-480.png" width="480" height="189" alt="<?= e(cfg('site_name')) ?>" loading="lazy">
      <?= grape_divider('grape-footer') ?>
      <p class="muted-light"><?= e(t('brand.tagline')) ?><br><?= address_html() ?></p>
      <div class="footer-weather"><?= weather_html() ?></div>
      <?= social_links('footer-social') ?>
      <p class="footer-ext"><a href="https://www.uherske-hradiste.cz/kalendar-akci/" target="_blank" rel="noopener"><?= e(t('footer.city_events')) ?> ↗</a></p>
    </div>
    <div>
      <h3 class="footer-h"><?= e(t('info.hours')) ?></h3>
      <?= hours_html('hours hours-dark') ?>
    </div>
    <div vocab="https://schema.org/" typeof="BarOrPub" resource="<?= e(site_url()) ?>/#business">
      <meta property="name" content="<?= e(cfg('site_name')) ?>">
      <link property="url" href="<?= e(site_url()) ?>/">
      <h3 class="footer-h"><?= e(t('info.contact')) ?></h3>
      <p>
        <?= address_structured('rdfa') ?>
        <?php if (cfg('contact_name')): ?><br><?= e(cfg('contact_name')) ?><?php endif; ?>
        <?php if (cfg('phone')): ?><meta property="telephone" content="<?= e(preg_replace('/[^+0-9]/', '', (string) cfg('phone'))) ?>"><br><?= protected_contact('phone') ?><?php endif; ?>
        <?php if (cfg('whatsapp')): ?><br><span class="wa-line"><svg class="wa-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.3-4A8 8 0 1 1 8.4 19L4 20z"/><path class="fill" d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8a4 4 0 0 1-1.8-1.8l.8-1-1-2L9 9.5z"/></svg><?= protected_contact('whatsapp') ?></span><?php endif; ?>
        <?php if (cfg('email')): ?><br><?= protected_contact('email') ?><?php endif; ?>
      </p>
    </div>
  </div>
  <div class="wrap footer-bottom">
    <span>© <?= date('Y') ?> <?= e(cfg('site_name')) ?></span>
    <span class="footer-links">
      <?php if (ga_id()): ?><a href="#" data-cookie-open><?= e(t('cookies.settings')) ?></a><?php endif; ?>
      <a href="gdpr"><?= e(t('gdpr.title')) ?></a>
      <a href="admin/"><?= e(t('footer.admin')) ?></a>
    </span>
  </div>
</footer>
<?php if (ga_id()): ?>
<div class="cookie-bar" data-cookie-bar hidden role="dialog" aria-live="polite" aria-label="Cookies">
  <p><?= e(t('cookies.text')) ?></p>
  <div class="cookie-actions">
    <button type="button" class="btn btn-sm btn-ghost" data-consent="denied"><?= e(t('cookies.reject')) ?></button>
    <button type="button" class="btn btn-sm btn-light" data-consent="granted"><?= e(t('cookies.accept')) ?></button>
  </div>
</div>
<?php endif; ?>
<nav class="mobile-bar" aria-label="<?= e(t('mb.label')) ?>">
  <?php if (cfg('phone')): ?>
    <a class="protected" href="#" rel="nofollow" data-x="<?= base64_encode(strrev('tel:' . preg_replace('/[^+0-9]/', '', (string) cfg('phone')))) ?>" data-y="<?= base64_encode(strrev(t('mb.call'))) ?>"><?= e(t('mb.call')) ?></a>
  <?php endif; ?>
  <a href="rezervace" class="mb-main"<?= ($active ?? '') === 'booking' ? ' aria-current="page"' : '' ?>><?= e(t('mb.book')) ?></a>
  <a href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= e(urlencode(map_query())) ?>" target="_blank" rel="noopener"><?= e(t('mb.route')) ?></a>
</nav>
<script src="assets/js/main.js?v=13" defer></script>
</body>
</html>
