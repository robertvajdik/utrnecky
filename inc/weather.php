<?php
declare(strict_types=1);

/*
 * Current weather in Uherské Hradiště from Open-Meteo (free, no API key, CC BY 4.0).
 * Fetched by the server and cached in data/weather.json, so visitors never contact a third party.
 */

const WEATHER_LAT = 49.0697;
const WEATHER_LON = 17.4597;
const WEATHER_TTL = 1200; // seconds (20 min)

/** ['temp' => int, 'code' => int, 'time' => ts] or null when unavailable. */
function weather_now(): ?array
{
    $file = ROOT . '/data/weather.json';
    $cached = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;
    if (is_array($cached) && ($cached['fetched'] ?? 0) > time() - WEATHER_TTL) {
        return $cached;
    }

    $url = 'https://api.open-meteo.com/v1/forecast?latitude=' . WEATHER_LAT . '&longitude=' . WEATHER_LON
         . '&current=temperature_2m,weather_code,is_day&timezone=Europe%2FPrague';
    $json = weather_http_get($url);
    $data = $json ? json_decode($json, true) : null;
    if (isset($data['current']['temperature_2m'])) {
        $fresh = [
            'temp'    => (int) round((float) $data['current']['temperature_2m']),
            'code'    => (int) ($data['current']['weather_code'] ?? 0),
            'day'     => (int) ($data['current']['is_day'] ?? 1),
            'fetched' => time(),
        ];
        @file_put_contents($file, json_encode($fresh), LOCK_EX);
        return $fresh;
    }
    // service down: use the last value if it is less than 3 hours old, otherwise show nothing
    if (is_array($cached) && ($cached['fetched'] ?? 0) > time() - 10800) {
        @touch($file); // don't retry on every page view
        return $cached;
    }
    return null;
}

function weather_http_get(string $url): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_USERAGENT => 'utrnecky-web']);
        $res = curl_exec($ch);
        $ok = curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
        curl_close($ch);
        return $ok && is_string($res) ? $res : null;
    }
    $ctx = stream_context_create(['http' => ['timeout' => 3, 'header' => "User-Agent: utrnecky-web\r\n"]]);
    $res = @file_get_contents($url, false, $ctx);
    return is_string($res) ? $res : null;
}

/** WMO weather code -> [icon, translation key]. */
function weather_label(int $code, bool $day = true): array
{
    return match (true) {
        $code === 0                => [$day ? '☀️' : '🌙', 'wx.clear'],
        $code <= 2                 => [$day ? '🌤️' : '☁️', 'wx.partly'],
        $code === 3                => ['☁️', 'wx.cloudy'],
        $code === 45, $code === 48 => ['🌫️', 'wx.fog'],
        $code >= 51 && $code <= 57 => ['🌦️', 'wx.drizzle'],
        $code >= 61 && $code <= 67 => ['🌧️', 'wx.rain'],
        $code >= 71 && $code <= 77 => ['❄️', 'wx.snow'],
        $code >= 80 && $code <= 82 => ['🌦️', 'wx.showers'],
        $code >= 85 && $code <= 86 => ['🌨️', 'wx.snow'],
        $code >= 95                => ['⛈️', 'wx.storm'],
        default                    => ['🌡️', 'wx.unknown'],
    };
}

function weather_html(): string
{
    $w = weather_now();
    if (!$w) {
        return '';
    }
    [$icon, $key] = weather_label($w['code'], (bool) $w['day']);
    $temp = ($w['temp'] > 0 ? '' : ($w['temp'] < 0 ? '−' : '')) . abs($w['temp']) . ' °C';
    return '<p class="weather" title="' . e(t('wx.source')) . '"><span class="wx-icon" aria-hidden="true">' . $icon . '</span>'
         . '<span class="wx-temp">' . e($temp) . '</span>'
         . '<span class="wx-text">' . e(t($key)) . ' · Uherské Hradiště</span></p>';
}

/** Compact "🌙 −3 °C" chip for the top bar (every page). */
function weather_chip(): string
{
    $w = weather_now();
    if (!$w) {
        return '';
    }
    [$icon, $key] = weather_label($w['code'], (bool) $w['day']);
    $temp = ($w['temp'] < 0 ? '−' : '') . abs($w['temp']) . ' °C';
    $label = t($key) . ', ' . $temp . ' · Uherské Hradiště · ' . t('wx.credit');
    return '<span class="wx-chip" title="' . e($label) . '" aria-label="' . e($label) . '"><span aria-hidden="true">' . $icon . '</span> '
         . '<span class="wx-chip-temp" aria-hidden="true">' . e($temp) . '</span></span>';
}
