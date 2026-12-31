<?php
declare(strict_types=1);

function mod_social_run(string $target, string $platform, string $roundsRaw): array {
    $platform = strtolower(trim($platform)) ?: 'instagram';
    $rounds   = max(1, min(50, (int)($roundsRaw !== '' ? $roundsRaw : 5)));
    $user     = ltrim($target, '@');
    $proxies  = cfg_proxies();
    $uas      = cfg_ua_pool();

    $map = [
        'instagram' => "https://www.instagram.com/api/v1/users/web_profile_info/?username=" . rawurlencode($user),
        'tiktok'    => "https://www.tiktok.com/api/user/detail/?uniqueId=" . rawurlencode($user),
    ];
    $url = $map[$platform] ?? $map['instagram'];

    $reqs = [];
    for ($i = 0; $i < $rounds; $i++) {
        $reqs[] = [
            'name'    => 'social_' . $platform,
            'event'   => 'profile_check',
            'url'     => $url,
            'method'  => 'GET',
            'headers' => ['Accept: application/json', 'X-IG-App-ID: 936619743392459'],
            'ua'      => $uas[$i % count($uas)],
            'proxy'   => cfg_pick_proxy($proxies),
            'timeout' => 6000,
        ];
    }
    return run_waves($reqs, 'burst');
}