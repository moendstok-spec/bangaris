<?php
// grab.php — Webhook grabber via relay lokal. extra1=platform, extra2=wait_seconds

declare(strict_types=1);

function mod_grab_run(string $target, string $platform, string $waitRaw): array {
    $phone    = cfg_normalize_phone($target);
    $platform = strtolower(trim($platform)) ?: 'all';
    $waitSec  = max(1, min(60, (int)($waitRaw !== '' ? $waitRaw : 30)));
    $deadline = microtime(true) + $waitSec;

    $relay = rtrim(cfg_wa_relay_url(), '/');
    $token = cfg_wa_relay_token();

    $relays = [
        ['name' => 'grab_relay_a', 'url' => "{$relay}/grab?id={$phone}&platform={$platform}"],
        ['name' => 'grab_relay_b', 'url' => "{$relay}/grab?id={$phone}&platform={$platform}&t=" . time()],
    ];

    $proxies = cfg_proxies();
    $uas     = cfg_ua_pool();
    $all     = [];
    $idx     = 0;

    while (microtime(true) < $deadline) {
        $reqs = [];
        foreach ($relays as $r) {
            $reqs[] = [
                'name'    => $r['name'],
                'event'   => 'grab_poll',
                'url'     => $r['url'],
                'method'  => 'GET',
                'headers' => ['Authorization: Bearer ' . $token],
                'ua'      => $uas[$idx % count($uas)],
                'proxy'   => cfg_pick_proxy($proxies),
                'timeout' => 5000,
            ];
            $idx++;
        }
        $all = array_merge($all, dispatch_batch($reqs));
        usleep(500000);
    }

    if (!$all) {
        return [[
            'ok' => false, 'name' => 'grab_poller', 'event' => 'grab_poll',
            'code' => 0, 'msg' => 'no poll executed',
        ]];
    }
    return $all;
}