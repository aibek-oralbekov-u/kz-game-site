<?php
declare(strict_types=1);

// KZ-177: takes a crash record of the game. It is open to the whole internet, so the answer never says what was wrong.
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function kz_crash_reply(int $status): void
{
    http_response_code($status);
    echo $status === 201 ? '{"ok":true}' : '{"ok":false}';
    exit;
}

// Constants only. common.php is not used: it opens the players' database.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/crash-store.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    kz_crash_reply(405);
}
if (KZ_ORIGIN === '' || ($_SERVER['HTTP_ORIGIN'] ?? '') !== KZ_ORIGIN) kz_crash_reply(403);
if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') kz_crash_reply(415);
$body = file_get_contents('php://input', false, null, 0, KzCrashStore::MAX_BODY_BYTES + 1);
if ($body === false || strlen($body) > KzCrashStore::MAX_BODY_BYTES) kz_crash_reply(413);
// A wrong record is refused before the storage is touched.
$record = KzCrashStore::parse($body);
if ($record === null) kz_crash_reply(422);

$accepted = false;
try {
    $accepted = KzCrashStore::open(KZ_DATA_DIR, $_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__))->submit($_SERVER['REMOTE_ADDR'] ?? '', $record);
} catch (Throwable $error) {
    error_log('KZ: crash storage unavailable (' . get_class($error) . ').');
    kz_crash_reply(503);
}
if (!$accepted) header('Retry-After: 60');
kz_crash_reply($accepted ? 201 : 429);
