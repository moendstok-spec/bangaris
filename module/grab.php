<?php
declare(strict_types=1);

function mod_grab_run(string $target, string $platform, string $waitRaw): array {
    $phone    = cfg_normalize_phone($target);
    $platform = strtolower(trim($platform)) ?: 'all';
    $waitSec  = max(1, min(30, (int)($waitRaw !== '' ? $waitRaw : 10)));
    $relay    = cfg_wa_relay_url();

    if ($relay === '') {
        return [[
            'ok' => false, 'name' => 'grab_poller', 'event' => 'grab_poll',
            'code' => 0, 'msg' => 'WA relay belum diset — grab butuh relay Node jalan',
        ]];
    }

    $deadline = microtime(true) + $waitSec;
    $token = cfg_wa_relay_token();
    $proxies = cfg_proxies();
    $uas = cfg_ua_pool();
    $all = [];
    $idx = 0;
    while (microtime(true) < $deadline) {
        $reqs = [[
            'name'    => 'grab_relay',
            'event'   => 'grab_poll',
            'url'     => rtrim($relay, '/') . "/grab?id={$phone}&platform={$platform}",
            'method'  => 'GET',
            'headers' => ['Authorization: Bearer ' . $token],
            'ua'      => $uas[$idx % count($uas)],
            'proxy'   => cfg_pick_proxy($proxies),
            'timeout' => 5000,
        ]];
        $all = array_merge($all, dispatch_batch($reqs));
        $idx++;
        usleep(800000);
    }
    return $all ?: [['ok'=>false,'name'=>'grab_poller','event'=>'grab_poll','code'=>0,'msg'=>'no poll executed']];
}