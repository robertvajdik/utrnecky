-- U Trnečky: akce (admin → Akce) – MySQL / MariaDB.
-- Vloží výchozí akce z webu, data jsou nastavena na prosinec 2026.
-- Stávající akce ani rezervace NEMAŽE (smazáním akce by se smazaly i rezervace na ni).
-- Akce se stejným názvem a datem se nevloží podruhé, skript lze spustit opakovaně.

SET NAMES utf8mb4;

INSERT INTO events (title_cs, title_en, desc_cs, desc_en, category, date, time_from, time_to, capacity, price, published, created_at)
SELECT 'Předvánoční degustace vín', 'Pre-Christmas wine tasting',
       'Večer s výběrem vín k vánočnímu stolu. Ochutnáte šest vzorků a k nim drobné pohoštění.',
       'An evening of wines for the Christmas table: six samples with small bites.',
       'tasting', '2026-12-10', '17:00', '21:00', 30, '450 Kč', 1, NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title_cs = 'Předvánoční degustace vín' AND date = '2026-12-10');

INSERT INTO events (title_cs, title_en, desc_cs, desc_en, category, date, time_from, time_to, capacity, price, published, created_at)
SELECT 'Vánoční večírek U Trnečky', 'Christmas party at U Trnečky',
       'Sváteční večer s večeří, welcome drinkem, čepovaným Bernardem a vínem. Rezervujte místa pro sebe, přátele nebo celý tým.',
       'A festive evening with dinner, a welcome drink, Bernard on tap and wine. Book seats for yourself, friends or your whole team.',
       'christmas', '2026-12-17', '18:00', '23:00', 60, '690 Kč', 1, NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM events WHERE title_cs = 'Vánoční večírek U Trnečky' AND date = '2026-12-17');
