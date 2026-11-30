<?php
declare(strict_types=1);

/** Shared PDO connection; creates the schema on first use. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $c = cfg('db');
    $pdo = db_connect($c);
    db_migrate($pdo, $c['driver']);
    return $pdo;
}

/** Open a connection (SQLite or MySQL/MariaDB) without touching the schema. */
function db_connect(array $c): PDO
{
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    if ($c['driver'] === 'mysql') {
        $dsn = "mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4" . (!empty($c['port']) ? ";port={$c['port']}" : '');
        $pdo = new PDO($dsn, $c['user'], $c['pass'], $opts);
        $pdo->exec("SET time_zone = '" . (new DateTime())->format('P') . "', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'");
    } else {
        $dir = dirname($c['path']);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $pdo = new PDO('sqlite:' . $c['path'], null, null, $opts);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->setAttribute(PDO::ATTR_TIMEOUT, 10);
    }
    return $pdo;
}

function is_mysql(): bool
{
    return cfg('db')['driver'] === 'mysql';
}

/** Run a prepared statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function q_val(string $sql, array $params = [])
{
    return q($sql, $params)->fetchColumn();
}

/** Insert a row and return its id. */
function db_insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = "INSERT INTO $table (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($data));
    return (int) db()->lastInsertId();
}

function db_update(string $table, int $id, array $data): void
{
    $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($data)));
    q("UPDATE $table SET $set WHERE id = ?", [...array_values($data), $id]);
}

function meta_get(string $k): ?string
{
    $v = q_val('SELECT v FROM meta WHERE k = ?', [$k]);
    return $v === false ? null : (string) $v;
}

function meta_set(string $k, string $v): void
{
    if (meta_get($k) === null) {
        q('INSERT INTO meta (k, v) VALUES (?, ?)', [$k, $v]);
    } else {
        q('UPDATE meta SET v = ? WHERE k = ?', [$v, $k]);
    }
}

function db_migrate(PDO $pdo, string $driver): void
{
    try {
        $ver = (int) $pdo->query("SELECT v FROM meta WHERE k = 'schema'")->fetchColumn();
    } catch (PDOException $e) {
        $ver = 0;
    }
    if ($ver >= 11) {
        return;
    }

    $my = $driver === 'mysql';
    $pk = $my ? 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $fk = $my ? 'INT UNSIGNED' : 'INTEGER';
    $tail = $my ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci' : '';

    $schema = [
        "CREATE TABLE IF NOT EXISTS meta (k VARCHAR(64) NOT NULL PRIMARY KEY, v TEXT)$tail",
        "CREATE TABLE IF NOT EXISTS events (
            id $pk,
            title_cs VARCHAR(200) NOT NULL, title_en VARCHAR(200) NOT NULL DEFAULT '',
            desc_cs TEXT, desc_en TEXT,
            category VARCHAR(20) NOT NULL DEFAULT 'other',
            date DATE NOT NULL, time_from VARCHAR(5) NOT NULL DEFAULT '', time_to VARCHAR(5) NOT NULL DEFAULT '',
            capacity INT NOT NULL DEFAULT 0, price VARCHAR(100) NOT NULL DEFAULT '',
            published TINYINT NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS reservations (
            id $pk,
            event_id $fk NOT NULL,
            name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL, phone VARCHAR(40) NOT NULL DEFAULT '',
            guests INT NOT NULL, note TEXT,
            status VARCHAR(12) NOT NULL DEFAULT 'new', lang VARCHAR(2) NOT NULL DEFAULT 'cs',
            created_at DATETIME NOT NULL,
            FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
        )$tail",
        "CREATE TABLE IF NOT EXISTS inquiries (
            id $pk,
            type VARCHAR(20) NOT NULL, date DATE NOT NULL, guests INT NOT NULL, catering TINYINT NOT NULL DEFAULT 0,
            name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL, phone VARCHAR(40) NOT NULL DEFAULT '',
            message TEXT, status VARCHAR(12) NOT NULL DEFAULT 'new', lang VARCHAR(2) NOT NULL DEFAULT 'cs',
            created_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS menu_categories (
            id $pk,
            kind VARCHAR(10) NOT NULL,
            name_cs VARCHAR(120) NOT NULL, name_en VARCHAR(120) NOT NULL DEFAULT '',
            sort INT NOT NULL DEFAULT 0
        )$tail",
        "CREATE TABLE IF NOT EXISTS menu_items (
            id $pk,
            category_id $fk NOT NULL,
            name_cs VARCHAR(200) NOT NULL, name_en VARCHAR(200) NOT NULL DEFAULT '',
            desc_cs VARCHAR(400) NOT NULL DEFAULT '', desc_en VARCHAR(400) NOT NULL DEFAULT '',
            amount VARCHAR(40) NOT NULL DEFAULT '', price INT NOT NULL DEFAULT 0,
            allergens VARCHAR(60) NOT NULL DEFAULT '',
            active TINYINT NOT NULL DEFAULT 1, sort INT NOT NULL DEFAULT 0,
            FOREIGN KEY (category_id) REFERENCES menu_categories(id) ON DELETE CASCADE
        )$tail",
        ($my ? 'CREATE INDEX ' : 'CREATE INDEX IF NOT EXISTS ') . 'idx_res_event ON reservations(event_id)',
        ($my ? 'CREATE INDEX ' : 'CREATE INDEX IF NOT EXISTS ') . 'idx_items_cat ON menu_items(category_id)',
    ];
    if ($ver < 1) {
        foreach ($schema as $sql) {
            $pdo->exec($sql);
        }
        db_seed($pdo);
        $pdo->prepare("INSERT INTO meta (k, v) VALUES ('schema', '1')")->execute();
    }

    // v2: online table bookings
    $pdo->exec("CREATE TABLE IF NOT EXISTS table_bookings (
        id $pk,
        date DATE NOT NULL, time VARCHAR(5) NOT NULL, duration INT NOT NULL, guests INT NOT NULL,
        name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL, phone VARCHAR(40) NOT NULL DEFAULT '',
        note TEXT, status VARCHAR(12) NOT NULL DEFAULT 'new', lang VARCHAR(2) NOT NULL DEFAULT 'cs',
        created_at DATETIME NOT NULL
    )$tail");
    try {
        $pdo->exec(($my ? 'CREATE INDEX ' : 'CREATE INDEX IF NOT EXISTS ') . 'idx_tb_date ON table_bookings(date)');
    } catch (PDOException $e) {
        // index already exists (MySQL)
    }
    // v3: photo gallery
    $pdo->exec("CREATE TABLE IF NOT EXISTS gallery (
        id $pk,
        file VARCHAR(200) NOT NULL, thumb VARCHAR(200) NOT NULL,
        width INT NOT NULL DEFAULT 0, height INT NOT NULL DEFAULT 0,
        caption_cs VARCHAR(200) NOT NULL DEFAULT '', caption_en VARCHAR(200) NOT NULL DEFAULT '',
        sort INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL
    )$tail");
    // v4: multiple admin accounts (login = e-mail + password)
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id $pk,
        name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL,
        notify TINYINT NOT NULL DEFAULT 1, last_login DATETIME NULL, created_at DATETIME NOT NULL
    )$tail");
    $oldHash = $pdo->query("SELECT v FROM meta WHERE k = 'admin_hash'")->fetchColumn();
    if ($oldHash && !(int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn()) {
        // keep the existing password: it becomes the first admin account
        $email = (string) ($GLOBALS['config']['email'] ?: 'admin@example.com');
        $pdo->prepare('INSERT INTO admins (name, email, password, notify, created_at) VALUES (?, ?, ?, 1, ?)')
            ->execute(['Správce', strtolower($email), $oldHash, date('Y-m-d H:i:s')]);
        $pdo->exec("DELETE FROM meta WHERE k = 'admin_hash'");
    }
    $pdo->prepare("UPDATE meta SET v = '4' WHERE k = 'schema'")->execute();

    // v5: spirits and coffee in the drinks list (sample prices – edit in admin)
    $add = [
        ['Pálenky', 'Spirits', 25, [
            ['Slivovice', 'Plum brandy', '', '', '0,04 l', 59, ''],
            ['Hruškovice', 'Pear brandy', '', '', '0,04 l', 59, ''],
        ]],
        ['Káva', 'Coffee', 32, [
            ['Espresso', 'Espresso', '', '', '7 g', 49, ''],
            ['Espresso lungo', 'Espresso lungo', '', '', '7 g', 49, ''],
            ['Cappuccino', 'Cappuccino', '', '', '7 g', 65, '7'],
            ['Caffè latte', 'Caffè latte', '', '', '7 g', 69, '7'],
        ]],
    ];
    $hasCat = $pdo->prepare("SELECT COUNT(*) FROM menu_categories WHERE kind = 'drinks' AND name_cs = ?");
    $cat = $pdo->prepare("INSERT INTO menu_categories (kind, name_cs, name_en, sort) VALUES ('drinks', ?, ?, ?)");
    $item = $pdo->prepare('INSERT INTO menu_items (category_id,name_cs,name_en,desc_cs,desc_en,amount,price,allergens,sort) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach ($add as [$cs, $en, $sort, $items]) {
        $hasCat->execute([$cs]);
        if ((int) $hasCat->fetchColumn()) {
            continue; // already there (e.g. created by hand in admin)
        }
        $cat->execute([$cs, $en, $sort]);
        $cid = (int) $pdo->lastInsertId();
        foreach ($items as $i => $it) {
            $item->execute([$cid, ...$it, $i * 10]);
        }
    }
    $pdo->prepare("UPDATE meta SET v = '5' WHERE k = 'schema'")->execute();

    // v6: venue capacity for online table bookings = 20 seats
    $raw = $pdo->query("SELECT v FROM meta WHERE k = 'settings'")->fetchColumn();
    if ($raw !== false) {
        $s = json_decode((string) $raw, true) ?: [];
        $s['table_capacity'] = 20;
        $pdo->prepare("UPDATE meta SET v = ? WHERE k = 'settings'")->execute([json_encode($s, JSON_UNESCAPED_UNICODE)]);
    }
    $pdo->prepare("UPDATE meta SET v = '6' WHERE k = 'schema'")->execute();

    // v7: gallery photos can belong to an event ("fotky z akcí")
    try {
        $pdo->exec("ALTER TABLE gallery ADD COLUMN event_id $fk NULL");
    } catch (PDOException $e) {
        // column already exists
    }
    try {
        $pdo->exec(($my ? 'CREATE INDEX ' : 'CREATE INDEX IF NOT EXISTS ') . 'idx_gallery_event ON gallery(event_id)');
    } catch (PDOException $e) {
        // index already exists (MySQL)
    }
    $pdo->prepare("UPDATE meta SET v = '7' WHERE k = 'schema'")->execute();

    // v8: pinned "Prodejna" (shop) album in the gallery
    try {
        $pdo->exec('ALTER TABLE gallery ADD COLUMN shop TINYINT NOT NULL DEFAULT 0');
    } catch (PDOException $e) {
        // column already exists
    }
    $pdo->prepare("UPDATE meta SET v = '8' WHERE k = 'schema'")->execute();

    // v9: gift vouchers ordered online (dárkové poukazy)
    $pdo->exec("CREATE TABLE IF NOT EXISTS vouchers (
        id $pk,
        amount INT NOT NULL, qty INT NOT NULL DEFAULT 1, codes TEXT NOT NULL, token VARCHAR(40) NOT NULL,
        delivery VARCHAR(10) NOT NULL DEFAULT 'email', payment VARCHAR(10) NOT NULL DEFAULT 'transfer',
        name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL, phone VARCHAR(40) NOT NULL DEFAULT '',
        recipient VARCHAR(120) NOT NULL DEFAULT '', dedication VARCHAR(300) NOT NULL DEFAULT '', note TEXT, redeemed TEXT, vs VARCHAR(10) NOT NULL DEFAULT '',
        status VARCHAR(12) NOT NULL DEFAULT 'new', lang VARCHAR(2) NOT NULL DEFAULT 'cs',
        valid_until DATE NULL, paid_at DATETIME NULL, sent_at DATETIME NULL,
        created_at DATETIME NOT NULL
    )$tail");
    $pdo->prepare("UPDATE meta SET v = '9' WHERE k = 'schema'")->execute();

    // v10: voucher notifications on (the settings form showed the new type unchecked, so a save turned it off)
    $raw = $pdo->query("SELECT v FROM meta WHERE k = 'settings'")->fetchColumn();
    if ($raw !== false) {
        $s = json_decode((string) $raw, true) ?: [];
        if (isset($s['notify_types']) && is_array($s['notify_types']) && !in_array('voucher', $s['notify_types'], true)) {
            $s['notify_types'][] = 'voucher';
            $pdo->prepare("UPDATE meta SET v = ? WHERE k = 'settings'")->execute([json_encode($s, JSON_UNESCAPED_UNICODE)]);
        }
    }
    $pdo->prepare("UPDATE meta SET v = '10' WHERE k = 'schema'")->execute();

    // v11: voucher variable symbol = order date + number that day (2026113001)
    try {
        $pdo->exec("ALTER TABLE vouchers ADD COLUMN vs VARCHAR(10) NOT NULL DEFAULT ''");
    } catch (PDOException $e) {
        // column already exists (new install)
    }
    $perDay = [];
    $set = $pdo->prepare('UPDATE vouchers SET vs = ? WHERE id = ?');
    foreach ($pdo->query("SELECT id, created_at FROM vouchers WHERE vs = '' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $day = date('Ymd', strtotime((string) $r['created_at']));
        $perDay[$day] = ($perDay[$day] ?? 0) + 1;
        $set->execute([$day . str_pad((string) min($perDay[$day], 99), 2, '0', STR_PAD_LEFT), $r['id']]);
    }
    $pdo->prepare("UPDATE meta SET v = '11' WHERE k = 'schema'")->execute();
}

/** Ukázková data – v administraci je můžete upravit nebo smazat. */
function db_seed(PDO $pdo): void
{
    $now = date('Y-m-d H:i:s');
    $ins = $pdo->prepare('INSERT INTO events (title_cs,title_en,desc_cs,desc_en,category,date,time_from,time_to,capacity,price,published,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,1,?)');
    $year = (int) date('Y');
    $ins->execute([
        'Předvánoční degustace vín', 'Pre-Christmas wine tasting',
        "Večer s výběrem vín k vánočnímu stolu. Ochutnáte šest vzorků a k nim drobné pohoštění.",
        "An evening of wines for the Christmas table: six samples with small bites.",
        'tasting', "$year-12-10", '17:00', '21:00', 30, '450 Kč', $now,
    ]);
    $ins->execute([
        'Vánoční večírek U Trnečky', 'Christmas party at U Trnečky',
        "Sváteční večer s večeří, welcome drinkem, čepovaným Bernardem a vínem. Rezervujte místa pro sebe, přátele nebo celý tým.",
        "A festive evening with dinner, a welcome drink, Bernard on tap and wine. Book seats for yourself, friends or your whole team.",
        'christmas', "$year-12-17", '18:00', '23:00', 60, '690 Kč', $now,
    ]);

    $cat = $pdo->prepare('INSERT INTO menu_categories (kind,name_cs,name_en,sort) VALUES (?,?,?,?)');
    $item = $pdo->prepare('INSERT INTO menu_items (category_id,name_cs,name_en,desc_cs,desc_en,amount,price,allergens,sort) VALUES (?,?,?,?,?,?,?,?,?)');
    $seed = [
        ['drinks', 'Bílá vína', 'White wines', [
            ['Ryzlink rýnský', 'Riesling', 'suché', 'dry', '0,1 l', 45, '12'],
            ['Veltlínské zelené', 'Grüner Veltliner', 'suché', 'dry', '0,1 l', 42, '12'],
            ['Pálava', 'Pálava', 'polosladké', 'medium sweet', '0,1 l', 48, '12'],
        ]],
        ['drinks', 'Červená vína', 'Red wines', [
            ['Frankovka', 'Blaufränkisch', 'suché', 'dry', '0,1 l', 45, '12'],
            ['Svatovavřinecké', 'St. Laurent', 'suché', 'dry', '0,1 l', 45, '12'],
        ]],
        ['drinks', 'Pivo', 'Beer', [
            ['Bernard 11° světlý ležák', 'Bernard 11° pale lager', 'čepované', 'on tap', '0,5 l', 52, '1'],
            ['Bernard 11° světlý ležák', 'Bernard 11° pale lager', 'čepované', 'on tap', '0,3 l', 38, '1'],
        ]],
        ['drinks', 'Nealko', 'Soft drinks', [
            ['Minerální voda', 'Mineral water', '', '', '0,33 l', 39, ''],
            ['Domácí limonáda', 'Homemade lemonade', '', '', '0,4 l', 59, ''],
        ]],
        ['drinks', 'K vínu', 'Snacks', [
            ['Sýrový talíř', 'Cheese platter', 'výběr sýrů, pečivo', 'selection of cheeses, bread', '150 g', 145, '1,7'],
            ['Olivy', 'Olives', '', '', '100 g', 69, ''],
            ['Mandle pražené', 'Roasted almonds', '', '', '50 g', 55, '8'],
            ['Slané tyčinky', 'Salted sticks', '', '', '1 ks', 29, '1'],
            ['Brambůrky', 'Potato crisps', '', '', '60 g', 45, ''],
            ['Chlebíček', 'Open sandwich', 'obložený chlebíček', 'Czech open-faced sandwich', '1 ks', 45, '1,3,7'],
        ]],
    ];
    foreach ($seed as $ci => [$kind, $cs, $en, $items]) {
        $cat->execute([$kind, $cs, $en, $ci * 10]);
        $cid = (int) $pdo->lastInsertId();
        foreach ($items as $ii => $it) {
            $item->execute([$cid, ...$it, $ii * 10]);
        }
    }
}
