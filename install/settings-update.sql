-- U Trnečky: fill all settings (admin → Nastavení + SEO) – MySQL / MariaDB.
-- Merges into the existing settings JSON in table `meta` (k = 'settings').
-- Keys not listed here (IČO, Instagram, Facebook, Google Analytics, reCAPTCHA keys,
-- site URL, closure, hero photo, GSC code) stay as they are – fill them in admin.
-- Requires MySQL 5.7.22+ / 8.0 or MariaDB 10.2.25+ (JSON_MERGE_PATCH).

SET NAMES utf8mb4;

INSERT INTO meta (k, v) VALUES ('settings', '{}')
  ON DUPLICATE KEY UPDATE k = k;

UPDATE meta
SET v = JSON_MERGE_PATCH(
  CASE WHEN JSON_VALID(v) THEN v ELSE '{}' END,
  '{
    "hours": {
        "1": {
            "open": true,
            "from": "10:30",
            "to": "16:00"
        },
        "2": {
            "open": true,
            "from": "10:30",
            "to": "16:00"
        },
        "3": {
            "open": true,
            "from": "10:30",
            "to": "16:00"
        },
        "4": {
            "open": true,
            "from": "10:30",
            "to": "16:00"
        },
        "5": {
            "open": true,
            "from": "13:00",
            "to": "22:00"
        },
        "6": {
            "open": true,
            "from": "13:00",
            "to": "22:00"
        },
        "7": {
            "open": true,
            "from": "13:00",
            "to": "22:00"
        }
    },
    "address": "Jindřicha Pruchy 76, 686 01 Uherské Hradiště",
    "contact_name": "Petr Ondra",
    "phone": "+420 732 746 817",
    "whatsapp": "+420 732 746 817",
    "email": "vinoteka@utrnecky.cz",
    "map_query": "U Trnečky, Jindřicha Pruchy 76, 686 01 Uherské Hradiště",
    "operator_name": "Petr Ondra",
    "operator_address": "Jindřicha Pruchy 76, 686 01 Uherské Hradiště",
    "retention_months": 12,
    "notify_types": [
        "table",
        "event",
        "inquiry"
    ],
    "recaptcha_score": 0.5,
    "table_enabled": true,
    "table_capacity": 20,
    "table_max_guests": 12,
    "table_durations": [
        60,
        90,
        120,
        180
    ],
    "table_step": 30,
    "table_lead": 60,
    "table_days_ahead": 60,
    "private_area": "50",
    "private_price": "7 000 Kč",
    "hero_photo_round": true,
    "seo_noindex": false,
    "seo_title_cs": "U Trnečky – Vinotéka Uherské Hradiště",
    "seo_desc_cs": "Vinotéka U Trnečky v ulici Jindřicha Pruchy v Uherském Hradišti. Vína, čepovaný Bernard, degustace, vánoční večírky a online rezervace stolu.",
    "seo_keywords_cs": "vinotéka Uherské Hradiště, víno, Bernard, degustace vín, vánoční večírek, soukromé akce, rezervace stolu",
    "seo_title_en": "U Trnečky – Wine bar Uherské Hradiště",
    "seo_desc_en": "U Trnečky wine bar on Jindřicha Pruchy street in Uherské Hradiště. Wines, Bernard beer on tap, tastings, Christmas parties and online table booking.",
    "seo_keywords_en": "wine bar Uherské Hradiště, wine, Bernard beer, wine tasting, Christmas party, private events, table booking",
    "seo_pages": {
        "home": {
            "title_cs": "U Trnečky – Vinotéka v Uherském Hradišti",
            "desc_cs": "Sklenka dobrého vína, čepovaný Bernard a něco k tomu. Vinotéka U Trnečky v Uherském Hradišti – akce, soukromé oslavy a rezervace online.",
            "kw_cs": "vinotéka Uherské Hradiště, víno, Bernard z čepu, Jindřicha Pruchy",
            "title_en": "U Trnečky – Wine bar in Uherské Hradiště",
            "desc_en": "A glass of good wine, Bernard on tap and a bite to go with it. U Trnečky wine bar in Uherské Hradiště – events, private parties and online booking.",
            "kw_en": "wine bar Uherské Hradiště, wine, Bernard on tap, Jindřicha Pruchy"
        },
        "booking": {
            "title_cs": "Rezervace stolu",
            "desc_cs": "Rezervujte si stůl ve vinotéce U Trnečky v Uherském Hradišti online. Vyberte den, počet osob a volný čas.",
            "kw_cs": "rezervace stolu, vinotéka Uherské Hradiště, rezervace online",
            "title_en": "Book a table",
            "desc_en": "Book a table at U Trnečky wine bar in Uherské Hradiště online. Choose a day, the number of guests and a free time slot.",
            "kw_en": "table booking, wine bar Uherské Hradiště, book online"
        },
        "menu": {
            "title_cs": "Nápojový lístek",
            "desc_cs": "Nápojový lístek vinotéky U Trnečky: vína, čepovaný Bernard, nealko a něco dobrého k vínu.",
            "kw_cs": "nápojový lístek, vína, Bernard z čepu, vinotéka Uherské Hradiště",
            "title_en": "Drinks menu",
            "desc_en": "The U Trnečky drinks menu: wines, Bernard beer on tap, soft drinks and something tasty to go with your wine.",
            "kw_en": "drinks menu, wines, Bernard on tap, wine bar Uherské Hradiště"
        },
        "events": {
            "title_cs": "Nadcházející akce",
            "desc_cs": "Vánoční večírky, degustace vín a další večery ve vinotéce U Trnečky v Uherském Hradišti. Místa si rezervujete rovnou online.",
            "kw_cs": "akce Uherské Hradiště, degustace vín, vánoční večírek, vinotéka",
            "title_en": "Upcoming events",
            "desc_en": "Christmas parties, wine tastings and other evenings at U Trnečky wine bar in Uherské Hradiště. Book your seats online.",
            "kw_en": "events Uherské Hradiště, wine tasting, Christmas party, wine bar"
        },
        "private": {
            "title_cs": "Soukromé akce a firemní večírky",
            "desc_cs": "Firemní vánoční večírek, narozeniny nebo rodinná oslava ve vinotéce U Trnečky v Uherském Hradišti. Připravíme nabídku na míru.",
            "kw_cs": "soukromé akce, firemní večírek, vánoční večírek, oslava Uherské Hradiště, pronájem vinotéky",
            "title_en": "Private events and company parties",
            "desc_en": "A company Christmas party, a birthday or a family celebration at U Trnečky wine bar in Uherské Hradiště. We’ll prepare a tailored offer.",
            "kw_en": "private events, company party, Christmas party, celebration Uherské Hradiště, venue hire"
        },
        "gallery": {
            "title_cs": "Fotogalerie",
            "desc_cs": "Nahlédněte k nám – fotky z vinotéky U Trnečky v Uherském Hradišti, z našich akcí a večerů.",
            "kw_cs": "fotogalerie, vinotéka Uherské Hradiště, fotky z akcí",
            "title_en": "Photo gallery",
            "desc_en": "Take a look inside – photos of U Trnečky wine bar in Uherské Hradiště, our events and evenings.",
            "kw_en": "photo gallery, wine bar Uherské Hradiště, event photos"
        }
    }
}'
)
WHERE k = 'settings';
