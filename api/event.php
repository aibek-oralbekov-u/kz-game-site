<?php
declare(strict_types=1);
const KZ_API = true;
require_once __DIR__ . '/common.php';
$data = input();
if (!uuid($data['device_id'] ?? null)) reply(['error' => 'validation'], 422);
foreach (['player_id', 'event_id', 'session_id'] as $key) if (!uuid($data[$key] ?? null)) reply(['error' => 'validation'], 422);
$type = $data['type'] ?? null; $mode = $data['mode'] ?? null; $version = $data['version'] ?? null;
$at = $data['at'] ?? null; $sentAt = $data['sent_at'] ?? null; $seconds = $data['seconds'] ?? null;
if (!in_array($type, ['enter', 'playing', 'exit'], true) || !in_array($mode, ['2D', '3D'], true) || !is_string($version) || preg_match('/^[a-zA-Z0-9 .:_-]{1,80}$/D', $version) !== 1 || !is_int($at) || !is_int($sentAt) || abs($at) > 100000000000 || abs($sentAt) > 100000000000 || !is_int($seconds) || $seconds < 0 || $seconds > 60 || ($type === 'enter' && $seconds !== 0)) reply(['error' => 'validation'], 422);
// Both timestamps use the device clock; their difference preserves offline age.
$receivedAt = time();
$at = min($receivedAt, $at + ($receivedAt - $sentAt));
if ($at < $receivedAt - 30 * 86400) reply(['error' => 'expired'], 422);
consume_device_budget($data['device_id']);
db()->exec('BEGIN IMMEDIATE');
if (!query('SELECT id FROM players WHERE id = ? AND device_id = ?', [$data['player_id'], $data['device_id']])->fetch()) { db()->exec('ROLLBACK'); reply(['error' => 'player'], 422); }
// Closure follows server acceptance, regardless of the client's clock.
if (query("SELECT id FROM events WHERE player_id = ? AND session_id = ? AND type = 'exit'", [$data['player_id'], $data['session_id']])->fetch()) { db()->exec('ROLLBACK'); reply(['error' => 'session'], 422); }
// Idempotent delivery: retries cannot add visits or play time twice.
if (!query('SELECT id FROM events WHERE id = ?', [$data['event_id']])->fetch()) {
    // A repeated enter for the same player/session is an acknowledgement only.
    if ($type === 'enter' && query("SELECT id FROM events WHERE player_id = ? AND session_id = ? AND type = 'enter'", [$data['player_id'], $data['session_id']])->fetch()) { db()->exec('COMMIT'); reply(['ok' => true]); }
    $previous = query('SELECT occurred_at, type FROM events WHERE player_id = ? AND session_id = ? ORDER BY rowid DESC LIMIT 1', [$data['player_id'], $data['session_id']])->fetch();
    if ($type !== 'enter' && !$previous) { db()->exec('ROLLBACK'); reply(['error' => 'session'], 422); }
    if ($type !== 'enter' && $previous['type'] === 'exit') { db()->exec('ROLLBACK'); reply(['error' => 'session'], 422); }
    // Session exhaustion is permanent, even if the daily budget is also full.
    if ((int)query('SELECT COUNT(*) FROM events WHERE player_id = ? AND session_id = ?', [$data['player_id'], $data['session_id']])->fetchColumn() >= KZ_SESSION_EVENTS) { db()->exec('ROLLBACK'); reply(['error' => 'session_limit'], 422); }
    // Server receipt day prevents backdated/offline events bypassing the daily cap.
    $today = strtotime('today', $receivedAt);
    if ((int)query('SELECT COUNT(*) FROM events WHERE player_id = ? AND received_at >= ?', [$data['player_id'], $today])->fetchColumn() >= KZ_PLAYER_EVENTS_PER_DAY) limit_reply(max(1, strtotime('tomorrow', $receivedAt) - $receivedAt), 'player_limit');
    $seconds = $previous ? min($seconds, max(0, $at - (int)$previous['occurred_at'])) : 0;
    query('INSERT OR IGNORE INTO events(id, player_id, session_id, type, mode, version, occurred_at, received_at, seconds) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$data['event_id'], $data['player_id'], $data['session_id'], $type, $mode, $version, $at, $receivedAt, $seconds]);
    query('UPDATE players SET last_seen = MAX(last_seen, CAST(? AS INTEGER)) WHERE id = ?', [$receivedAt, $data['player_id']]);
}
db()->exec('COMMIT');
reply(['ok' => true]);
