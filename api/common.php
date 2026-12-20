<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Almaty');

set_exception_handler(function (Throwable $error): void {
    if (defined('KZ_API') && $error instanceof PDOException && (int)($error->errorInfo[1] ?? 0) === 13) {
        // SQLITE_FULL may occur before the file-size limit is reached.
        try { space_rejections(true); } catch (Throwable $ignored) { /* Storage may also be physically full. */ }
    }
    // Never put request bodies, credentials, names or IPs in the error log.
    error_log('KZ: storage or service unavailable (' . get_class($error) . ').');
    http_response_code(503);
    header('Cache-Control: no-store');
    if (defined('KZ_API')) {
        header('Content-Type: application/json; charset=utf-8');
        echo '{"error":"unavailable"}';
    } else {
        if (ob_get_level() > 0) ob_clean();
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="ru"><meta charset="utf-8"><title>Сервис временно недоступен</title><p>Сервис временно недоступен</p></html>';
    }
});

// Independent of the client flag. Refuse before storage, input, IDs or quotas.
if (defined('KZ_API') && !defined('KZ_ACCOUNT_API') && !KZ_REGISTRATION_ENABLED) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    reply(['error' => 'disabled'], 503);
}

umask(0077);
if (!is_dir(KZ_DATA_DIR) || !is_writable(KZ_DATA_DIR)) throw new RuntimeException('Storage');

function db(): PDO {
    static $db;
    if ($db) return $db;
    $db = new PDO('sqlite:' . KZ_DB_PATH, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA busy_timeout = 5000; PRAGMA foreign_keys = ON');
    $pageSize = (int)$db->query('PRAGMA page_size')->fetchColumn();
    $db->exec('PRAGMA max_page_count = ' . intdiv(KZ_MAX_DB_MB * 1024 * 1024, $pageSize));
    // Additive migrations, safe to repeat on the first request of every worker.
    $db->exec('CREATE TABLE IF NOT EXISTS devices (id TEXT PRIMARY KEY, registered_at INTEGER NOT NULL, rate_start INTEGER NOT NULL, rate_count INTEGER NOT NULL DEFAULT 0);
        CREATE TABLE IF NOT EXISTS players (id TEXT PRIMARY KEY, device_id TEXT NOT NULL REFERENCES devices(id), name TEXT NOT NULL, registered_at INTEGER NOT NULL, UNIQUE(device_id, name));
        CREATE TABLE IF NOT EXISTS events (id TEXT PRIMARY KEY, player_id TEXT NOT NULL REFERENCES players(id), session_id TEXT NOT NULL, type TEXT NOT NULL CHECK(type IN (\'enter\',\'playing\',\'exit\')), mode TEXT NOT NULL CHECK(mode IN (\'2D\',\'3D\')), version TEXT NOT NULL, occurred_at INTEGER NOT NULL, received_at INTEGER NOT NULL, seconds INTEGER NOT NULL DEFAULT 0);
        CREATE INDEX IF NOT EXISTS events_player_time ON events(player_id, occurred_at);
        CREATE UNIQUE INDEX IF NOT EXISTS events_one_entry ON events(player_id, session_id) WHERE type = \'enter\';
        CREATE TABLE IF NOT EXISTS ip_budgets (id TEXT PRIMARY KEY, rate_start INTEGER NOT NULL, rate_count INTEGER NOT NULL, last_seen INTEGER NOT NULL);
        CREATE TABLE IF NOT EXISTS creation_budgets (id TEXT PRIMARY KEY, started_at INTEGER NOT NULL, count INTEGER NOT NULL);
        CREATE TABLE IF NOT EXISTS admin_budgets (id TEXT PRIMARY KEY, failures INTEGER NOT NULL DEFAULT 0, next_attempt INTEGER NOT NULL DEFAULT 0);
        CREATE TABLE IF NOT EXISTS counters (id TEXT PRIMARY KEY, value INTEGER NOT NULL DEFAULT 0);
        INSERT OR IGNORE INTO counters(id) VALUES (\'name_rejections\'), (\'retention_at\');');
    $columns = $db->query('PRAGMA table_info(players)')->fetchAll();
    if (!in_array('last_seen', array_column($columns, 'name'), true)) {
        // Serialize additive migration when several PHP workers start together.
        $db->exec('BEGIN IMMEDIATE');
        if (!in_array('last_seen', array_column($db->query('PRAGMA table_info(players)')->fetchAll(), 'name'), true)) {
            $db->exec('ALTER TABLE players ADD COLUMN last_seen INTEGER NOT NULL DEFAULT 0');
            $db->exec('UPDATE players SET last_seen = MAX(registered_at, COALESCE((SELECT MAX(received_at) FROM events WHERE player_id = players.id), 0))');
        }
        $db->exec('COMMIT');
    }
    $db->exec('CREATE INDEX IF NOT EXISTS ip_budgets_seen ON ip_budgets(last_seen); PRAGMA user_version = 2');
    retention($db);
    return $db;
}

function reply(array $value, int $status = 200): void {
    http_response_code($status);
    echo json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function input(): array {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Vary: Origin');
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && $origin !== KZ_ORIGIN) reply(['error' => 'origin'], 403);
    if ($origin === KZ_ORIGIN) header('Access-Control-Allow-Origin: ' . KZ_ORIGIN);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST'); reply(['error' => 'method'], 405);
    }
    // Reject foreign origins/methods before touching player budgets or storage.
    // Only API writes are refused; the owner must still be able to view/delete.
    if (is_file(KZ_DB_PATH) && filesize(KZ_DB_PATH) > KZ_MAX_DB_MB * 1024 * 1024) {
        space_rejections(true);
        throw new RuntimeException('Database size');
    }
    consume_ip_budget();
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') reply(['error' => 'content_type'], 415);
    $raw = file_get_contents('php://input', false, null, 0, 4097);
    if ($raw === false || strlen($raw) > 4096) reply(['error' => 'size'], 413);
    $value = json_decode($raw, true);
    if (!is_array($value) || array_is_list_compat($value)) reply(['error' => 'json'], 400);
    return $value;
}

// PHP 8.0 compatibility (array_is_list was added in 8.1).
function array_is_list_compat(array $value): bool { return $value === [] || array_keys($value) === range(0, count($value) - 1); }
function uuid($value): bool { return is_string($value) && preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D', $value) === 1; }
function new_id(): string {
    $bytes = random_bytes(16); $bytes[6] = chr((ord($bytes[6]) & 15) | 64); $bytes[8] = chr((ord($bytes[8]) & 63) | 128);
    $hex = bin2hex($bytes);
    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20);
}
function query(string $sql, array $params = []): PDOStatement {
    $statement = db()->prepare($sql); $statement->execute($params); return $statement;
}
// Separate from SQLite so a full database cannot prevent counting rejections.
function space_rejections(bool $increment = false): int {
    $path = KZ_DATA_DIR . '/space-rejections.txt';
    if (!$increment && !is_file($path)) return 0;
    $handle = fopen($path, $increment ? 'c+' : 'r');
    if (!$handle) throw new RuntimeException('Counter storage');
    try {
        if (!flock($handle, $increment ? LOCK_EX : LOCK_SH)) throw new RuntimeException('Counter lock');
        $value = (int)stream_get_contents($handle, 32);
        if ($increment) {
            $value = min($value + 1, 2147483647);
            $encoded = (string)$value;
            if (!rewind($handle) || fwrite($handle, $encoded) !== strlen($encoded) || !ftruncate($handle, strlen($encoded)) || !fflush($handle)) throw new RuntimeException('Counter storage');
        }
        return $value;
    } finally { flock($handle, LOCK_UN); fclose($handle); }
}
// Caller holds the appropriate file lock. Exclusive creation never replaces a secret.
function private_code(string $path): string {
    if (!is_file($path)) {
        $handle = fopen($path, 'x');
        if (!$handle) throw new RuntimeException('Private storage');
        try {
            $code = bin2hex(random_bytes(16));
            if (!chmod($path, 0600) || fwrite($handle, $code) !== strlen($code) || !fflush($handle)) throw new RuntimeException('Private storage');
        } finally { fclose($handle); }
    }
    $code = file_get_contents($path);
    if (!is_string($code) || preg_match('/^[a-f0-9]{32}$/D', $code) !== 1) throw new RuntimeException('Private storage');
    return $code;
}
function storage_lock(string $name) {
    $lock = fopen(KZ_DATA_DIR . '/' . $name . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Lock');
    return $lock;
}
function secret_salt(): string {
    static $salt;
    if ($salt !== null) return $salt;
    $lock = storage_lock('storage');
    try { $salt = private_code(KZ_DATA_DIR . '/secret-salt'); }
    finally { flock($lock, LOCK_UN); fclose($lock); }
    return $salt;
}
function client_ip_id(): string {
    // REMOTE_ADDR only: do not trust a caller's forwarded IP header.
    return hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', secret_salt());
}
function consume_ip_budget(): void {
    $id = client_ip_id();
    $now = time();
    db()->exec('BEGIN IMMEDIATE');
    query('DELETE FROM ip_budgets WHERE last_seen < ?', [$now - 3600]);
    $row = query('SELECT rate_start, rate_count FROM ip_budgets WHERE id = ?', [$id])->fetch();
    $count = !$row || $now - (int)$row['rate_start'] >= 60 ? 0 : (int)$row['rate_count'];
    if ($count >= KZ_IP_REQUESTS_PER_MINUTE) limit_reply(60);
    query('INSERT OR REPLACE INTO ip_budgets(id, rate_start, rate_count, last_seen) VALUES (?, ?, ?, ?)', [$id, $count === 0 ? $now : $row['rate_start'], $count + 1, $now]);
    db()->exec('COMMIT');
}
// All creation counters are consumed in the same transaction as the new row.
function creation_budget(string $kind, int $limit, int $ipLimit, string $error = 'rate_limit'): void {
    $now = time();
    query('DELETE FROM creation_budgets WHERE started_at <= ?', [$now - 3600]);
    foreach ([$kind => $limit, $kind . ':ip:' . client_ip_id() => $ipLimit] as $id => $maximum) {
        $row = query('SELECT started_at, count FROM creation_budgets WHERE id = ?', [$id])->fetch();
        $count = $row ? (int)$row['count'] : 0;
        if ($count >= $maximum) limit_reply(max(1, 3600 - ($now - (int)$row['started_at'])), $error);
        query('INSERT OR REPLACE INTO creation_budgets(id, started_at, count) VALUES (?, ?, ?)', [$id, $count === 0 ? $now : $row['started_at'], $count + 1]);
    }
}
function limit_reply(int $retry, string $error = 'rate_limit'): void {
    db()->exec('ROLLBACK'); header('Retry-After: ' . $retry); reply(['error' => $error], 429);
}
// Called inside BEGIN IMMEDIATE: registration and event requests share one device budget.
function rate_limit(string $device, bool $create = false): void {
    $now = time();
    $row = query('SELECT rate_start, rate_count FROM devices WHERE id = ?', [$device])->fetch();
    if (!$row) {
        if (!$create) { db()->exec('ROLLBACK'); reply(['error' => 'device'], 422); }
        creation_budget('devices', KZ_NEW_DEVICES_PER_HOUR, KZ_NEW_DEVICES_PER_IP_HOUR, 'registration_limit');
        query('INSERT INTO devices(id, registered_at, rate_start) VALUES (?, ?, ?)', [$device, $now, $now]);
        $row = ['rate_start' => $now, 'rate_count' => 0];
    }
    $count = $now - (int)$row['rate_start'] >= 60 ? 0 : (int)$row['rate_count'];
    if ($count >= 180) limit_reply(60);
    query('UPDATE devices SET rate_start = ?, rate_count = ? WHERE id = ?', [$count === 0 ? $now : $row['rate_start'], $count + 1, $device]);
}
function consume_device_budget(string $device): void {
    db()->exec('BEGIN IMMEDIATE'); rate_limit($device); db()->exec('COMMIT');
}
function retention(PDO $db): void {
    if (KZ_RETENTION_EVENTS_DAYS === null && KZ_RETENTION_INACTIVE_DAYS === null) return;
    $db->exec('BEGIN IMMEDIATE');
    if ((int)$db->query("SELECT value FROM counters WHERE id = 'retention_at'")->fetchColumn() <= time() - 86400) {
        if (KZ_RETENTION_INACTIVE_DAYS !== null) {
            $cutoff = time() - max(1, (int)KZ_RETENTION_INACTIVE_DAYS) * 86400;
            $statement = $db->prepare('DELETE FROM events WHERE player_id IN (SELECT id FROM players WHERE MAX(registered_at, last_seen) < CAST(? AS INTEGER))'); $statement->execute([$cutoff]);
            $statement = $db->prepare('DELETE FROM players WHERE MAX(registered_at, last_seen) < CAST(? AS INTEGER)'); $statement->execute([$cutoff]);
            $db->exec('DELETE FROM devices WHERE NOT EXISTS (SELECT 1 FROM players WHERE device_id = devices.id)');
        }
        if (KZ_RETENTION_EVENTS_DAYS !== null) {
            $statement = $db->prepare('DELETE FROM events WHERE occurred_at < ?'); $statement->execute([time() - max(1, (int)KZ_RETENTION_EVENTS_DAYS) * 86400]);
        }
        $statement = $db->prepare("UPDATE counters SET value = ? WHERE id = 'retention_at'"); $statement->execute([time()]);
    }
    $db->exec('COMMIT');
}
