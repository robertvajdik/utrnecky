<?php
require __DIR__ . '/inc/bootstrap.php';

$photos = gallery_photos();
$active = 'gallery';
$title = t('gal.title');

require ROOT . '/inc/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <h1 class="h1"><?= e(t('gal.title')) ?></h1>
    <p class="lead"><?= e(t('gal.lead')) ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <?php if (!$photos): ?>
      <p class="empty"><?= e(t('gal.empty')) ?></p>
    <?php else: ?>
      <ul class="gallery" data-lightbox>
        <?php foreach ($photos as $i => $p): $cap = loc($p, 'caption'); ?>
          <li>
            <a href="<?= e($p['file']) ?>" data-index="<?= $i ?>" data-caption="<?= e($cap) ?>">
              <img src="<?= e($p['thumb']) ?>" alt="<?= e($cap !== '' ? $cap : t('gal.photo', ['n' => $i + 1])) ?>" loading="lazy" decoding="async"
                   width="<?= (int) $p['width'] ?>" height="<?= (int) $p['height'] ?>">
              <?php if ($cap !== ''): ?><span class="gallery-cap"><?= e($cap) ?></span><?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</section>

<dialog class="lightbox" aria-label="<?= e(t('gal.title')) ?>">
  <figure>
    <img src="" alt="">
    <figcaption></figcaption>
  </figure>
  <button type="button" class="lb-btn lb-close" aria-label="<?= e(t('gal.close')) ?>">×</button>
  <button type="button" class="lb-btn lb-prev" aria-label="<?= e(t('gal.prev')) ?>">‹</button>
  <button type="button" class="lb-btn lb-next" aria-label="<?= e(t('gal.next')) ?>">›</button>
  <span class="lb-count" aria-live="polite"></span>
</dialog>
<?php require ROOT . '/inc/footer.php';
