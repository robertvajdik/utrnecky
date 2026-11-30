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
    return (string) (20000 + (int) $v['id']);
}

function voucher_total(array $v): int
{
    return (int) $v['amount'] * (int) $v['qty'];
}

/** Payment / pickup instructions for the order e-mail and the thank-you page. */
function voucher_pay_text(array $v, string $l): string
{
    $tr = fn(string $k, array $vars = []) => t_lang($l, $k, $vars);
    if ($v['payment'] === 'transfer') {
        return $tr('voucher.pay_transfer', [
            'account' => voucher_cfg()['account'], 'vs' => voucher_vs($v), 'total' => fmt_price(voucher_total($v)),
        ]);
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
