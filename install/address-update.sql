-- U Trnečky: new address (Jindřicha Pruchy 76) – MySQL / MariaDB.
-- Updates only the address-related keys in the settings JSON (table `meta`, k = 'settings');
-- everything else stays untouched. Same as editing admin → Nastavení + SEO by hand.

SET NAMES utf8mb4;

INSERT INTO meta (k, v) VALUES ('settings', '{}')
  ON DUPLICATE KEY UPDATE k = k;

UPDATE meta
SET v = JSON_MERGE_PATCH(
  CASE WHEN JSON_VALID(v) THEN v ELSE '{}' END,
  '{
    "address": "Jindřicha Pruchy 76, 686 01 Uherské Hradiště",
    "map_query": "U Trnečky, Jindřicha Pruchy 76, 686 01 Uherské Hradiště",
    "operator_address": "Jindřicha Pruchy 76, 686 01 Uherské Hradiště",
    "seo_desc_cs": "Vinotéka U Trnečky v ulici Jindřicha Pruchy v Uherském Hradišti. Vína, čepovaný Bernard, degustace, vánoční večírky a online rezervace stolu.",
    "seo_desc_en": "U Trnečky wine bar on Jindřicha Pruchy street in Uherské Hradiště. Wines, Bernard beer on tap, tastings, Christmas parties and online table booking."
  }'
)
WHERE k = 'settings';
