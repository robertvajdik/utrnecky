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

$idx = 0; // running index across all lists for the single lightbox
$renderList = function (array $list) use (&$idx): void {
    echo '<ul class="gallery">';
    foreach ($list as $p) {
        $cap = gallery_caption($p);
        $alt = $cap !== '' ? $cap : t('gal.photo', ['n' => $idx + 1]);
        echo '<li><a href="' . e($p['file']) . '" data-index="' . $idx . '" data-caption="' . e($cap) . '">'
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
  <div class="wrap">
    <h1 class="h1"><?= e(t('gal.title')) ?></h1>
    <p class="lead"><?= e(t('gal.lead')) ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <?php if (!$photos): ?>
      <p class="empty"><?= e(t('gal.empty')) ?></p>
    <?php elseif (!$albums && !$shop): ?>
      <div data-lightbox><?php $renderList($general); ?></div>
    <?php else: ?>
      <nav class="gal-jump" aria-label="<?= e(t('gal.albums')) ?>">
        <?php if ($shop): ?><a href="#prodejna" class="is-pinned"><?= e(t('gal.shop')) ?></a><?php endif; ?>
        <?php if ($general): ?><a href="#vinoteka"><?= e(t('gal.venue')) ?></a><?php endif; ?>
        <?php foreach ($albums as $a): ?>
          <a href="#akce-<?= $a['ev']['id'] ?>"><?= e(loc($a['ev'], 'title')) ?> <small><?= e(fmt_date($a['ev']['date'])) ?></small></a>
        <?php endforeach; ?>
      </nav>
      <div data-lightbox>
        <?php if ($shop): ?>
          <div class="gal-album gal-album-shop" id="prodejna">
            <h2 class="h3 gal-album-h"><?= e(t('gal.shop')) ?></h2>
            <?php $renderList($shop); ?>
          </div>
        <?php endif; ?>
        <?php if ($general): ?>
          <div class="gal-album" id="vinoteka">
            <h2 class="h3 gal-album-h"><?= e(t('gal.venue')) ?></h2>
            <?php $renderList($general); ?>
          </div>
        <?php endif; ?>
        <?php foreach ($albums as $a): ?>
          <div class="gal-album" id="akce-<?= $a['ev']['id'] ?>">
            <div class="gal-album-head">
              <h2 class="h3 gal-album-h"><?= e(loc($a['ev'], 'title')) ?></h2>
              <span class="muted"><?= e(fmt_date($a['ev']['date'])) ?> · <?= e(t('gal.count', ['n' => count($a['photos'])])) ?></span>
              <a class="link" href="event?id=<?= $a['ev']['id'] ?>"><?= e(t('gal.event_link')) ?> →</a>
            </div>
            <?php $renderList($a['photos']); ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require ROOT . '/inc/lightbox.php'; ?>
<?php require ROOT . '/inc/footer.php';
