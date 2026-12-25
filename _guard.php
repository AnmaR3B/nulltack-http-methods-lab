<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
//
// Lab safety guard. The target answers only loopback and private-network
// clients, so this deliberately vulnerable app can never be reached from the
// public internet. This is Burp-friendly: it works whether you hit the target
// at 127.0.0.1, ::1, or a LAN / VM IP (10/8, 172.16/12, 192.168/16) that you
// proxy through Burp Suite. Public / routable source addresses are refused.

function nulltack_is_lab_client(string $ip): bool {
    if ($ip === '') return false;

    // Normalise IPv4-mapped IPv6 (e.g. ::ffff:192.168.1.5)
    if (stripos($ip, '::ffff:') === 0) $ip = substr($ip, 7);

    if ($ip === '::1') return true;                        // IPv6 loopback

    if (strpos($ip, ':') !== false) {                      // other IPv6
        $b = @inet_pton($ip);
        if ($b !== false && strlen($b) === 16 && (ord($b[0]) & 0xfe) === 0xfc) {
            return true;                                   // fc00::/7 unique-local
        }
        return false;
    }

    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) return false;

    // filter_var returns false when the IP IS in a private or reserved range
    // (127/8 loopback, 10/8, 172.16/12, 192.168/16, 169.254/16). That is a
    // valid lab client. A public IP validates truthy and is refused.
    $isPublic = filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    );
    return $isPublic === false;
}

function nulltack_lab_guard(): void {
    if (nulltack_is_lab_client($_SERVER['REMOTE_ADDR'] ?? '')) return;
    http_response_code(403);
    header('Content-Type: text/plain');
    echo "NullTack lab target — refused.\n";
    echo "This deliberately vulnerable app answers only loopback and private-network clients.\n";
    echo "Run it on your own XAMPP / lab instance and proxy through Burp locally. nulltack.com\n";
    exit;
}
