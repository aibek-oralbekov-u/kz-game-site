<?php
declare(strict_types=1);
const KZ_API = true;
require_once __DIR__ . '/common.php';
$data = input();
$device = $data['device_id'] ?? new_id();
$name = $data['name'] ?? null;
if (!uuid($device)) reply(['error' => 'validation'], 422);
// Same alphabet and 1..20 Unicode code points as city3d/profiles/store.ts.
if (!is_string($name) || strlen($name) > 80 || preg_match('/^[\p{L}\p{M}\p{Nd} _-]+$/uD', $name) !== 1 || preg_match_all('/./us', $name) > 20 || trim($name) !== $name) {
    query("UPDATE counters SET value = MIN(value + 1, 2147483647) WHERE id = 'name_rejections'");
    reply(['error' => 'validation'], 422);
}
db()->exec('BEGIN IMMEDIATE');
rate_limit($device, true);
if (!query('SELECT id FROM players WHERE device_id = ? AND name = ?', [$device, $name])->fetch()) {
    if ((int)query('SELECT COUNT(*) FROM players')->fetchColumn() >= KZ_MAX_PLAYERS) limit_reply(3600, 'registration_limit');
    creation_budget('players', KZ_NEW_PLAYERS_PER_HOUR, KZ_NEW_PLAYERS_PER_IP_HOUR, 'registration_limit');
    query('INSERT INTO players(id, device_id, name, registered_at, last_seen) VALUES (?, ?, ?, ?, ?)', [new_id(), $device, $name, time(), time()]);
}
$player = query('SELECT id FROM players WHERE device_id = ? AND name = ?', [$device, $name])->fetch();
db()->exec('COMMIT');
reply(['player_id' => $player['id'], 'device_id' => $device]);
