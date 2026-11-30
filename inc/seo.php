<?php
declare(strict_types=1);

/* SEO: titles, descriptions, keywords, social sharing tags – editable in admin → SEO. */

const SEO_PAGES = [
    'home'    => 'Úvod',
    'booking' => 'Rezervace stolu',
    'menu'    => 'Nápojový lístek',
    'events'  => 'Akce',
    'private' => 'Soukromé akce',
    'vouchers' => 'Dárkové poukazy',
    'gallery' => 'Fotogalerie',
];

/**
 * Suggested SEO texts used to prefill admin → SEO until the form is saved for the first time.
 * Keys match the settings: seo_title_cs, seo_desc_cs, seo_keywords_cs, … and pages[key][title_cs|desc_cs|kw_cs].
 */
function seo_suggestions(): array
{
    return [
        'site' => [
            'seo_title_cs'    => 'U Trnečky – Vinotéka Uherské Hradiště',
            'seo_desc_cs'     => 'Vinotéka U Trnečky v ulici Jindřicha Pruchy v Uherském Hradišti. Vína, čepovaný Bernard, degustace, vánoční večírky a online rezervace stolu.',
            'seo_keywords_cs' => 'vinotéka Uherské Hradiště, víno, Bernard, degustace vín, vánoční večírek, soukromé akce, rezervace stolu',
            'seo_title_en'    => 'U Trnečky – Wine bar Uherské Hradiště',
            'seo_desc_en'     => 'U Trnečky wine bar on Jindřicha Pruchy street in Uherské Hradiště. Wines, Bernard beer on tap, tastings, Christmas parties and online table booking.',
            'seo_keywords_en' => 'wine bar Uherské Hradiště, wine, Bernard beer, wine tasting, Christmas party, private events, table booking',
        ],
        'pages' => [
            'home' => [
                'title_cs' => 'U Trnečky – Vinotéka v Uherském Hradišti',
                'desc_cs'  => 'Sklenka dobrého vína, čepovaný Bernard a něco k tomu. Vinotéka U Trnečky v Uherském Hradišti – akce, soukromé oslavy a rezervace online.',
                'kw_cs'    => 'vinotéka Uherské Hradiště, víno, Bernard z čepu, Jindřicha Pruchy',
                'title_en' => 'U Trnečky – Wine bar in Uherské Hradiště',
                'desc_en'  => 'A glass of good wine, Bernard on tap and a bite to go with it. U Trnečky wine bar in Uherské Hradiště – events, private parties and online booking.',
                'kw_en'    => 'wine bar Uherské Hradiště, wine, Bernard on tap, Jindřicha Pruchy',
            ],
            'booking' => [
                'title_cs' => 'Rezervace stolu',
                'desc_cs'  => 'Rezervujte si stůl ve vinotéce U Trnečky v Uherském Hradišti online. Vyberte den, počet osob a volný čas.',
                'kw_cs'    => 'rezervace stolu, vinotéka Uherské Hradiště, rezervace online',
                'title_en' => 'Book a table',
                'desc_en'  => 'Book a table at U Trnečky wine bar in Uherské Hradiště online. Choose a day, the number of guests and a free time slot.',
                'kw_en'    => 'table booking, wine bar Uherské Hradiště, book online',
            ],
            'menu' => [
                'title_cs' => 'Nápojový lístek',
                'desc_cs'  => 'Nápojový lístek vinotéky U Trnečky: vína, čepovaný Bernard, nealko a něco dobrého k vínu.',
                'kw_cs'    => 'nápojový lístek, vína, Bernard z čepu, vinotéka Uherské Hradiště',
                'title_en' => 'Drinks menu',
                'desc_en'  => 'The U Trnečky drinks menu: wines, Bernard beer on tap, soft drinks and something tasty to go with your wine.',
                'kw_en'    => 'drinks menu, wines, Bernard on tap, wine bar Uherské Hradiště',
            ],
            'events' => [
                'title_cs' => 'Nadcházející akce',
                'desc_cs'  => 'Vánoční večírky, degustace vín a další večery ve vinotéce U Trnečky v Uherském Hradišti. Místa si rezervujete rovnou online.',
                'kw_cs'    => 'akce Uherské Hradiště, degustace vín, vánoční večírek, vinotéka',
                'title_en' => 'Upcoming events',
                'desc_en'  => 'Christmas parties, wine tastings and other evenings at U Trnečky wine bar in Uherské Hradiště. Book your seats online.',
                'kw_en'    => 'events Uherské Hradiště, wine tasting, Christmas party, wine bar',
            ],
            'private' => [
                'title_cs' => 'Soukromé akce a firemní večírky',
                'desc_cs'  => 'Firemní vánoční večírek, narozeniny nebo rodinná oslava ve vinotéce U Trnečky v Uherském Hradišti. Připravíme nabídku na míru.',
                'kw_cs'    => 'soukromé akce, firemní večírek, vánoční večírek, oslava Uherské Hradiště, pronájem vinotéky',
                'title_en' => 'Private events and company parties',
                'desc_en'  => 'A company Christmas party, a birthday or a family celebration at U Trnečky wine bar in Uherské Hradiště. We’ll prepare a tailored offer.',
                'kw_en'    => 'private events, company party, Christmas party, celebration Uherské Hradiště, venue hire',
            ],
            'vouchers' => [
                'title_cs' => 'Dárkové poukazy na víno',
                'desc_cs'  => 'Dárkový poukaz do vinotéky U Trnečky v Uherském Hradišti v hodnotě 1 000, 2 000 nebo 3 000 Kč. Objednáte online, zaplatíte QR kódem a poukaz vám pošleme e-mailem.',
                'kw_cs'    => 'dárkový poukaz na víno, poukaz vinotéka, dárek víno Uherské Hradiště, voucher',
                'title_en' => 'Wine gift vouchers',
                'desc_en'  => 'A gift voucher for U Trnečky wine bar in Uherské Hradiště worth CZK 1,000, 2,000 or 3,000. Order online, pay by QR code and get it by email.',
                'kw_en'    => 'wine gift voucher, wine bar voucher, wine gift Uherské Hradiště',
            ],
            'gallery' => [
                'title_cs' => 'Fotogalerie',
                'desc_cs'  => 'Nahlédněte k nám – fotky z vinotéky U Trnečky v Uherském Hradišti, z našich akcí a večerů.',
                'kw_cs'    => 'fotogalerie, vinotéka Uherské Hradiště, fotky z akcí',
                'title_en' => 'Photo gallery',
                'desc_en'  => 'Take a look inside – photos of U Trnečky wine bar in Uherské Hradiště, our events and evenings.',
                'kw_en'    => 'photo gallery, wine bar Uherské Hradiště, event photos',
            ],
        ],
    ];
}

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
