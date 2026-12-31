<?php
declare(strict_types=1);

function mod_wa_run(string $target, string $msg, string $roundsRaw): array {
    $phone   = cfg_normalize_phone($target);
    $rounds  = max(1, min(50, (int)($roundsRaw !== '' ? $roundsRaw : 5)));
    $message = $msg !== '' ? $msg : 'spam';
    $relay   = cfg_wa_relay_url();

    if ($relay === '') {
        return [[
            'ok' => false, 'name' => 'wa_relay', 'event' => 'wa_send',
            'code' => 0, 'msg' => 'WA relay belum diset — butuh Node server (relay/server.js) di VPS/PC, bukan InfinityFree',
        ]];
    }

    $token   = cfg_wa_relay_token();
    $proxies = cfg_proxies();
    $uas     = cfg_ua_pool();
    $reqs    = [];
    for ($i = 0; $i < $rounds; $i++) {
        $reqs[] = [
            'name'    => 'wa_relay',
            'event'   => 'wa_send',
            'url'     => rtrim($relay, '/') . '/send',
            'method'  => 'POST',
            'body'    => json_encode(['phone' => $phone, 'message' => $message]),
            'headers' => ['Content-Type: application/json', 'Authorization: Bearer ' . $token],
            'ua'      => $uas[$i % count($uas)],
            'proxy'   => cfg_pick_proxy($proxies),
            'timeout' => 8000,
        ];
    }
    return run_waves($reqs, 'burst');
}