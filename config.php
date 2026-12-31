<?php
// config.php — endpoint pools, TG token, proxy, UA

declare(strict_types=1);

const HTTP_TIMEOUT_MS = 3000;
const HTTP_CONNECT_MS = 2000;
const MAX_BATCH       = 10;

function cfg_local(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $f = __DIR__ . '/config.local.php';
    if (is_file($f)) {
        $d = require $f;
        if (is_array($d)) return $cache = $d;
    }
    return $cache = [];
}

function cfg_tg_bot_token(): string {
    $l = cfg_local();
    return $l['tg_bot_token'] ?? getenv('TG_BOT_TOKEN') ?: '';
}

function cfg_tg_chat_id(): string {
    $l = cfg_local();
    return $l['tg_chat_id'] ?? getenv('TG_CHAT_ID') ?: '';
}

function cfg_wa_relay_url(): string {
    $l = cfg_local();
    return $l['wa_relay_url'] ?? getenv('WA_RELAY_URL') ?: '';
}

function cfg_wa_relay_token(): string {
    $l = cfg_local();
    return $l['wa_relay_token'] ?? getenv('WA_RELAY_TOKEN') ?: 'bangaris-relay-key';
}

function cfg_sms_endpoints(): array {
    $json = __DIR__ . '/endpoints.json';
    if (is_file($json)) {
        $data = json_decode((string)file_get_contents($json), true);
        if (is_array($data) && !empty($data)) return $data;
    }
    return [];
}

function cfg_ua_pool(): array {
    return [
        'Mozilla/5.0 (Linux; Android 13; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Mobile Safari/537.36',
        'Mozilla/5.0 (Linux; Android 12; RMX3472) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Mobile Safari/537.36',
    ];
}

function cfg_proxies(): array {
    $f = __DIR__ . '/proxies.txt';
    if (!is_file($f)) return [];
    $lines = file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return array_values(array_filter(array_map('trim', $lines ?: []), fn($l) => $l !== '' && $l[0] !== '#'));
}
function cfg_pick_proxy(array $p): ?string { return $p ? $p[array_rand($p)] : null; }
function cfg_pick_ua(array $p): string { return $p[array_rand($p)]; }
function cfg_cookie(string $key): string {
    $l = cfg_local();
    return (string)($l[$key] ?? '');
}
function cfg_normalize_phone(string $raw): string {
    $d = preg_replace('/\D+/', '', $raw) ?? '';
    if (str_starts_with($d, '0')) return '62' . substr($d, 1);
    if (str_starts_with($d, '62')) return $d;
    if (str_starts_with($d, '8')) return '62' . $d;
    return $d;
}