<?php
declare(strict_types=1);

/* SEO: titles, descriptions, keywords, social sharing tags – editable in admin → SEO. */

const SEO_PAGES = [
    'home'    => 'Úvod',
    'booking' => 'Rezervace stolu',
    'menu'    => 'Nápojový lístek',
    'events'  => 'Akce',
    'private' => 'Soukromé akce',
    'gallery' => 'Fotogalerie',
];

/** Title of the whole site, e.g. "U Trnečky – Vinotéka Uherské Hradiště". */
function seo_site_title(?string $l = null): string
{
    $l ??= lang();
    $v = trim((string) setting('seo_title_' . $l, ''));
    return $v !== '' ? $v : cfg('site_name') . ' – ' . t('brand.tagline');
}

function seo_default_description(?string $l = null): string
{
    $l ??= lang();
    $v = trim((string) setting('seo_desc_' . $l, ''));
    return $v !== '' ? $v : t('meta.description');
}

function seo_page(string $key): array
{
    $all = setting('seo_pages');
    return is_array($all) && is_array($all[$key] ?? null) ? $all[$key] : [];
}

function seo_noindex(): bool
{
    return (bool) setting('seo_noindex', false);
}

/** Text shortened for a meta description (~155 chars, cut at a word). */
function seo_excerpt(string $text, int $max = 155): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)));
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $cut = mb_substr($text, 0, $max);
    return rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')), ' ,.;:–-') . '…';
}

/**
 * Everything the <head> needs for the current page.
 * $active = page key, $title = page heading (fallback), $desc = page-specific description (e.g. event text).
 */
function seo_meta(string $active, ?string $title, ?string $desc = null): array
{
    $l = lang();
    $p = seo_page($active);
    $pageTitle = trim((string) ($p['title_' . $l] ?? ''));
    $site = seo_site_title();
    if ($active === 'home') {
        $full = $pageTitle !== '' ? $pageTitle : $site;
    } else {
        $name = $pageTitle !== '' ? $pageTitle : (string) $title;
        $full = $name !== '' ? $name . ' · ' . $site : $site;
    }
    $description = trim((string) ($p['desc_' . $l] ?? ''));
    if ($description === '') {
        $description = $desc !== null && trim($desc) !== '' ? seo_excerpt($desc) : seo_default_description();
    }
    $keywords = trim((string) ($p['kw_' . $l] ?? '')) ?: trim((string) setting('seo_keywords_' . $l, ''));
    $photo = hero_photo();
    return [
        'title'       => $full,
        'og_title'    => $pageTitle !== '' ? $pageTitle : ($title ?: $site),
        'description' => $description,
        'keywords'    => $keywords,
        'robots'      => seo_noindex() ? 'noindex, nofollow' : 'index, follow, max-image-preview:large',
        'image'       => $photo ? site_url() . '/' . strtok($photo['url'], '?') : site_url() . '/assets/img/plum.jpg',
    ];
}

/** Google Search Console code – accepts the bare code or the whole <meta …> tag. */
function seo_gsc_code(): string
{
    $v = trim((string) setting('gsc_verification', ''));
    if (preg_match('/content=["\']([^"\']+)["\']/', $v, $m)) {
        $v = $m[1];
    }
    return preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $v) ? $v : '';
}
