<?php
// wa.php — WA spam via Baileys relay lokal. extra1=pesan, extra2=rounds

declare(strict_types=1);

function mod_wa_run(string $target, string $msg, string $roundsRaw): array {
    $phone   = cfg_normalize_phone($target);
    $rounds  = max(1, min(200, (int)($roundsRaw !== '' ? $roundsRaw : 5)));
    $message = $msg !== '' ? $msg : 'spam';
    $relay   = rtrim(cfg_wa_relay_url(), '/');
    $token   = cfg_wa_relay_token();
    $proxies = cfg_proxies();
    $uas     = cfg_ua_pool();

    $reqs = [];
    for ($i = 0; $i < $rounds; $i++) {
        $reqs[] = [
            'name'    => 'wa_relay',
            'event'   => 'wa_send',
            'url'     => $relay . '/send',
            'method'  => 'POST',
            'body'    => json_encode(['phone' => $phone, 'message' => $message]),
            'headers' => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
            ],
            'ua'      => $uas[$i % count($uas)],
            'proxy'   => cfg_pick_proxy($proxies),
            'timeout' => 8000,
        ];
    }
    return run_waves($reqs, 'burst');
}