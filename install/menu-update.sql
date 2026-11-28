-- U Trnečky: nápojový lístek (admin → Nápojový lístek) – MySQL / MariaDB.
-- POZOR: smaže stávající nápojový lístek a vloží výchozí. Ceny jsou ukázkové – upravte v administraci.

SET NAMES utf8mb4;
START TRANSACTION;

DELETE FROM menu_items;
DELETE FROM menu_categories;

-- Bílá vína
INSERT INTO menu_categories (id, kind, name_cs, name_en, sort) VALUES (1, 'drinks', 'Bílá vína', 'White wines', 0);
INSERT INTO menu_items (category_id, name_cs, name_en, desc_cs, desc_en, amount, price, allergens, active, sort) VALUES
  (1, 'Ryzlink rýnský', 'Riesling', 'suché', 'dry', '0,1 l', 45, '12', 1, 0),
  (1, 'Veltlínské zelené', 'Grüner Veltliner', 'suché', 'dry', '0,1 l', 42, '12', 1, 10),
  (1, 'Pálava', 'Pálava', 'polosladké', 'medium sweet', '0,1 l', 48, '12', 1, 20);

-- Červená vína
INSERT INTO menu_categories (id, kind, name_cs, name_en, sort) VALUES (2, 'drinks', 'Červená vína', 'Red wines', 10);
INSERT INTO menu_items (category_id, name_cs, name_en, desc_cs, desc_en, amount, price, allergens, active, sort) VALUES
  (2, 'Frankovka', 'Blaufränkisch', 'suché', 'dry', '0,1 l', 45, '12', 1, 0),
  (2, 'Svatovavřinecké', 'St. Laurent', 'suché', 'dry', '0,1 l', 45, '12', 1, 10);

-- Pivo
INSERT INTO menu_categories (id, kind, name_cs, name_en, sort) VALUES (3, 'drinks', 'Pivo', 'Beer', 20);
INSERT INTO menu_items (category_id, name_cs, name_en, desc_cs, desc_en, amount, price, allergens, active, sort) VALUES
  (3, 'Bernard 11° světlý ležák', 'Bernard 11° pale lager', 'čepované', 'on tap', '0,5 l', 52, '1', 1, 0),
  (3, 'Bernard 11° světlý ležák', 'Bernard 11° pale lager', 'čepované', 'on tap', '0,3 l', 38, '1', 1, 10);

-- Pálenky
INSERT INTO menu_categories (id, kind, name_cs, name_en, sort) VALUES (4, 'drinks', 'Pálenky', 'Spirits', 25);
INSERT INTO menu_items (category_id, name_cs, name_en, desc_cs, desc_en, amount, price, allergens, active, sort) VALUES
  (4, 'Slivovice', 'Plum brandy', '', '', '0,04 l', 59, '', 1, 0),
  (4, 'Hruškovice', 'Pear brandy', '', '', '0,04 l', 59, '', 1, 10);

-- Nealko
INSERT INTO menu_categories (id, kind, name_cs, name_en, sort) VALUES (5, 'drinks', 'Nealko', 'Soft drinks', 30);
INSERT INTO menu_items (category_id, name_cs, name_en, desc_cs, desc_en, amount, price, allergens, active, sort) VALUES
  (5, 'Minerální voda', 'Mineral water', '', '', '0,33 l', 39, '', 1, 0),
  (5, 'Domácí limonáda', 'Homemade lemonade', '', '', '0,4 l', 59, '', 1, 10);

-- Káva
INSERT INTO menu_categories (id, kind, name_cs, name_en, sort) VALUES (6, 'drinks', 'Káva', 'Coffee', 32);
INSERT INTO menu_items (category_id, name_cs, name_en, desc_cs, desc_en, amount, price, allergens, active, sort) VALUES
  (6, 'Espresso', 'Espresso', '', '', '7 g', 49, '', 1, 0),
  (6, 'Espresso lungo', 'Espresso lungo', '', '', '7 g', 49, '', 1, 10),
  (6, 'Cappuccino', 'Cappuccino', '', '', '7 g', 65, '7', 1, 20),
  (6, 'Caffè latte', 'Caffè latte', '', '', '7 g', 69, '7', 1, 30);

-- K vínu
INSERT INTO menu_categories (id, kind, name_cs, name_en, sort) VALUES (7, 'drinks', 'K vínu', 'Snacks', 40);
INSERT INTO menu_items (category_id, name_cs, name_en, desc_cs, desc_en, amount, price, allergens, active, sort) VALUES
  (7, 'Sýrový talíř', 'Cheese platter', 'výběr sýrů, pečivo', 'selection of cheeses, bread', '150 g', 145, '1,7', 1, 0),
  (7, 'Olivy', 'Olives', '', '', '100 g', 69, '', 1, 10),
  (7, 'Mandle pražené', 'Roasted almonds', '', '', '50 g', 55, '8', 1, 20),
  (7, 'Slané tyčinky', 'Salted sticks', '', '', '1 ks', 29, '1', 1, 30),
  (7, 'Brambůrky', 'Potato crisps', '', '', '60 g', 45, '', 1, 40),
  (7, 'Chlebíček', 'Open sandwich', 'obložený chlebíček', 'Czech open-faced sandwich', '1 ks', 45, '1,3,7', 1, 50);

COMMIT;
