<?php
declare(strict_types=1);

const KZ_API = true;
const KZ_ACCOUNT_API = true;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

require_once __DIR__ . '/account-store.php';
if (!accounts_enabled() || getenv('KZ_PROTECTED_EPISODE_ENABLED') !== '1') {
    http_response_code(503);
    echo '{"error":"disabled"}';
    exit;
}
require_once __DIR__ . '/common.php';
if (!account_request_same_origin()) reply(['error' => 'origin'], 403);

function episode_text($value): bool {
    return is_string($value) && strlen($value) > 0 && strlen($value) <= 400
        && preg_match('/^[^\p{C}]+$/uD', $value) === 1;
}

function episode_id($value): bool {
    return is_string($value) && preg_match('/^[a-z0-9-]{1,32}$/D', $value) === 1;
}

function episode_package(): array {
    $name = 'kz122-ball.json';
    $configured = getenv('KZ_PROTECTED_EPISODE_DIR');
    $directory = is_string($configured) && $configured !== '' ? realpath($configured) : false;
    $public = realpath(dirname(__DIR__));
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $webRoot = $documentRoot !== '' ? realpath($documentRoot) : false;
    if ($directory === false || $public === false
        || $directory === $public || str_starts_with($directory, $public . DIRECTORY_SEPARATOR)
        || ($webRoot !== false && ($directory === $webRoot || str_starts_with($directory, $webRoot . DIRECTORY_SEPARATOR)))) {
        throw new RuntimeException('Episode directory');
    }
    $path = realpath($directory . DIRECTORY_SEPARATOR . $name);
    if ($path === false || !is_file($path) || dirname($path) !== $directory) throw new RuntimeException('Episode file');
    $raw = file_get_contents($path, false, null, 0, 8193);
    if ($raw === false || strlen($raw) > 8192) throw new RuntimeException('Episode size');
    $package = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
    if (!is_array($package) || ($package['schema'] ?? null) !== 1
        || !episode_text($package['question'] ?? null) || !episode_text($package['success'] ?? null)
        || !episode_text($package['retry'] ?? null) || !episode_id($package['answer'] ?? null)
        || !isset($package['objects']) || !is_array($package['objects'])
        || !array_is_list_compat($package['objects']) || count($package['objects']) !== 2) {
        throw new RuntimeException('Episode package');
    }
    $objects = [];
    foreach ($package['objects'] as $object) {
        if (!is_array($object) || !episode_id($object['id'] ?? null) || isset($objects[$object['id']])
            || !episode_text($object['label'] ?? null) || !in_array($object['shape'] ?? null, ['book', 'ball'], true)
            || !is_string($object['color'] ?? null) || preg_match('/^#[a-fA-F0-9]{6}$/D', $object['color']) !== 1
            || !isset($object['x']) || (!is_int($object['x']) && !is_float($object['x']))
            || !is_finite($object['x']) || abs($object['x']) > 1.5) {
            throw new RuntimeException('Episode object');
        }
        $objects[$object['id']] = [
            'id' => $object['id'], 'label' => $object['label'], 'shape' => $object['shape'],
            'color' => $object['color'], 'x' => $object['x'],
        ];
    }
    if (!isset($objects[$package['answer']])) throw new RuntimeException('Episode answer');
    return [
        'question' => $package['question'], 'success' => $package['success'], 'retry' => $package['retry'],
        'answer' => $package['answer'], 'objects' => $objects,
    ];
}

$request = input();
$action = $request['action'] ?? null;
$account = $request['account_id'] ?? null;
$revision = $request['revision'] ?? null;
if (!in_array($action, ['load', 'answer', 'status'], true) || !uuid($account) || !is_int($revision) || $revision < 1) {
    reply(['error' => 'validation'], 422);
}
account_schema();
$error = account_policy_error($revision);
if ($error !== null) reply(['error' => $error], $error === 'update_required' ? 409 : 403);
$session = account_lookup_session($_COOKIE[KZ_ACCOUNT_COOKIE] ?? null, $_COOKIE[KZ_ACCOUNT_DEVICE_COOKIE] ?? null, time());
if (!$session || $session['id'] !== $account || (int)$session['revision'] !== $revision
    || !is_string($session['nick']) || $session['nick'] === '') reply(['error' => 'auth'], 401);
if ($action === 'status') reply(['ok' => true]);

$episode = episode_package();
if ($action === 'load') reply(['scene' => ['question' => $episode['question'], 'objects' => array_values($episode['objects'])]]);

$selected = $request['object_id'] ?? null;
if (!episode_id($selected) || !isset($episode['objects'][$selected])) reply(['error' => 'validation'], 422);
$correct = $selected === $episode['answer'];
reply(['correct' => $correct, 'message' => $correct ? $episode['success'] : $episode['retry']]);
