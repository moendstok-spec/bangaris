<?php
declare(strict_types=1);

function mod_tg_run(string $target, string $msg, string $roundsRaw): array {
    $rounds  = max(1, min(50, (int)($roundsRaw !== '' ? $roundsRaw : 5)));
    $message = $msg !== '' ? $msg : 'spam';
    $token   = cfg_tg_bot_token();
    $chatId  = cfg_tg_chat_id();

    if ($token === '' || $chatId === '') {
        return [[
            'ok' => false, 'name' => 'tg_bot', 'event' => 'tg_message',
            'code' => 0, 'msg' => 'TG token / chat_id belum diset di config.local.php',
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
            'body'    => json_encode(['chat_id' => $chatId, 'text' => $message . "\n[" . $target . "]"]),
            'headers' => ['Content-Type: application/json'],
            'ua'      => $uas[$i % count($uas)],
            'proxy'   => cfg_pick_proxy($proxies),
            'timeout' => 8000,
        ];
    }
    return run_waves($reqs, 'burst');
}