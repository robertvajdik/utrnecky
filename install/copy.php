<?php
declare(strict_types=1);

/* Copies all website data from one database to another (used for SQLite -> MySQL). */

const COPY_TABLES = ['meta', 'events', 'reservations', 'inquiries', 'menu_categories', 'menu_items', 'table_bookings', 'gallery', 'admins', 'vouchers'];

function db_columns(PDO $pdo, string $driver, string $table): array
{
    if ($driver === 'mysql') {
        return array_column($pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC), 'Field');
    }
    return array_column($pdo->query("PRAGMA table_info(\"$table\")")->fetchAll(PDO::FETCH_ASSOC), 'name');
}

/**
 * Replace the target's content with the source's (same ids, so links stay valid).
 * Returns [table => [source rows, target rows]]. All-or-nothing: rolls back on any error.
 */
function db_copy_all(PDO $src, PDO $dst, string $dstDriver): array
{
    $q = $dstDriver === 'mysql' ? fn($c) => "`$c`" : fn($c) => "\"$c\"";
    $dstDriver === 'mysql' ? $dst->exec('SET FOREIGN_KEY_CHECKS = 0') : $dst->exec('PRAGMA foreign_keys = OFF');
    $counts = [];
    $dst->beginTransaction();
    try {
        foreach (COPY_TABLES as $t) {
            $dst->exec('DELETE FROM ' . $q($t));
            $rows = $src->query("SELECT * FROM $t")->fetchAll(PDO::FETCH_ASSOC);
            if ($rows) {
                $cols = array_values(array_intersect(array_keys($rows[0]), db_columns($dst, $dstDriver, $t)));
                $ins = $dst->prepare('INSERT INTO ' . $q($t) . ' (' . implode(', ', array_map($q, $cols)) . ') VALUES ('
                                     . implode(', ', array_fill(0, count($cols), '?')) . ')');
                foreach ($rows as $r) {
                    $ins->execute(array_map(fn($c) => $r[$c], $cols));
                }
            }
            $counts[$t] = [count($rows), (int) $dst->query('SELECT COUNT(*) FROM ' . $q($t))->fetchColumn()];
        }
        $dst->commit();
    } catch (Throwable $e) {
        $dst->rollBack();
        throw $e;
    } finally {
        $dstDriver === 'mysql' ? $dst->exec('SET FOREIGN_KEY_CHECKS = 1') : $dst->exec('PRAGMA foreign_keys = ON');
    }
    return $counts;
}
