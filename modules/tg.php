<?php
// tg.php — TG spam. extra1=pesan, extra2=rounds

declare(strict_types=1);

function mod_tg_run(string $target, string $msg, string $roundsRaw): array {
    $rounds  = max(1, min(200, (int)($roundsRaw !== '' ? $roundsRaw : 10)));
    $message = $msg !== '' ? $msg : 'spam';
    $token   = cfg_tg_bot_token();
    $chatId  = cfg_tg_chat_id();

    if ($token === '' || str_contains($token, 'ISI_TOKEN')) {
        return [[
            'ok' => false, 'name' => 'tg_bot', 'event' => 'tg_message',
            'code' => 0, 'msg' => 'TG_BOT_TOKEN belum diset di config.local.php',
        ]];
    }
    if ($chatId === '' || str_contains($chatId, 'GANTI')) {
        return [[
            'ok' => false, 'name' => 'tg_bot', 'event' => 'tg_message',
            'code' => 0, 'msg' => 'TG_CHAT_ID belum diset di config.local.php',
        ]];
    }

    $url     = "https://api.telegram.org/bot{$token}/sendMessage";
    $proxies = cfg_proxies();
    $uas     = cfg_ua_pool();
    $reqs    = [];
    for ($i = 0; $i < $rounds; $i++) {
        $reqs[] = [
            'name'    => 'tg_send',
            'event'   => 'tg_message',
            'url'     => $url,
            'method'  => 'POST',
            'body'    => json_encode([
                'chat_id' => $chatId,
                'text'    => $message . "\n[" . $target . "]",
            ]),
            'headers' => ['Content-Type: application/json'],
            'ua'      => $uas[$i % count($uas)],
            'proxy'   => cfg_pick_proxy($proxies),
            'timeout' => 8000,
        ];
    }
    return run_waves($reqs, 'burst');
}