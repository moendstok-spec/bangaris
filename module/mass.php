<?php
declare(strict_types=1);

function mod_mass_run(string $target, string $reason, string $roundsRaw): array {
    $rounds = max(1, min(50, (int)($roundsRaw !== '' ? $roundsRaw : 5)));
    $reason = $reason !== '' ? $reason : 'spam';
    $proxies = cfg_proxies();
    $uas     = cfg_ua_pool();
    $reqs    = [];

    for ($i = 0; $i < $rounds; $i++) {
        $reqs[] = [
            'name'    => 'mass_report',
            'event'   => 'report',
            'url'     => 'https://www.instagram.com/api/v1/users/web_profile_info/?username=' . rawurlencode(ltrim($target, '@')),
            'method'  => 'GET',
            'headers' => ['Accept: application/json', 'X-IG-App-ID: 936619743392459'],
            'ua'      => $uas[$i % count($uas)],
            'proxy'   => cfg_pick_proxy($proxies),
            'timeout' => 6000,
        ];
    }
    return run_waves($reqs, 'burst');
}