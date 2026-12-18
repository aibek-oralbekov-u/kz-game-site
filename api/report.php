<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Vary: Origin');

function kz_report_reply(int $status, array $result): void
{
    http_response_code($status);
    echo json_encode($result, JSON_THROW_ON_ERROR);
    exit;
}

require_once __DIR__ . '/report-site.php';
// The server can stop intake independently of the game UI, before reading body or storage.
$origin = KzVoiceReportSite::origin();
if (!KzVoiceReportSite::enabled($origin)) kz_report_reply(503, ['error' => 'disabled']);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    kz_report_reply(405, ['error' => 'method']);
}
if (($_SERVER['HTTP_ORIGIN'] ?? '') !== $origin) {
    kz_report_reply(403, ['error' => 'origin']);
}

require_once __DIR__ . '/report-store.php';
if (($_SERVER['HTTP_X_KZ_REPORT_CONSENT'] ?? '') !== '1') kz_report_reply(422, ['error' => 'consent']);

if (strtolower(trim($_SERVER['CONTENT_TYPE'] ?? '')) !== 'audio/wav') kz_report_reply(415, ['error' => 'content_type']);
$requestId = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '';
if (!KzVoiceReportStore::validId($requestId)) kz_report_reply(422, ['error' => 'request_id']);
$declared = $_SERVER['CONTENT_LENGTH'] ?? '';
if ($declared !== '' && (!ctype_digit($declared) || (float)$declared > KzVoiceReportStore::MAX_WAV_BYTES)) {
    kz_report_reply(413, ['error' => 'size']);
}

try {
    $store = KzVoiceReportStore::open(KzVoiceReportSite::directory(), $_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__));
    if (!$store->allowRequest($_SERVER['REMOTE_ADDR'] ?? '')) {
        header('Retry-After: 60');
        kz_report_reply(429, ['error' => 'rate_limit']);
    }
    $wav = file_get_contents('php://input', false, null, 0, KzVoiceReportStore::MAX_WAV_BYTES + 1);
    if ($wav === false || strlen($wav) > KzVoiceReportStore::MAX_WAV_BYTES) kz_report_reply(413, ['error' => 'size']);
    $result = $store->submit($requestId, $wav);
    switch ($result['result']) {
        case 'created': kz_report_reply(201, ['id' => $result['id']]);
        case 'duplicate': kz_report_reply(200, ['id' => $result['id']]);
        case 'conflict': kz_report_reply(409, ['error' => 'request_conflict']);
        case 'full': kz_report_reply(503, ['error' => 'storage_full']);
        default: kz_report_reply(422, ['error' => 'wav']);
    }
} catch (Throwable $error) {
    error_log('KZ: voice report storage unavailable (' . get_class($error) . ').');
    kz_report_reply(503, ['error' => 'unavailable']);
}
