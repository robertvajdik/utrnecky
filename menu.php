<?php
require __DIR__ . '/inc/bootstrap.php';

$tab = 'drinks'; // jediný lístek: vína, pivo, nealko a něco k zakousnutí

$active = 'menu';
$title = t('menu.title');

$cats = q_all('SELECT * FROM menu_categories WHERE kind = ? ORDER BY sort, id', [$tab]);
$items = [];
foreach (q_all('SELECT i.* FROM menu_items i JOIN menu_categories c ON c.id = i.category_id WHERE c.kind = ? AND i.active = 1 ORDER BY i.sort, i.id', [$tab]) as $it) {
    $items[$it['category_id']][] = $it;
}

function menu_row(array $it): string
{
    $desc = loc($it, 'desc');
    // Bernard on tap: today's temperature (6–7 °C, same all day – see beer_temp())
    $beer = stripos($it['name_cs'], 'bernard') !== false && beer_temp() !== ''
        ? ' <span class="beer-temp">' . e(t('menu.beer_temp', ['t' => beer_temp() . "\u{00A0}°C"])) . '</span>' : '';
    $alg = $it['allergens'] !== '' ? '<span class="alg" title="' . e(t('menu.allergens')) . '">' . e($it['allergens']) . '</span>' : '';
    return '<li class="menu-row">'
        . '<div class="menu-main"><span class="menu-amount">' . e($it['amount']) . '</span>'
        . '<span class="menu-name">' . e(loc($it, 'name')) . $alg . '</span>'
        . '<span class="menu-dots" aria-hidden="true"></span>'
        . '<span class="menu-price">' . ($it['price'] ? e(fmt_price((int) $it['price'])) : '') . '</span></div>'
        . ($desc !== '' || $beer ? '<div class="menu-desc">' . e($desc) . $beer . '</div>' : '')
        . '</li>';
}

$jsonld = [ld_menu($cats, $items)];

require ROOT . '/inc/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <h1 class="h1"><?= e(t('menu.title')) ?></h1>
    <p class="lead"><?= e(t('menu.lead')) ?></p>
    <?php $shareUrl = site_url() . '/menu?lang=' . lang(); $shareTitle = t('share.title'); ?>
    <div class="share" data-share-url="<?= e($shareUrl) ?>" data-share-title="<?= e($shareTitle) ?>">
      <button type="button" class="share-btn share-native" data-share hidden>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg><?= e(t('share.button')) ?></button>
      <button type="button" class="share-btn" data-copy data-copied="<?= e(t('share.copied')) ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg><span><?= e(t('share.copy')) ?></span></button>
      <button type="button" class="share-btn" data-print>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M6 14h12v7H6z"/></svg><?= e(t('share.print')) ?></button>
    </div>
    <nav class="tabs" aria-label="<?= e(t('menu.title')) ?>">
      <?php foreach ($cats as $c): if (empty($items[$c['id']])) continue; ?>
        <a href="#k<?= (int) $c['id'] ?>"><?= e(loc($c, 'name')) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</section>

<section class="section">
  <div class="wrap narrow">
    <?php $shown = 0; foreach ($cats as $c): if (empty($items[$c['id']])) continue; $shown++; ?>
      <div class="menu-day" id="k<?= (int) $c['id'] ?>">
        <h2 class="menu-cat"><?= e(loc($c, 'name')) ?></h2>
        <ul class="menu-list">
          <?php foreach ($items[$c['id']] as $it) echo menu_row($it); ?>
        </ul>
      </div>
    <?php endforeach; ?>
    <?php if (!$shown): ?><p class="empty"><?= e(t('menu.empty')) ?></p><?php endif; ?>
    <p class="menu-note"><strong><?= e(t('menu.allergens')) ?>:</strong> <?= e(t('menu.allergens_legend')) ?><br><?= e(t('menu.prices_note')) ?></p>
  </div>
</section>
<?php require ROOT . '/inc/footer.php';
