<?php
declare(strict_types=1);

/* Structured data for search engines (schema.org, JSON-LD). */

function json_ld(array $data): string
{
    $data = ['@context' => 'https://schema.org'] + $data;
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_PRETTY_PRINT) . "</script>\n";
}

function ld_abs(string $path): string
{
    return site_url() . '/' . strtok($path, '?');
}

/** "Jindřicha Pruchy 76, 686 01 Uherské Hradiště" -> PostalAddress */
function ld_address(): array
{
    $addr = (string) cfg('address');
    $out = ['@type' => 'PostalAddress'];
    if (preg_match('/^(.+?),\s*(\d{3}\s?\d{2})\s+(.+)$/u', $addr, $m)) {
        $out += ['streetAddress' => trim($m[1]), 'postalCode' => $m[2], 'addressLocality' => trim($m[3])];
    } else {
        $out['streetAddress'] = $addr;
    }
    return $out + ['addressCountry' => 'CZ'];
}

function ld_business(): array
{
    $base = site_url();
    $days = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $hours = [];
    foreach (opening_hours() as $d => $h) {
        if ($h['open']) {
            $hours[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'https://schema.org/' . $days[$d], 'opens' => $h['from'], 'closes' => $h['to']];
        }
    }
    $photo = hero_photo();
    $data = [
        '@type'       => 'BarOrPub',
        '@id'         => $base . '/#business',
        'name'        => cfg('site_name'),
        'description' => t('meta.description'),
        'url'         => $base . '/',
        'image'       => $photo ? ld_abs($photo['url']) : $base . '/assets/favicon.svg',
        'logo'        => $base . '/assets/img/logo-1200.png',
        'address'     => ld_address(),
        'hasMap'      => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(map_query()),
        'geo'         => !empty($GLOBALS['config']['geo']) ? ['@type' => 'GeoCoordinates', 'latitude' => $GLOBALS['config']['geo']['lat'], 'longitude' => $GLOBALS['config']['geo']['lng']] : null,
        'openingHoursSpecification' => $hours,
        'hasMenu'     => $base . '/menu',
        'paymentAccepted'     => 'Cash, Credit Card, Debit Card, QR payment',
        'currenciesAccepted'  => 'CZK',
        'acceptsReservations' => true,
        'amenityFeature' => [['@type' => 'LocationFeatureSpecification', 'name' => 'Wheelchair accessible', 'value' => true]],
    ];
    if (cfg('phone')) {
        $data['telephone'] = preg_replace('/[^+0-9]/', '', (string) cfg('phone'));
    }
    // e-mail deliberately left out: it would sit in the page as plain text for harvesters
    // (on the page it is only rendered encoded via protected_contact())
    $same = array_values(array_filter([(string) setting('instagram', ''), (string) setting('facebook', '')]));
    if ($same) {
        $data['sameAs'] = $same;
    }
    return $data;
}

/** ISO 8601 with the correct Prague offset for that date (CET / CEST). */
function ld_datetime(string $date, string $time): string
{
    if ($time === '') {
        return $date;
    }
    return (new DateTime("$date $time", new DateTimeZone(cfg('timezone'))))->format('c');
}

function ld_event(array $ev): array
{
    $base = site_url();
    $url = $base . '/event?id=' . (int) $ev['id'];
    $left = seats_left($ev);
    $data = [
        '@type'       => 'Event',
        'name'        => loc($ev, 'title'),
        'description' => loc($ev, 'desc'),
        'url'         => $url,
        'startDate'   => ld_datetime($ev['date'], $ev['time_from']),
        'eventStatus' => 'https://schema.org/EventScheduled',
        'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        'location'    => ['@type' => 'Place', 'name' => cfg('site_name'), 'address' => ld_address()],
        'organizer'   => ['@type' => 'Organization', 'name' => cfg('site_name'), 'url' => $base . '/'],
        'maximumAttendeeCapacity'   => (int) $ev['capacity'],
        'remainingAttendeeCapacity' => $left,
    ];
    if ($ev['time_to'] !== '') {
        $data['endDate'] = ld_datetime($ev['date'], $ev['time_to']);
    }
    $photo = hero_photo();
    if ($photo) {
        $data['image'] = [ld_abs($photo['url'])];
    }
    $offer = [
        '@type' => 'Offer', 'url' => $url, 'priceCurrency' => 'CZK',
        'availability' => $left > 0 ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
        'validFrom' => ld_datetime(substr((string) $ev['created_at'], 0, 10), substr((string) $ev['created_at'], 11, 5)),
    ];
    $price = preg_replace('/[^0-9]/', '', (string) $ev['price']);
    if ($price !== '') {
        $offer['price'] = (int) $price;
    }
    $data['offers'] = $offer;
    return $data;
}

function ld_menu(array $cats, array $items): array
{
    $sections = [];
    foreach ($cats as $c) {
        if (empty($items[$c['id']])) {
            continue;
        }
        $sections[] = [
            '@type' => 'MenuSection',
            'name'  => loc($c, 'name'),
            'hasMenuItem' => array_map(fn($it) => array_filter([
                '@type'       => 'MenuItem',
                'name'        => loc($it, 'name') . ($it['amount'] !== '' ? ' (' . $it['amount'] . ')' : ''),
                'description' => loc($it, 'desc') ?: null,
                'offers'      => ['@type' => 'Offer', 'price' => (int) $it['price'], 'priceCurrency' => 'CZK'],
            ]), $items[$c['id']]),
        ];
    }
    return ['@type' => 'Menu', 'name' => t('menu.title'), 'url' => site_url() . '/menu', 'inLanguage' => lang(), 'hasMenuSection' => $sections];
}
