<?php
declare(strict_types=1);

// KZ-128: sign-in by nick, PIN and animal, city progress (pull/push).
const KZ_API = true;
const KZ_ACCOUNT_API = true; // Independent of the guest registration switch.
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
// Before common.php: it checks the data directory, and db() creates the file.
if (!KZ_NICK_ACCOUNTS_ENABLED) {
    http_response_code(503); echo '{"error":"disabled"}'; exit;
}
require_once __DIR__ . '/nick-store.php';
if (nick_missing_extensions() !== []) {
    http_response_code(503); echo '{"error":"unavailable"}'; exit;
}
require_once __DIR__ . '/account-store.php'; // account_request_same_origin()
require_once __DIR__ . '/common.php';
if (!account_request_same_origin()) reply(['error' => 'origin'], 403);

function nick_reply(array $result): void {
    $status = ['auth' => 401, 'disabled' => 403, 'nick_taken' => 409, 'conflict' => 409, 'size' => 413, 'corrupt' => 500, 'storage_full' => 503];
    if (($result['error'] ?? '') === 'storage_full') header('Retry-After: 3600');
    reply($result, $status[$result['error'] ?? ''] ?? 200);
}
function nick_cookie(string $key, string $value, int $expires): void {
    setcookie($key, $value, ['expires' => $expires, 'path' => '/api/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
}
// input() of common.php stops at 4096 bytes; a save needs its own reader.
function nick_input(): array {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); reply(['error' => 'method'], 405); }
    if (is_file(KZ_DB_PATH) && filesize(KZ_DB_PATH) > KZ_MAX_DB_MB * 1024 * 1024) {
        space_rejections(true);
        throw new RuntimeException('Database size');
    }
    consume_ip_budget();
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') reply(['error' => 'content_type'], 415);
    $limit = KZ_NICK_BODY_KB * 1024;
    if ((float)($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) reply(['error' => 'size'], 413);
    $raw = file_get_contents('php://input', false, null, 0, $limit + 1);
    if ($raw === false || strlen($raw) > $limit) reply(['error' => 'size'], 413);
    $value = json_decode($raw, true, 8);
    if (!is_array($value) || array_is_list_compat($value)) reply(['error' => 'json'], 400);
    return $value;
}

$data = nick_input();
$action = $data['action'] ?? null;
if (!in_array($action, ['status', 'register', 'login', 'logout', 'pull', 'push'], true)) reply(['error' => 'validation'], 422);
nick_schema();
if (!nick_salt_matches()) {
    error_log('KZ: secret-salt does not belong to this database.');
    reply(['error' => 'unavailable'], 503);
}
$now = time();
$token = $_COOKIE[KZ_NICK_COOKIE] ?? null;

if ($action === 'register' || $action === 'login') {
    $nick = nick_value($data['nick'] ?? null);
    if ($nick === null) reply(['error' => 'validation', 'field' => 'nick'], 422);
    $pin = $data['pin'] ?? null;
    if (!nick_pin_valid($pin)) reply(['error' => 'validation', 'field' => 'pin'], 422);
    $animal = $data['animal'] ?? null;
    if (!nick_animal_valid($animal)) reply(['error' => 'validation', 'field' => 'animal'], 422);
    $device = $data['device_id'] ?? null;
    if (!uuid($device)) reply(['error' => 'validation', 'field' => 'device_id'], 422);
    if ($action === 'register' && nick_pin_simple($pin)) reply(['error' => 'pin_simple'], 422);
    $secret = nick_secret($pin, $animal);
    $newToken = bin2hex(random_bytes(32));
    $deviceCookie = $_COOKIE[KZ_NICK_DEVICE_COOKIE] ?? null;
    $result = $action === 'register' ? nick_register($nick, $secret, $device, $newToken, $token, $now)
        : nick_login($nick, $secret, $device, $newToken, $token, $deviceCookie, $now);
    if (!isset($result['error'])) {
        $id = $result['account']['id'];
        $epoch = $result['device_epoch'];
        unset($result['device_epoch']);
        nick_cookie(KZ_NICK_COOKIE, $newToken, $now + KZ_NICK_SESSION_SECONDS);
        nick_cookie(KZ_NICK_DEVICE_COOKIE, nick_device_cookie($id, $epoch, nick_signed_device($deviceCookie, $id, $epoch) ?? bin2hex(random_bytes(16))), $now + KZ_NICK_DEVICE_SECONDS);
    }
    nick_reply($result);
}

if ($action === 'push') {
    $accountId = $data['account_id'] ?? null;
    // Before the save is parsed and compressed; nick_push() checks again under the lock.
    $error = nick_session_error(nick_session($token, $now), $accountId);
    if ($error !== null) nick_reply(['error' => $error]);
    $baseRev = $data['base_rev'] ?? null;
    $order = $data['journey_order'] ?? null;
    $version = nick_state_version($data['state'] ?? null);
    if (!is_int($baseRev) || $baseRev < 0 || $version === null
        || ($order !== null && (!is_string($order) || strlen($order) > 1024))) reply(['error' => 'validation'], 422);
    nick_reply(nick_push($token, $accountId, $baseRev, $data['state'], $version, $order, $now));
}

$session = nick_session($token, $now);
if ($action === 'status') {
    if ($session === null || (int)$session['disabled'] !== 0) reply(['enabled' => true, 'account' => null]);
    // Sliding term, at most one write a day. Zero rows: a parallel login or logout
    // has replaced this session, and its cookie must not come back.
    if ((int)$session['expires_at'] < $now + KZ_NICK_SESSION_SECONDS - 86400
        && query('UPDATE kz_nick_sessions SET expires_at = ? WHERE session_digest = ?', [$now + KZ_NICK_SESSION_SECONDS, $session['session_digest']])->rowCount() === 1) {
        nick_cookie(KZ_NICK_COOKIE, $token, $now + KZ_NICK_SESSION_SECONDS);
    }
    reply(['enabled' => true, 'account' => ['id' => $session['id'], 'nick' => $session['nick']], 'rev' => nick_rev($session['id'])]);
}
$error = nick_session_error($session, $data['account_id'] ?? null);
if ($action === 'logout') {
    // A stale request (its session was replaced) gets 401 and clears nothing.
    if ($error === 'auth') nick_reply(['error' => 'auth']);
    query('DELETE FROM kz_nick_sessions WHERE session_digest = ?', [$session['session_digest']]);
    nick_cookie(KZ_NICK_COOKIE, '', 1);
    reply(['ok' => true]);
}
if ($error !== null) nick_reply(['error' => $error]);
nick_reply(nick_progress($session['id']));
