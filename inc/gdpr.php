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
    ];
}

function gdpr_erase(string $email): int
{
    $n = q('DELETE FROM table_bookings WHERE LOWER(email) = ?', [$email])->rowCount();
    $n += q('DELETE FROM reservations WHERE LOWER(email) = ?', [$email])->rowCount();
    $n += q('DELETE FROM inquiries WHERE LOWER(email) = ?', [$email])->rowCount();
    return $n;
}
