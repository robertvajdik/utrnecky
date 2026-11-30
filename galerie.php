<?php
require __DIR__ . '/inc/bootstrap.php';

$photos = gallery_photos();
$active = 'gallery';
$title = t('gal.title');

// group: pinned "Vinotéka" album (photos of the place) first, then general photos, then one album per (published) event, newest first
$shop = [];
$general = [];
$albums = [];
foreach ($photos as $p) {
    if ((int) ($p['shop'] ?? 0)) {
        $shop[] = $p;
    } elseif (!empty($p['ev_date'])) {
        $albums[(int) $p['event_id']] ??= ['ev' => ['id' => (int) $p['event_id'], 'title_cs' => $p['ev_title_cs'], 'title_en' => $p['ev_title_en'], 'date' => $p['ev_date']], 'photos' => []];
        $albums[(int) $p['event_id']]['photos'][] = $p;
    } else {
        $general[] = $p;
    }
}
uasort($albums, fn($a, $b) => strcmp($b['ev']['date'], $a['ev']['date']));

// shared link: ?foto=ID (opens the photo) or ?album=<slug> -> its picture + name in the preview
$slugs = gallery_event_slugs();
$albumTitle = fn(array $p): string => (int) ($p['shop'] ?? 0) ? t('gal.shop')
    : (!empty($p['ev_date']) ? loc(['title_cs' => $p['ev_title_cs'], 'title_en' => $p['ev_title_en']], 'title') : t('gal.venue'));
$sharePhoto = null;
if (isset($_GET['foto'])) {
    foreach ($photos as $p) {
        if ((int) $p['id'] === (int) $_GET['foto']) {
            $sharePhoto = $p;
            break;
        }
    }
} elseif (isset($_GET['album'])) {
    $a = (string) $_GET['album'];
    // slug, or older numeric links (?album=5 / akce-5)
    $evId = preg_match('~^(?:akce-)?(\d+)$~', $a, $mm) ? (int) $mm[1] : (int) array_search($a, $slugs, true);
    // pinned album = 'vinoteka' (older links: prodejna / shop), general photos = 'dalsi-fotky'
    $list = in_array($a, ['vinoteka', 'prodejna', 'shop'], true) ? $shop : ($a === 'dalsi-fotky' ? $general : ($albums[$evId]['photos'] ?? []));
    if ($list) {
        $sharePhoto = $list[0];
        $ogTitle = $albumTitle($list[0]) . ' · ' . t('gal.title');
    }
}
if ($sharePhoto) {
    $ogImage = ['url' => site_url() . '/' . $sharePhoto['file'], 'w' => $sharePhoto['width'], 'h' => $sharePhoto['height']];
    $ogTitle ??= (gallery_caption($sharePhoto) ?: $albumTitle($sharePhoto)) . ' · ' . t('gal.title');
}

$idx = 0; // running index across all lists for the single lightbox
$renderList = function (array $list, string $class = 'gallery', int $bigFirst = 0) use (&$idx): void {
    echo '<ul class="' . $class . '">';
    foreach ($list as $n => $p) {
        $src = $n < $bigFirst ? $p['file'] : $p['thumb'];
        $cap = gallery_caption($p);
        $alt = $cap !== '' ? $cap : t('gal.photo', ['n' => $idx + 1]);
        echo '<li><a href="' . e($p['file']) . '" style="--img:url(\'' . e($p['thumb']) . '\')" data-index="' . $idx . '" data-id="' . (int) $p['id'] . '" data-caption="' . e($cap) . '" data-share="' . e(gallery_share_url((int) $p['id'])) . '">'
            . '<img src="' . e($src) . '" alt="' . e($alt) . '" loading="lazy" decoding="async" width="' . (int) $p['width'] . '" height="' . (int) $p['height'] . '">'
            . (loc($p, 'caption') !== '' ? '<span class="gallery-cap">' . e(loc($p, 'caption')) . '</span>' : '')
            . '</a></li>';
        $idx++;
    }
    echo '</ul>';
};

require ROOT . '/inc/header.php';
?>
<section class="page-head">
  <div class="wrap wrap-full">
    <h1 class="h1"><?= e(t('gal.title')) ?></h1>
    <p class="lead"><?= e(t('gal.lead')) ?></p>
    <?php if ($photos): ?><?= share_button(with_lang(site_url() . '/galerie', lang()), t('gal.title') . ' · ' . cfg('site_name'), 'share-light') ?><?php endif; ?>
  </div>
</section>

<?php if ($shop): ?>
<?php $shopN = count($shop); ?>
<section class="gal-pinned" id="vinoteka" aria-labelledby="vinoteka-h">
  <div class="wrap wrap-full">
    <div class="gal-pinned-panel">
      <div class="gal-pinned-head">
        <div>
          <p class="gal-kicker"><span aria-hidden="true">★</span> <?= e(t('gal.pinned_kicker')) ?> · <?= e(photo_count($shopN)) ?></p>
          <h2 class="h2" id="vinoteka-h"><?= e(t('gal.shop')) ?></h2>
          <p class="gal-pinned-lead"><?= e(t('gal.shop_lead')) ?></p>
        </div>
        <?= share_button(gallery_album_url('vinoteka'), t('gal.shop') . ' · ' . cfg('site_name'), 'share-light') ?>
      </div>
      <div data-lightbox><?php $renderList($shop, 'gallery-mosaic count-' . min($shopN, 5), $shopN <= 4 ? $shopN : 1); ?></div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (!$photos || $general || $albums): ?>
<section class="section">
  <div class="wrap wrap-full">
    <?php if (!$photos): ?>
      <p class="empty"><?= e(t('gal.empty')) ?></p>
    <?php elseif (!$albums): ?>
      <?php if ($shop): ?><h2 class="h3 gal-album-h gal-album-solo"><?= e(t('gal.venue')) ?></h2><?php endif; ?>
      <div data-lightbox><?php $renderList($general); ?></div>
    <?php else: ?>
      <?php if (count($albums) + ($general ? 1 : 0) > 1): // a jump menu only makes sense for 2+ albums ?>
      <nav class="gal-jump" aria-label="<?= e(t('gal.albums')) ?>">
        <?php if ($general): ?><a href="#dalsi-fotky"><?= e(t('gal.venue')) ?></a><?php endif; ?>
        <?php foreach ($albums as $a): ?>
          <a href="#<?= e(gallery_album_slug((string) $a['ev']['id'])) ?>"><?= e(loc($a['ev'], 'title')) ?> <small><?= e(fmt_date($a['ev']['date'])) ?></small></a>
        <?php endforeach; ?>
      </nav>
      <?php endif; ?>
      <div data-lightbox>
        <?php if ($general): ?>
          <div class="gal-album" id="dalsi-fotky">
            <div class="gal-album-head">
              <h2 class="h3 gal-album-h"><?= e(t('gal.venue')) ?></h2>
              <?= share_button(gallery_album_url('dalsi-fotky'), t('gal.venue') . ' · ' . cfg('site_name')) ?>
            </div>
            <?php $renderList($general); ?>
          </div>
        <?php endif; ?>
        <?php foreach ($albums as $a): ?>
          <div class="gal-album" id="<?= e(gallery_album_slug((string) $a['ev']['id'])) ?>">
            <div class="gal-album-head">
              <h2 class="h3 gal-album-h"><?= e(loc($a['ev'], 'title')) ?></h2>
              <span class="muted"><?= e(fmt_date($a['ev']['date'])) ?> · <?= e(photo_count(count($a['photos']))) ?></span>
              <a class="link" href="event?id=<?= $a['ev']['id'] ?>"><?= e(t('gal.event_link')) ?> →</a>
              <?= share_button(gallery_album_url((string) $a['ev']['id']), loc($a['ev'], 'title') . ' · ' . cfg('site_name')) ?>
            </div>
            <?php $renderList($a['photos']); ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($photos): ?>
<section class="gal-privacy">
  <div class="wrap wrap-full"><p class="muted small"><?= t('gal.privacy', ['link' => '<a href="gdpr#' . (lang() === 'cs' ? 'fotografie' : 'photos') . '">' . e(t('gal.privacy_link')) . '</a>']) ?></p></div>
</section>
<?php endif; ?>
<?php require ROOT . '/inc/lightbox.php'; ?>
<?php require ROOT . '/inc/footer.php';
