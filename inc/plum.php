<?php
/** Plum (trnka) illustration. $id keeps gradient ids unique when used more than once per page. */
function plum_svg(string $id = 'p', string $class = ''): string
{
    return <<<SVG
<svg class="plum {$class}" viewBox="0 0 240 250" aria-hidden="true" focusable="false">
  <defs>
    <radialGradient id="{$id}-body" cx="36%" cy="34%" r="72%">
      <stop offset="0" stop-color="#8aa2ff"/>
      <stop offset=".28" stop-color="#4a5fd6"/>
      <stop offset=".7" stop-color="#26307f"/>
      <stop offset="1" stop-color="#121640"/>
    </radialGradient>
    <linearGradient id="{$id}-bloom" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#dfe7ff" stop-opacity=".55"/>
      <stop offset=".5" stop-color="#c7d3ff" stop-opacity=".12"/>
      <stop offset="1" stop-color="#ffffff" stop-opacity="0"/>
    </linearGradient>
    <linearGradient id="{$id}-leaf" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#a9c2ff"/>
      <stop offset="1" stop-color="#3d58b8"/>
    </linearGradient>
  </defs>
  <path class="plum-twig" d="M14 40 C 60 30, 100 44, 128 40 S 200 22, 228 34" fill="none" stroke="#c8d4ff" stroke-width="5" stroke-linecap="round"/>
  <g class="plum-leaf">
    <path d="M134 42 C 150 6, 196 0, 214 8 C 202 40, 170 58, 134 42 Z" fill="url(#{$id}-leaf)"/>
    <path d="M136 41 C 160 30, 186 18, 210 10" fill="none" stroke="#e6edff" stroke-opacity=".6" stroke-width="1.6"/>
  </g>
  <g class="plum-fruit">
    <path d="M124 40 C 122 58, 118 70, 116 84" fill="none" stroke="#c8d4ff" stroke-width="4" stroke-linecap="round"/>
    <path class="plum-body" d="M116 86 C 168 80, 196 124, 192 166 C 188 212, 150 238, 116 238 C 78 238, 42 210, 42 164 C 42 118, 72 90, 116 86 Z" fill="url(#{$id}-body)"/>
    <path d="M116 90 C 104 130, 104 190, 118 236" fill="none" stroke="#0f1438" stroke-opacity=".45" stroke-width="3" stroke-linecap="round"/>
    <path d="M116 86 C 168 80, 196 124, 192 166 C 188 212, 150 238, 116 238 C 78 238, 42 210, 42 164 C 42 118, 72 90, 116 86 Z" fill="url(#{$id}-bloom)"/>
    <ellipse class="plum-shine" cx="80" cy="130" rx="13" ry="24" transform="rotate(24 80 130)" fill="#ffffff" opacity=".45"/>
  </g>
</svg>
SVG;
}

/** Uploaded plum photo from admin → Nastavení, or null. */
function hero_photo(): ?array
{
    $saved = setting('hero_photo');
    if ($saved === null) {
        // default photo: "Bottle and glass of red wine" by congerdesign, Wikimedia Commons, CC0 (cropped)
        $path = 'assets/img/plum.jpg';
        $round = (bool) setting('hero_photo_round', true);
    } else {
        $path = (string) $saved;
        $round = !empty(setting('hero_photo_round'));
        if ($path === '' || !preg_match('~^assets/(uploads|img)/[a-z0-9._-]+$~', $path)) {
            return null; // photo removed in admin -> drawn plum
        }
    }
    if (!is_file(ROOT . '/' . $path)) {
        return null;
    }
    return ['url' => $path . '?v=' . filemtime(ROOT . '/' . $path), 'round' => $round];
}

/** Real photo when uploaded, otherwise the drawn plum. $prefix = '' or '../' (admin). */
function plum_visual(string $id, string $class, string $prefix = ''): string
{
    $p = hero_photo();
    if (!$p) {
        return plum_svg($id, $class);
    }
    return '<span class="plum plum-photo ' . e($class) . ($p['round'] ? ' is-round' : '') . '">'
         . '<img src="' . e($prefix . $p['url']) . '" alt="" width="800" height="800" decoding="async"'
         . (str_contains($class, 'plum-animated') ? ' fetchpriority="high"' : ' loading="lazy"') . '></span>';
}

/** Grape-cluster ornament with swirls (from the U Trnečky emblem), drawn in currentColor. */
function grape_divider(string $class = ''): string
{
    $swirl = '<path d="M14 46 C 70 22, 140 10, 196 22 C 222 28, 228 48, 214 54 C 202 59, 192 49, 200 41" stroke-width="5"/>'
           . '<path d="M64 52 C 118 42, 166 44, 196 60 C 208 67, 206 77, 196 76" stroke-width="2.5"/>';
    $g = '';
    foreach ([[280, 15, 12, 10], [254, 41, 12, 12], [280, 41, 12, 12], [306, 41, 12, 12], [267, 66, 12, 12], [293, 66, 12, 12], [280, 92, 12, 12]] as [$x, $y, $rx, $ry]) {
        $g .= '<ellipse cx="' . $x . '" cy="' . $y . '" rx="' . $rx . '" ry="' . $ry . '"/>';
    }
    return '<svg class="grape-divider ' . e($class) . '" viewBox="0 0 560 108" aria-hidden="true" focusable="false">'
         . '<g fill="none" stroke="currentColor" stroke-linecap="round">' . $swirl
         . '<g transform="translate(560 0) scale(-1 1)">' . $swirl . '</g></g>'
         . '<g fill="currentColor">' . $g . '</g></svg>';
}
