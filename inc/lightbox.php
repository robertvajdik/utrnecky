<dialog class="lightbox" aria-label="<?= e(t('gal.title')) ?>">
  <figure>
    <img src="" alt="">
    <figcaption></figcaption>
  </figure>
  <button type="button" class="lb-btn lb-close" aria-label="<?= e(t('gal.close')) ?>">×</button>
  <button type="button" class="lb-btn lb-prev" aria-label="<?= e(t('gal.prev')) ?>">‹</button>
  <button type="button" class="lb-btn lb-next" aria-label="<?= e(t('gal.next')) ?>">›</button>
  <span class="lb-count" aria-live="polite"></span>
  <?= share_button('', cfg('site_name'), 'lb-share') ?>
</dialog>
<template id="share-menu-tpl">
  <div class="share-menu" role="menu">
    <a role="menuitem" data-net="facebook" target="_blank" rel="noopener">Facebook</a>
    <a role="menuitem" data-net="whatsapp" target="_blank" rel="noopener">WhatsApp</a>
    <a role="menuitem" data-net="email"><?= e(t('share.email')) ?></a>
    <button type="button" role="menuitem" data-net="copy" data-done="<?= e(t('share.copied')) ?>"><?= e(t('share.copy')) ?></button>
  </div>
</template>
