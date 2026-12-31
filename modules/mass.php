<?php
// mass.php — Mass report. extra1=alasan, extra2=rounds

declare(strict_types=1);

function mod_mass_run(string $target, string $reason, string $roundsRaw): array {
    $rounds = max(1, min(200, (int)($roundsRaw !== '' ? $roundsRaw : 10)));
    $reason = $reason !== '' ? $reason : 'spam';

    $endpoints = [
        ['name' => 'mass_wa',     'url' => 'https://www.whatsapp.com/contact/report',  'method' => 'POST'],
        ['name' => 'mass_tg',     'url' => 'https://telegram.org/support',            'method' => 'POST'],
        ['name' => 'mass_ig',     'url' => 'https://www.instagram.com/api/v1/report', 'method' => 'POST'],
        ['name' => 'mass_fb',     'url' => 'https://www.facebook.com/help/contact',   'method' => 'POST'],
        ['name' => 'mass_tiktok', 'url' => 'https://www.tiktok.com/api/report',       'method' => 'POST'],
    ];

    $proxies = cfg_proxies();
    $uas     = cfg_ua_pool();
    $reqs    = [];
    for ($i = 0; $i < $rounds; $i++) {
        $ep = $endpoints[$i % count($endpoints)];
        $reqs[] = [
            'name'    => $ep['name'],
            'event'   => 'mass_report',
            'url'     => $ep['url'],
            'method'  => 'POST',
            'body'    => json_encode(['target' => $target, 'reason' => $reason]),
            'headers' => ['Content-Type: application/json'],
            'ua'      => $uas[$i % count($uas)],
            'proxy'   => cfg_pick_proxy($proxies),
        ];
    }
    return run_waves($reqs, 'burst');
}