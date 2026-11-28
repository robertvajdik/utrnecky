<?php
require __DIR__ . '/_init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pages = [];
    foreach (SEO_PAGES as $key => $_) {
        foreach (LANGS as $l) {
            $pages[$key]['title_' . $l] = mb_substr(trim((string) ($_POST['pages'][$key]['title_' . $l] ?? '')), 0, 120);
            $pages[$key]['desc_' . $l] = mb_substr(trim((string) ($_POST['pages'][$key]['desc_' . $l] ?? '')), 0, 300);
            $pages[$key]['kw_' . $l] = mb_substr(trim((string) ($_POST['pages'][$key]['kw_' . $l] ?? '')), 0, 300);
        }
    }
    $new = ['seo_pages' => $pages, 'seo_noindex' => !empty($_POST['seo_noindex']), 'gsc_verification' => post('gsc_verification', 300)];
    foreach (LANGS as $l) {
        $new['seo_title_' . $l] = post('seo_title_' . $l, 120);
        $new['seo_desc_' . $l] = post('seo_desc_' . $l, 300);
        $new['seo_keywords_' . $l] = post('seo_keywords_' . $l, 300);
    }
    save_settings($new);
    $msg = 'SEO uloženo.';
    if (write_sitemap()) {
        $msg .= ' Sitemap a robots.txt aktualizovány.';
    }
    flash('success', $msg);
    redirect('seo.php');
}

$s = settings();
// Until SEO is saved for the first time, fields are prefilled with suggested texts (a deliberately cleared field stays empty).
$sug = seo_suggestions();
$v = fn(string $k) => e($s[$k] ?? $sug['site'][$k] ?? '');
$pg = fn(string $page, string $k) => e(isset($s['seo_pages']) ? (seo_page($page)[$k] ?? '') : ($sug['pages'][$page][$k] ?? ''));
$pgOpen = fn(string $page) => isset($s['seo_pages']) ? (bool) array_filter(seo_page($page)) : true;
$langNames = ['cs' => 'Čeština', 'en' => 'English'];
$pageUrls = ['home' => '', 'booking' => 'rezervace', 'menu' => 'menu', 'events' => 'events', 'private' => 'private', 'gallery' => 'galerie'];

admin_header('SEO', 'seo');
?>
<h1 class="adm-h1">SEO – vyhledávače a sdílení</h1>
<p class="muted">Titulek a popis se zobrazují ve výsledcích Googlu a při sdílení odkazu (Facebook, WhatsApp…). Prázdná pole = použije se výchozí text webu.
  Doporučená délka: titulek do <strong>60 znaků</strong>, popis do <strong>160 znaků</strong>.</p>

<form method="post" class="settings-form seo-form">
  <?= csrf_field() ?>

  <section class="card<?= seo_noindex() ? ' card-warn' : '' ?>">
    <h2 class="adm-h2">Viditelnost ve vyhledávačích</h2>
    <label class="check"><input type="checkbox" name="seo_noindex" value="1"<?= seo_noindex() ? ' checked' : '' ?>>
      <span><strong>Skrýt web před vyhledávači</strong> (noindex) – vhodné pro testovací adresu. Na ostré doméně nechte vypnuté!</span></label>
    <label class="field"><span>Google Search Console – ověřovací kód <small>(lze vložit celý &lt;meta&gt; tag)</small></span>
      <input name="gsc_verification" value="<?= $v('gsc_verification') ?>" placeholder='<meta name="google-site-verification" content="…">'></label>
    <p class="muted small">Ve <a href="https://search.google.com/search-console" target="_blank" rel="noopener">Google Search Console</a> přidejte web, zvolte ověření „Značka HTML“, kód vložte sem a uložte. Pak odešlete sitemapu: <code><?= e(site_url()) ?>/sitemap.xml</code></p>
  </section>

  <?php foreach (LANGS as $l): ?>
  <section class="card">
    <h2 class="adm-h2">Celý web – <?= $langNames[$l] ?></h2>
    <div class="seo-grid">
      <div>
        <label class="field"><span>Titulek webu <small class="count" data-for="t-<?= $l ?>"></small></span>
          <input id="t-<?= $l ?>" name="seo_title_<?= $l ?>" value="<?= $v('seo_title_' . $l) ?>" placeholder="<?= e(cfg('site_name') . ' – ' . ($l === 'cs' ? 'Vinotéka' : 'Wine bar')) ?>" data-max="60" data-preview="p-<?= $l ?>-t"></label>
        <label class="field"><span>Popis webu <small class="count" data-for="d-<?= $l ?>"></small></span>
          <textarea id="d-<?= $l ?>" name="seo_desc_<?= $l ?>" rows="3" data-max="160" data-preview="p-<?= $l ?>-d" placeholder="<?= e(seo_default_description($l)) ?>"><?= $v('seo_desc_' . $l) ?></textarea></label>
        <label class="field"><span>Klíčová slova <small>(oddělte čárkou)</small></span>
          <input name="seo_keywords_<?= $l ?>" value="<?= $v('seo_keywords_' . $l) ?>" placeholder="<?= $l === 'cs' ? 'vinotéka Uherské Hradiště, víno, Bernard, vánoční večírek, rezervace' : 'wine bar Uherské Hradiště, wine, Bernard beer, Christmas party' ?>"></label>
      </div>
      <div class="serp" aria-label="Náhled ve vyhledávání">
        <div class="serp-url"><?= e(preg_replace('~^https?://~', '', site_url())) ?></div>
        <div class="serp-title" id="p-<?= $l ?>-t" data-fallback="<?= e(seo_site_title($l)) ?>"></div>
        <div class="serp-desc" id="p-<?= $l ?>-d" data-fallback="<?= e(seo_default_description($l)) ?>"></div>
      </div>
    </div>
  </section>
  <?php endforeach; ?>

  <section class="card">
    <h2 class="adm-h2">Jednotlivé stránky</h2>
    <p class="muted small">Nepovinné. U podstránek se k titulku automaticky přidá název webu, např. „Rezervace stolu · U Trnečky – Vinotéka“. U akcí se popis bere z textu akce.</p>
    <?php foreach (SEO_PAGES as $key => $label): ?>
      <details class="seo-page"<?= $pgOpen($key) ? ' open' : '' ?>>
        <summary><strong><?= e($label) ?></strong> <span class="muted small">/<?= e($pageUrls[$key]) ?></span></summary>
        <div class="field-row">
          <?php foreach (LANGS as $l): ?>
          <div>
            <p class="small"><strong><?= $langNames[$l] ?></strong></p>
            <label class="field"><span>Titulek <small class="count" data-for="pt-<?= $key . $l ?>"></small></span>
              <input id="pt-<?= $key . $l ?>" name="pages[<?= $key ?>][title_<?= $l ?>]" value="<?= $pg($key, 'title_' . $l) ?>" data-max="60"></label>
            <label class="field"><span>Popis <small class="count" data-for="pd-<?= $key . $l ?>"></small></span>
              <textarea id="pd-<?= $key . $l ?>" name="pages[<?= $key ?>][desc_<?= $l ?>]" rows="2" data-max="160"><?= $pg($key, 'desc_' . $l) ?></textarea></label>
            <label class="field"><span>Klíčová slova</span>
              <input name="pages[<?= $key ?>][kw_<?= $l ?>]" value="<?= $pg($key, 'kw_' . $l) ?>"></label>
          </div>
          <?php endforeach; ?>
        </div>
      </details>
    <?php endforeach; ?>
  </section>

  <section class="card">
    <h2 class="adm-h2">Už je nastaveno automaticky</h2>
    <ul class="small seo-done">
      <li>✅ Sitemap a robots.txt (aktualizují se samy) · ✅ jazykové verze (hreflang) a kanonické adresy</li>
      <li>✅ Strukturovaná data pro Google: podnik, otevírací doba, adresa, akce, nápojový lístek</li>
      <li>✅ Náhled při sdílení (Open Graph) s fotkou švestky · ✅ adresy bez .php · ✅ optimalizace pro mobily</li>
    </ul>
  </section>

  <div class="form-actions sticky-save"><button class="btn">Uložit SEO</button></div>
</form>

<script>
(function () {
  document.querySelectorAll('[data-max]').forEach(function (el) {
    var max = +el.getAttribute('data-max');
    var counter = document.querySelector('.count[data-for="' + el.id + '"]');
    var prev = el.getAttribute('data-preview') ? document.getElementById(el.getAttribute('data-preview')) : null;
    var upd = function () {
      var n = el.value.length;
      if (counter) { counter.textContent = n ? n + ' / ' + max : ''; counter.classList.toggle('over', n > max); }
      if (prev) { prev.textContent = el.value || prev.getAttribute('data-fallback'); }
    };
    el.addEventListener('input', upd);
    upd();
  });
})();
</script>
<?php admin_footer();
