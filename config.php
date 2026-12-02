<?php
/**
 * U Trnečky – konfigurace webu
 * Upravte údaje níže podle skutečnosti.
 */
return [
    'site_name' => 'U Trnečky',
    'timezone'  => 'Europe/Prague',

    // Kontaktní údaje (zobrazují se v patičce a v sekci Kontakt)
    // Výchozí hodnoty – adresu, kontakty, otevírací dobu, Instagram, Google Analytics,
    // reCAPTCHA a uzavření vinotéky lze měnit v administraci → Nastavení.
    'address'   => 'Jindřicha Pruchy 76, 686 01 Uherské Hradiště',
    'contact_name' => 'Petr Ondra',
    'phone'     => '+420 732 746 817',
    'whatsapp'  => '+420 732 746 817',          // číslo pro WhatsApp (prázdné = nezobrazovat)
    'email'     => 'vinoteka@utrnecky.cz',
    'map_query' => 'Jindřicha Pruchy 76, 686 01 Uherské Hradiště',
    // přesná poloha vchodu (mapa, navigace na webu i v mobilu) – z odkazu map_url
    'geo'       => ['lat' => 49.0702956, 'lng' => 17.458466],
    'map_url'   => 'https://maps.app.goo.gl/mSeuJbMUfrhTyjkw8',   // tlačítko „Otevřít v Google Mapách“

    // E-mailové notifikace (prázdné = neposílat)
    'notify_email' => 'vinoteka@utrnecky.cz',   // kam chodí nové rezervace a poptávky
    // Odesílatel (posílá se přes PHP mail(), viz smtp níže). Odpovědi hostů jdou na mail_reply_to.
    'mail_from'     => 'vinoteka@utrnecky.cz',
    'mail_reply_to' => 'vinoteka@utrnecky.cz',

    // Odesílání přes SMTP (prázdný host = PHP mail()). Heslo nesdílejte, soubor je chráněn .htaccess.
    'smtp' => [
        'host'   => '',                         // prázdné = PHP mail(); hosting blokuje odchozí SMTP (465 i 587). Dříve: smtp.cesky-hosting.cz
        'port'   => 587,
        'secure' => 'tls',                     // 'ssl' (port 465) nebo 'tls' (STARTTLS, port 587)
        'user'   => 'utrnecky@basketub.cz',
        'pass'   => '30iAZ5Rq71EJ',
    ],

    'max_guests_per_booking' => 20,
    'max_guests_private'     => 120,

    // Databáze: 'sqlite' (bez instalace) nebo 'mysql'
    'db' => [
        'driver' => 'mysql',
        'path'   => __DIR__ . '/data/utrnecky.sqlite',
        // pro MySQL / MariaDB:
        'host' => '127.0.0.1',
        'port' => '3306',                           // prázdné = výchozí 3306
        'name' => 'basketubcz08',
        'user' => 'basketubcz009',
        'pass' => 'aasdfawefvbz',
    ],

    // Klíč pro první nastavení hesla administrace (/admin). Po nastavení hesla už se nepoužívá.
    'admin_setup_key' => '847633ef8dc18c3952875b85',
];
