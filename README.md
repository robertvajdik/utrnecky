# U Trnečky – web

PHP 8.1+ web vinotéky (CZ / EN): nápojový lístek (vína, pivo, nealko, k vínu) se sdílením, akce s online rezervací míst, poptávky soukromých akcí a administrace.

## Spuštění lokálně

```
php -d extension=pdo_sqlite -d extension=gd -S 127.0.0.1:8000 router.php
```

Otevřete http://127.0.0.1:8000. Databáze (SQLite, `data/utrnecky.sqlite`) se vytvoří sama při prvním načtení, včetně ukázkových akcí a položek lístku.

## Administrace

`/admin/` – přihlášení e-mailem a heslem. Při prvním otevření zadejte **instalační klíč** z `config.php` (`admin_setup_key`) a vytvořte první účet správce; další přidáte v sekci **Správci**.

- **Rezervace stolů** – přehled online rezervací po dnech (čas od–do, počet osob, kontakt), vytížení vůči kapacitě, změna stavu, export CSV
- **Správci** – více účtů (každý svůj e-mail a heslo), u každého zapnutí e-mailových notifikací o nových rezervacích a poptávkách
- **GDPR** – vyhledání údajů hosta podle e-mailu, export (JSON) a trvalé smazání; staré rezervace se mažou automaticky
- **SEO** – titulek, popis a klíčová slova webu i jednotlivých stránek (CZ/EN) s náhledem ve Googlu, ověření Google Search Console, skrytí webu před vyhledávači (testovací adresa)
- **Fotogalerie** – nahrávání více fotek najednou (automaticky se zmenší a otočí), popisky CZ/EN, pořadí, mazání
- **Akce a rezervace** – vytváření akcí (CZ/EN, datum, čas, kapacita, cena), přehled rezervací, změna stavu, export do CSV (Excel)
- **Poptávky** – soukromé akce (vánoční / firemní večírek, narozeniny…)
- **Nápojový lístek** – kategorie (vína, pivo, nealko, k vínu…) a položky, množství, cena, alergeny, skrytí položky
- **Nastavení**
  - otevírací doba po dnech (+ poznámka CZ/EN)
  - **vinotéka zavřená** – dovolená / mimořádné uzavření od–do nebo do odvolání, se zprávou; na webu se zobrazí pruh (už 14 dní předem)
  - fotka švestky na úvodní stránce (výchozí: „Pflaumen“, Dinkum, Wikimedia Commons, CC0)
  - soukromé akce: plocha a cena pronájmu; hosté v poptávce volí catering ano/ne
  - adresa, kontaktní osoba, telefon, e-mail (na webu kódované proti spamu), Google Maps (mapa i navigace se řídí adresou), Instagram, Facebook
  - **Google Analytics** (Measurement ID) – spouští se až po souhlasu s cookies (lišta se zobrazí sama)
  - **Google reCAPTCHA v3** – ochrana rezervací a poptávek proti spamu (klíče z google.com/recaptcha/admin)
  - **online rezervace stolů**: zapnutí, kapacita podniku, max. osob, nabízené doby trvání, krok časů, min. předstih, kolik dní dopředu
  - **sitemap.xml + robots.txt** – generuje se tlačítkem a automaticky při uložení akce nebo nastavení

## Nasazení na hosting

1. Nahrajte celou složku. Kořenová složka by měla být zapisovatelná kvůli sitemap.xml a robots.txt (Apache – ochranu `data/`, `inc/` a `config.php` zajistí `.htaccess`).
   Adresy jsou bez `.php` (`/rezervace`, `/menu`…) – zajišťuje `.htaccess` (mod_rewrite); staré `.php` odkazy přesměrují (301).
   Na čistém **nginx** (bez Apache) nastavte ručně:
   `location ~ ^/(data|inc)/ { deny all; }`, `location ~ ^/(config|router)\.php$ { deny all; }` a
   `location / { try_files $uri $uri/ $uri.php$is_args$args; }`
2. Upravte `config.php`: adresa, telefon, e-mail, `notify_email` + `mail_from` (notifikace o rezervacích), **nový `admin_setup_key`**.
3. PHP rozšíření: `pdo_sqlite` (nebo `pdo_mysql`), `gd` (zmenšování fotek), `curl` (reCAPTCHA), ideálně `exif` (otočení fotek z mobilu). Složky `data/` a `assets/uploads/` musí být zapisovatelné.
4. Databáze: výchozí je SQLite (stačí zapisovatelná složka `data/`). **MySQL / MariaDB:**
   - nová instalace: v `config.php` nastavte `'driver' => 'mysql'` a přístupy – tabulky se vytvoří samy
     (nebo je importujte ručně z `install/mysql.sql`, pak vytvořte účet na `/admin/`);
   - přechod běžícího webu: otevřete `/install/migrate-mysql.php` (chce instalační klíč), který vytvoří tabulky
     a přenese všechna data ze SQLite; pak přepněte `config.php` na `mysql` a **smažte složku `install/`**.

## Struktura

```
index.php, menu.php, events.php, event.php, private.php   veřejné stránky
admin/                                                    administrace
inc/   bootstrap, db (schéma + ukázková data), funkce, překlady (inc/lang/cs.php, en.php), šablony
assets/css, assets/js, assets/favicon.svg
data/  SQLite databáze (neveřejné)
```

Texty webu (služby, nabídka, otevírací doba…) upravíte v `inc/lang/cs.php` a `inc/lang/en.php`.
