<?php
declare(strict_types=1);

function mod_brutal_run(string $target, string $msg, string $roundsRaw): array {
    $message = $msg !== '' ? $msg : 'brutal';
    $rounds  = max(1, min(200, (int)($roundsRaw !== '' ? $roundsRaw : 20)));
    $relay   = cfg_wa_relay_url();

    if ($relay === '') {
        return [[
            'ok' => false, 'name' => 'brutal_relay', 'event' => 'brutal_flood',
            'code' => 0, 'msg' => 'relay belum diset — brutal flood butuh relay Node jalan',
        ]];
    }

    $token   = cfg_wa_relay_token();
    $proxies = cfg_proxies();
    $uas     = cfg_ua_pool();
    $isPhone = preg_match('/^[0-9+]+$/', $target) === 1;
    $endpoints = $isPhone
        ? [['name'=>'brutal_wa','path'=>'/brutal/wa'], ['name'=>'brutal_sms','path'=>'/brutal/sms']]
        : [['name'=>'brutal_tg','path'=>'/brutal/tg'], ['name'=>'brutal_dm','path'=>'/brutal/dm']];

    $reqs = [];
    for ($i = 0; $i < $rounds; $i++) {
        $ep = $endpoints[$i % count($endpoints)];
        $reqs[] = [
            'name'    => $ep['name'],
            'event'   => 'brutal_flood',
            'url'     => rtrim($relay, '/') . $ep['path'],
            'method'  => 'POST',
            'body'    => json_encode(['target' => $target, 'message' => $message]),
            'headers' => ['Content-Type: application/json', 'Authorization: Bearer ' . $token],
            'ua'      => $uas[$i % count($uas)],
            'proxy'   => cfg_pick_proxy($proxies),
            'timeout' => 8000,
        ];
    }
    return run_waves($reqs, 'burst');
}