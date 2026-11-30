<?php
require __DIR__ . '/inc/bootstrap.php';

$photos = gallery_photos();
$active = 'gallery';
$title = t('gal.title');

// group: pinned "Prodejna" album first, then general photos, then one album per (published) event, newest first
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
    $list = in_array($a, ['prodejna', 'shop'], true) ? $shop : ($a === 'vinoteka' ? $general : ($albums[$evId]['photos'] ?? []));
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
$renderList = function (array $list) use (&$idx): void {
    echo '<ul class="gallery">';
    foreach ($list as $p) {
        $cap = gallery_caption($p);
        $alt = $cap !== '' ? $cap : t('gal.photo', ['n' => $idx + 1]);
        echo '<li><a href="' . e($p['file']) . '" data-index="' . $idx . '" data-id="' . (int) $p['id'] . '" data-caption="' . e($cap) . '" data-share="' . e(gallery_share_url((int) $p['id'])) . '">'
            . '<img src="' . e($p['thumb']) . '" alt="' . e($alt) . '" loading="lazy" decoding="async" width="' . (int) $p['width'] . '" height="' . (int) $p['height'] . '">'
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

<section class="section">
  <div class="wrap wrap-full">
    <?php if (!$photos): ?>
      <p class="empty"><?= e(t('gal.empty')) ?></p>
    <?php elseif (!$albums && !$shop): ?>
      <div data-lightbox><?php $renderList($general); ?></div>
    <?php else: ?>
      <nav class="gal-jump" aria-label="<?= e(t('gal.albums')) ?>">
        <?php if ($shop): ?><a href="#prodejna" class="is-pinned"><?= e(t('gal.shop')) ?></a><?php endif; ?>
        <?php if ($general): ?><a href="#vinoteka"><?= e(t('gal.venue')) ?></a><?php endif; ?>
        <?php foreach ($albums as $a): ?>
          <a href="#<?= e(gallery_album_slug((string) $a['ev']['id'])) ?>"><?= e(loc($a['ev'], 'title')) ?> <small><?= e(fmt_date($a['ev']['date'])) ?></small></a>
        <?php endforeach; ?>
      </nav>
      <div data-lightbox>
        <?php if ($shop): ?>
          <div class="gal-album gal-album-shop" id="prodejna">
            <div class="gal-album-head">
              <h2 class="h3 gal-album-h"><?= e(t('gal.shop')) ?></h2>
              <?= share_button(gallery_album_url('prodejna'), t('gal.shop') . ' · ' . cfg('site_name')) ?>
            </div>
            <?php $renderList($shop); ?>
          </div>
        <?php endif; ?>
        <?php if ($general): ?>
          <div class="gal-album" id="vinoteka">
            <div class="gal-album-head">
              <h2 class="h3 gal-album-h"><?= e(t('gal.venue')) ?></h2>
              <?= share_button(gallery_album_url('vinoteka'), t('gal.venue') . ' · ' . cfg('site_name')) ?>
            </div>
            <?php $renderList($general); ?>
          </div>
        <?php endif; ?>
        <?php foreach ($albums as $a): ?>
          <div class="gal-album" id="<?= e(gallery_album_slug((string) $a['ev']['id'])) ?>">
            <div class="gal-album-head">
              <h2 class="h3 gal-album-h"><?= e(loc($a['ev'], 'title')) ?></h2>
              <span class="muted"><?= e(fmt_date($a['ev']['date'])) ?> · <?= e(t('gal.count', ['n' => count($a['photos'])])) ?></span>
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

<?php if ($photos): ?>
<section class="gal-privacy">
  <div class="wrap wrap-full"><p class="muted small"><?= t('gal.privacy', ['link' => '<a href="gdpr#' . (lang() === 'cs' ? 'fotografie' : 'photos') . '">' . e(t('gal.privacy_link')) . '</a>']) ?></p></div>
</section>
<?php endif; ?>
<?php require ROOT . '/inc/lightbox.php'; ?>
<?php require ROOT . '/inc/footer.php';
