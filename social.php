<?php
// social.php — Social report. extra1=platform, extra2=rounds

declare(strict_types=1);

function mod_social_run(string $target, string $platform, string $roundsRaw): array {
    $platform = strtolower(trim($platform)) ?: 'instagram';
    $rounds   = max(1, min(200, (int)($roundsRaw !== '' ? $roundsRaw : 5)));
    $map = [
        'instagram' => 'https://www.instagram.com/api/v1/users/{TARGET}/report/',
        'tiktok'    => 'https://www.tiktok.com/api/report/user/{TARGET}',
        'facebook'  => 'https://www.facebook.com/api/report/{TARGET}',
        'twitter'   => 'https://api.twitter.com/1.1/users/report.json?user={TARGET}',
    ];
    $url = str_replace('{TARGET}', rawurlencode($target), $map[$platform] ?? $map['instagram']);

    $proxies = cfg_proxies();
    $uas     = cfg_ua_pool();
    $reqs    = [];
    for ($i = 0; $i < $rounds; $i++) {
        $reqs[] = [
            'name'    => 'social_' . $platform,
            'event'   => 'report',
            'url'     => $url,
            'method'  => 'POST',
            'body'    => json_encode(['reason' => 'spam', 'target' => $target]),
            'headers' => ['Content-Type: application/json'],
            'ua'      => $uas[$i % count($uas)],
            'proxy'   => cfg_pick_proxy($proxies),
        ];
    }
    return run_waves($reqs, 'burst');
}