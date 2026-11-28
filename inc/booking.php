<?php
declare(strict_types=1);

/* Online table bookings – rules are set in admin → Nastavení → Online rezervace. */

function booking_cfg(): array
{
    $durations = setting('table_durations');
    $durations = is_array($durations) && $durations ? array_map('intval', $durations) : [60, 90, 120, 180];
    sort($durations);
    return [
        'enabled'    => (bool) setting('table_enabled', true),
        'capacity'   => max(1, (int) setting('table_capacity', 20)),    // seats in the venue
        'max_guests' => max(1, (int) setting('table_max_guests', 12)),  // larger groups -> private event
        'durations'  => $durations,                                     // minutes
        'step'       => max(15, (int) setting('table_step', 30)),       // start-time grid (minutes)
        'lead'       => max(0, (int) setting('table_lead', 60)),        // minimum minutes in advance
        'days_ahead' => max(1, (int) setting('table_days_ahead', 60)),
    ];
}

function hm_to_min(string $hm): int
{
    [$h, $m] = array_map('intval', explode(':', $hm) + [1 => 0]);
    return $h * 60 + $m;
}

function min_to_hm(int $min): string
{
    return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
}

function fmt_duration(int $min): string
{
    $h = $min / 60;
    $txt = fmod($h, 1.0) === 0.0 ? (string) (int) $h : number_format($h, 1, lang() === 'en' ? '.' : ',', '');
    return $txt . ' h';
}

/** Is the venue bookable on this date (open day, no closure, within the booking window)? */
function booking_date_ok(string $date): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        return false;
    }
    $cfg = booking_cfg();
    if ($date < today() || $date > date('Y-m-d', strtotime('+' . $cfg['days_ahead'] . ' days'))) {
        return false;
    }
    return !closure($date) && opening_hours()[(int) $d->format('N')]['open'];
}

/** Next bookable date from today (for the form default). */
function booking_next_date(): string
{
    for ($i = 0; $i < 14; $i++) {
        $d = date('Y-m-d', strtotime("+$i days"));
        if (booking_date_ok($d) && table_slots($d, booking_cfg()['durations'][0], 1)) {
            return $d;
        }
    }
    return today();
}

/** Peak number of booked guests at any moment inside [start, end). */
function table_load(array $bookings, int $start, int $end): int
{
    $points = [$start];
    foreach ($bookings as $b) {
        $s = hm_to_min($b['time']);
        if ($s > $start && $s < $end) {
            $points[] = $s;
        }
    }
    $peak = 0;
    foreach ($points as $p) {
        $sum = 0;
        foreach ($bookings as $b) {
            $s = hm_to_min($b['time']);
            if ($s <= $p && $p < $s + (int) $b['duration']) {
                $sum += (int) $b['guests'];
            }
        }
        $peak = max($peak, $sum);
    }
    return $peak;
}

function table_day_bookings(string $date): array
{
    return q_all("SELECT time, duration, guests FROM table_bookings WHERE date = ? AND status <> 'cancelled'", [$date]);
}

/**
 * Start times for a date: [['time' => 'HH:MM', 'ok' => bool], ...].
 * A time is offered only if the whole stay fits into opening hours; 'ok' = enough free seats.
 */
function table_slots(string $date, int $duration, int $guests): array
{
    if (!booking_date_ok($date)) {
        return [];
    }
    $cfg = booking_cfg();
    $h = opening_hours()[(int) date('N', strtotime($date))];
    $open = hm_to_min($h['from']);
    $close = hm_to_min($h['to']);
    $earliest = $date === today() ? hm_to_min(date('H:i')) + $cfg['lead'] : 0;
    $bookings = table_day_bookings($date);
    $slots = [];
    for ($t = $open; $t + $duration <= $close; $t += $cfg['step']) {
        if ($t < $earliest) {
            continue;
        }
        $slots[] = ['time' => min_to_hm($t), 'ok' => table_load($bookings, $t, $t + $duration) + $guests <= $cfg['capacity']];
    }
    return $slots;
}
