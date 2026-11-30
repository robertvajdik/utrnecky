<?php
declare(strict_types=1);

/* GDPR helpers: operator details, data retention, per-guest lookup / erasure. */

function gdpr_operator(): array
{
    return [
        'name'    => (string) (setting('operator_name') ?: (cfg('contact_name') ?: cfg('site_name'))),
        'ico'     => (string) setting('operator_ico', ''),
        'address' => (string) (setting('operator_address') ?: cfg('address')),
    ];
}

function gdpr_retention_months(): int
{
    return max(1, (int) setting('retention_months', 12));
}

/** Delete bookings / enquiries older than the retention period. Returns number of deleted rows. */
function gdpr_cleanup(): int
{
    $cutoff = date('Y-m-d', strtotime('-' . gdpr_retention_months() . ' months'));
    $n = q('DELETE FROM table_bookings WHERE date < ?', [$cutoff])->rowCount();
    $n += q('DELETE FROM inquiries WHERE date < ?', [$cutoff])->rowCount();
    // vouchers: only once used up / cancelled, or expired – plus the retention period
    $n += q("DELETE FROM vouchers WHERE (status IN ('redeemed', 'cancelled') AND created_at < ?) OR (valid_until IS NOT NULL AND valid_until < ?)", [$cutoff . ' 00:00:00', $cutoff])->rowCount();
    $n += q('DELETE FROM reservations WHERE event_id IN (SELECT id FROM events WHERE date < ?)', [$cutoff])->rowCount();
    meta_set('gdpr_cleanup_at', date('Y-m-d'));
    return $n;
}

/** Run the cleanup at most once a day (called from the admin dashboard). */
function gdpr_cleanup_daily(): void
{
    if (meta_get('gdpr_cleanup_at') !== today()) {
        gdpr_cleanup();
    }
}

/** Everything we store about one e-mail address. */
function gdpr_find(string $email): array
{
    return [
        'table'   => q_all('SELECT id, date, time, duration, guests, name, email, phone, note, status, created_at FROM table_bookings WHERE LOWER(email) = ? ORDER BY date', [$email]),
        'event'   => q_all('SELECT r.id, e.title_cs AS event, e.date, r.guests, r.name, r.email, r.phone, r.note, r.status, r.created_at FROM reservations r JOIN events e ON e.id = r.event_id WHERE LOWER(r.email) = ? ORDER BY e.date', [$email]),
        'inquiry' => q_all('SELECT id, type, date, guests, catering, name, email, phone, message, status, created_at FROM inquiries WHERE LOWER(email) = ? ORDER BY date', [$email]),
        'voucher' => q_all('SELECT id, vs, amount, qty, codes, delivery, payment, name, email, phone, recipient, dedication, note, status, valid_until, created_at FROM vouchers WHERE LOWER(email) = ? ORDER BY created_at', [$email]),
    ];
}

/**
 * All guests we hold data about, one row per e-mail (case-insensitive):
 * [email, name, phone, table, event, inquiry, voucher, first, last] – newest activity first.
 */
function gdpr_people(string $filter = ''): array
{
    $rows = array_merge(
        q_all("SELECT 'table' AS k, email, name, phone, date, created_at FROM table_bookings"),
        q_all("SELECT 'event' AS k, r.email, r.name, r.phone, e.date, r.created_at FROM reservations r JOIN events e ON e.id = r.event_id"),
        q_all("SELECT 'inquiry' AS k, email, name, phone, date, created_at FROM inquiries"),
        q_all("SELECT 'voucher' AS k, email, name, phone, created_at AS date, created_at FROM vouchers")
    );
    usort($rows, fn($a, $b) => strcmp((string) $a['created_at'], (string) $b['created_at']));
    $people = [];
    foreach ($rows as $r) {
        $key = strtolower(trim((string) $r['email']));
        if ($key === '') {
            continue;
        }
        $p = $people[$key] ?? ['email' => $key, 'name' => '', 'phone' => '', 'table' => 0, 'event' => 0, 'inquiry' => 0, 'voucher' => 0, 'first' => $r['created_at'], 'last' => $r['created_at']];
        $p[$r['k']]++;
        // newest booking wins for name / phone
        $p['name'] = (string) $r['name'] !== '' ? (string) $r['name'] : $p['name'];
        $p['phone'] = (string) $r['phone'] !== '' ? (string) $r['phone'] : $p['phone'];
        $p['last'] = $r['created_at'];
        $people[$key] = $p;
    }
    if ($filter !== '') {
        $f = mb_strtolower($filter);
        $people = array_filter($people, fn($p) => str_contains(mb_strtolower($p['email'] . ' ' . $p['name'] . ' ' . $p['phone']), $f));
    }
    uasort($people, fn($a, $b) => strcmp((string) $b['last'], (string) $a['last']));
    return array_values($people);
}

function gdpr_erase(string $email): int
{
    $n = q('DELETE FROM table_bookings WHERE LOWER(email) = ?', [$email])->rowCount();
    $n += q('DELETE FROM reservations WHERE LOWER(email) = ?', [$email])->rowCount();
    $n += q('DELETE FROM inquiries WHERE LOWER(email) = ?', [$email])->rowCount();
    $n += q('DELETE FROM vouchers WHERE LOWER(email) = ?', [$email])->rowCount();
    return $n;
}
