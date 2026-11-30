<?php
declare(strict_types=1);

/* Gift vouchers (dárkové poukazy): ordered online, paid by bank transfer or in the shop, sent as a printable link. */

const VOUCHER_STATUSES = [
    'new'       => 'Čeká na platbu',
    'paid'      => 'Zaplaceno',
    'sent'      => 'Odesláno / předáno',
    'redeemed'  => 'Uplatněno',
    'cancelled' => 'Zrušeno',
];
const VOUCHER_DELIVERY = ['email', 'pickup'];
const VOUCHER_PAYMENT = ['transfer', 'shop'];

/** Settings from admin → Nastavení → Dárkové poukazy. */
function voucher_cfg(): array
{
    $amounts = array_values(array_filter(array_map('intval', (array) setting('voucher_amounts', [1000, 2000, 3000])), fn($a) => $a > 0));
    sort($amounts);
    return [
        'enabled' => (bool) setting('voucher_enabled', true),
        'amounts' => $amounts ?: [1000, 2000, 3000],
        'account' => trim((string) setting('voucher_account', '')),
        'months'  => max(1, (int) setting('voucher_months', 12)),
        'max_qty' => 10,
    ];
}

/** Unique code like "UT-7KQM-4XPA" (no 0/O/1/I to avoid misreading). */
function voucher_new_code(): string
{
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $s = '';
        for ($i = 0; $i < 8; $i++) {
            $s .= $abc[random_int(0, strlen($abc) - 1)];
        }
        $code = 'UT-' . substr($s, 0, 4) . '-' . substr($s, 4);
    } while (voucher_by_code($code));
    return $code;
}

function voucher_codes(array $v): array
{
    return array_values(array_filter(array_map('trim', explode("\n", (string) $v['codes']))));
}

function voucher_redeemed(array $v): array
{
    return array_values(array_filter(array_map('trim', explode("\n", (string) ($v['redeemed'] ?? '')))));
}

/** Order containing this code, or null. */
function voucher_by_code(string $code): ?array
{
    $code = strtoupper(trim($code));
    if (!preg_match('/^UT-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $code)) {
        return null;
    }
    foreach (q_all('SELECT * FROM vouchers WHERE codes LIKE ?', ['%' . $code . '%']) as $v) {
        if (in_array($code, voucher_codes($v), true)) {
            return $v;
        }
    }
    return null;
}

/** Public link to the printable voucher(s). */
function voucher_url(array $v): string
{
    return site_url() . '/poukaz?t=' . $v['token'];
}

/** Variable symbol for the bank transfer = order number. */
function voucher_vs(array $v): string
{
    return (string) (($v['vs'] ?? '') !== '' ? $v['vs'] : (20000 + (int) $v['id']));
}

/**
 * New variable symbol = order date + order number that day: 2026113001 (30. 11. 2026, 1st order).
 * 10 digits – the maximum for a Czech VS. Stored with the order, so deleting an order never changes others.
 */
function voucher_new_vs(?string $datetime = null): string
{
    $day = date('Ymd', $datetime ? strtotime($datetime) : time());
    $max = (string) q_val('SELECT MAX(vs) FROM vouchers WHERE vs LIKE ?', [$day . '%']);
    $n = $max !== '' ? (int) substr($max, 8) + 1 : 1;
    return $day . str_pad((string) min($n, 99), 2, '0', STR_PAD_LEFT);
}

function voucher_total(array $v): int
{
    return (int) $v['amount'] * (int) $v['qty'];
}

/** Payment / pickup instructions for the order e-mail and the thank-you page. */
function voucher_pay_text(array $v, string $l, bool $qrLink = true): string
{
    $tr = fn(string $k, array $vars = []) => t_lang($l, $k, $vars);
    if ($v['payment'] === 'transfer') {
        return $tr('voucher.pay_transfer', [
            'account' => voucher_cfg()['account'], 'vs' => voucher_vs($v), 'total' => fmt_price(voucher_total($v)),
        ]) . ($qrLink && voucher_iban() ? "\n\n" . $tr('voucher.pay_qr_link', ['link' => voucher_url($v)]) : '');
    }
    return $tr('voucher.pay_shop', ['total' => fmt_price(voucher_total($v)), 'address' => (string) cfg('address')]);
}

/** E-mail the buyer the link to the printable voucher(s) and mark the order as sent. */
function voucher_send(array $v): bool
{
    $l = in_array($v['lang'], LANGS, true) ? $v['lang'] : 'cs';
    $ok = send_mail($v['email'], t_lang($l, 'mail.voucher_send.subject'), t_lang($l, 'mail.voucher_send.body', [
        'link' => voucher_url($v), 'qty' => (int) $v['qty'], 'amount' => fmt_price((int) $v['amount']),
        'valid' => $v['valid_until'] ? date('j. n. Y', strtotime($v['valid_until'])) : '',
    ]));
    if ($ok) {
        q("UPDATE vouchers SET status = 'sent', sent_at = ? WHERE id = ?", [date('Y-m-d H:i:s'), $v['id']]);
    }
    return $ok;
}

/** Mark paid: validity starts on the payment day. */
function voucher_mark_paid(int $id): void
{
    $months = voucher_cfg()['months'];
    q("UPDATE vouchers SET status = 'paid', paid_at = COALESCE(paid_at, ?), valid_until = COALESCE(valid_until, ?) WHERE id = ?",
        [date('Y-m-d H:i:s'), date('Y-m-d', strtotime("+$months months")), $id]);
}

/* ---------- QR Platba (Czech bank QR payment, SPD format) ---------- */

/**
 * IBAN of the shop's account from admin → Nastavení: accepts an IBAN ("CZ65 0800 …")
 * or a Czech account number ("19-2000145399/0800", "2000145399/0800"). Empty when it can't be read.
 */
function voucher_iban(?string $account = null): string
{
    $a = strtoupper(preg_replace('/\s+/', '', $account ?? voucher_cfg()['account']));
    if (preg_match('/^CZ\d{22}$/', $a)) {
        return $a;
    }
    if (!preg_match('/^(?:(\d{1,6})-)?(\d{2,10})\/(\d{4})$/', $a, $m)) {
        return '';
    }
    $bban = $m[3] . str_pad($m[1], 6, '0', STR_PAD_LEFT) . str_pad($m[2], 10, '0', STR_PAD_LEFT);
    // ISO 7064 mod 97-10: country "CZ" = 12 35, checksum placeholder 00
    $mod = 0;
    foreach (str_split($bban . '123500') as $d) {
        $mod = ($mod * 10 + (int) $d) % 97;
    }
    return 'CZ' . str_pad((string) (98 - $mod), 2, '0', STR_PAD_LEFT) . $bban;
}

/** Payment string read by Czech banking apps. */
function voucher_spd(array $v): string
{
    return 'SPD*1.0*ACC:' . voucher_iban() . '*AM:' . voucher_total($v) . '.00*CC:CZK*X-VS:' . voucher_vs($v)
         . '*MSG:DARKOVY POUKAZ ' . voucher_vs($v);
}

/** QR code image (rendered by api.qrserver.com – it only receives the shop's account, amount and order number). */
function voucher_qr_url(array $v): string
{
    return 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=8&ecc=M&data=' . rawurlencode(voucher_spd($v));
}

/** QR payment block for web pages (empty unless the order is paid by transfer and not paid yet). */
function voucher_qr_html(array $v): string
{
    if ($v['payment'] !== 'transfer' || $v['status'] !== 'new' || !voucher_iban()) {
        return '';
    }
    return '<figure class="voucher-qr"><img src="' . e(voucher_qr_url($v)) . '" width="200" height="200" alt="QR Platba ' . e(fmt_price(voucher_total($v))) . '">'
         . '<figcaption>' . e(t('voucher.qr')) . '</figcaption></figure>';
}
