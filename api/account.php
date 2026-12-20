<?php
declare(strict_types=1);

const KZ_API = true;
const KZ_ACCOUNT_API = true;
require_once __DIR__ . '/account-store.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if (!accounts_enabled()) {
    http_response_code(503); echo '{"error":"disabled"}'; exit;
}
require_once __DIR__ . '/common.php';
if (!account_request_same_origin()) reply(['error' => 'origin'], 403);

function account_reply(array $result): void {
    $status = ['auth' => 401, 'update_required' => 409, 'access_closed' => 403, 'mail_unavailable' => 503];
    if (isset($result['account'])) $result['episode_enabled'] = getenv('KZ_PROTECTED_EPISODE_ENABLED') === '1';
    reply($result, $status[$result['error'] ?? ''] ?? 200);
}

function account_cookie(string $key, string $value, int $expires): void {
    setcookie($key, $value, ['expires' => $expires, 'path' => '/api/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
}

$data = input();
$action = $data['action'] ?? null;
$revision = $data['revision'] ?? null;
if (!is_int($revision) || $revision < 1 || !in_array($action, ['request_code', 'verify_code', 'set_name', 'status', 'logout'], true))
    reply(['error' => 'validation'], 422);
account_schema();
$error = account_policy_error($revision);
if ($error) account_reply(['error' => $error]);
$now = time();
$token = $_COOKIE[KZ_ACCOUNT_COOKIE] ?? null;
$device = $_COOKIE[KZ_ACCOUNT_DEVICE_COOKIE] ?? null;

if ($action === 'request_code' || $action === 'verify_code') {
    $email = account_email($data['email'] ?? null);
    if ($email === null) reply(['error' => 'validation'], 422);
    if ($action === 'request_code') {
        $error = account_request_code($email, $revision, $now);
        if ($error) account_reply(['error' => $error]);
        reply(['ok' => true], 202);
    }
    $code = $data['code'] ?? null;
    if (!is_string($code) || preg_match('/^[0-9]{6}$/D', $code) !== 1) reply(['error' => 'validation'], 422);
    $device = uuid($device) ? $device : new_id();
    $token = bin2hex(random_bytes(32));
    $result = account_verify_code($email, $code, $revision, $device, $token, $now);
    if (!isset($result['error'])) {
        account_cookie(KZ_ACCOUNT_DEVICE_COOKIE, $device, $now + 90 * 86400);
        account_cookie(KZ_ACCOUNT_COOKIE, $token, $now + KZ_ACCOUNT_SESSION_SECONDS);
    }
    account_reply($result);
}

if ($action === 'set_name') {
    $name = account_name($data['name'] ?? null);
    $accountId = $data['account_id'] ?? null;
    if ($name === null || !uuid($accountId)) reply(['error' => 'validation'], 422);
    account_reply(account_set_name($token, $device, $revision, $accountId, $name, $now));
}
$account = account_lookup_session($token, $device, $now);
if (!$account || (int)$account['revision'] !== $revision) account_reply(['error' => account_policy_error($revision) ?? 'auth']);
if ($action === 'logout') {
    $id = $data['account_id'] ?? null;
    if (!uuid($id) || $id !== $account['id']) account_reply(['error' => 'auth']);
    // An old logout response must not clear a cookie issued by a concurrent login.
    query('DELETE FROM kz_email_sessions WHERE account_id = ? AND session_digest = ?', [$id, hash('sha256', $token)]);
    reply(['ok' => true]);
}
account_reply(['account' => ['id' => $account['id'], 'nick' => $account['nick']], 'revision' => $revision]);
