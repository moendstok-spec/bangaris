<?php
// api.php — Bang Aris backend router

declare(strict_types=1);

@set_time_limit(0);
@ignore_user_abort(true);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST only']); exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/modules/dispatcher.php';
require_once __DIR__ . '/modules/sms.php';
require_once __DIR__ . '/modules/otp.php';
require_once __DIR__ . '/modules/grab.php';
require_once __DIR__ . '/modules/wa.php';
require_once __DIR__ . '/modules/tg.php';
require_once __DIR__ . '/modules/social.php';
require_once __DIR__ . '/modules/mass.php';
require_once __DIR__ . '/modules/phish.php';
require_once __DIR__ . '/modules/brutal.php';

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) { echo json_encode(['error' => 'invalid JSON']); exit; }

$module = strtolower(trim((string)($payload['module'] ?? '')));
$target = trim((string)($payload['target'] ?? ''));
$extra1 = (string)($payload['extra1'] ?? '');
$extra2 = (string)($payload['extra2'] ?? '');
$mode   = strtolower((string)($payload['mode'] ?? 'normal'));

if ($module === '') { echo json_encode(['error' => 'module required']); exit; }
if ($target === '') { echo json_encode(['error' => 'target required']); exit; }

try {
    switch ($module) {
        case 'otp':          $out = mod_otp_run($target, $extra1, $extra2, $mode); break;
        case 'sms':          $out = mod_sms_run($target, $extra1, $extra2, $mode); break;
        case 'grab':         $out = mod_grab_run($target, $extra1, $extra2); break;
        case 'wa':           $out = mod_wa_run($target, $extra1, $extra2); break;
        case 'tg':           $out = mod_tg_run($target, $extra1, $extra2); break;
        case 'social':       $out = mod_social_run($target, $extra1, $extra2); break;
        case 'mass':         $out = mod_mass_run($target, $extra1, $extra2); break;
        case 'phish':        $out = mod_phish_run($target, $extra1, $extra2); break;
        case 'brutal_flood': $out = mod_brutal_run($target, $extra1, $extra2); break;
        default:             echo json_encode(['error' => "unknown module: $module"]); exit;
    }
    echo json_encode(['results' => $out], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}