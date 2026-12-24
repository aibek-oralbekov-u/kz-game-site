<?php
declare(strict_types=1);

// KZ-128: accounts by nick, PIN and animal with the city save. Loaded only while
// KZ_NICK_ACCOUNTS_ENABLED is true; needs common.php (query, budgets, salt).
const KZ_NICK_COOKIE = 'kz_nick_session';
const KZ_NICK_DEVICE_COOKIE = 'kz_nick_device';
const KZ_NICK_SESSION_SECONDS = 90 * 86400;
const KZ_NICK_DEVICE_SECONDS = 365 * 86400;
const KZ_NICK_MAX_SESSIONS = 10;
const KZ_NICK_PAIR_FAILURES = 5;
const KZ_NICK_PAIR_SECONDS = 900;
const KZ_NICK_ADDRESS_FAILURES = 60;
const KZ_NICK_TOTAL_FAILURES = 50;
const KZ_NICK_HOUR = 3600;
// 87 984 secrets are few: without a daily limit 50 failures an hour try 1200 of them a day.
const KZ_NICK_DAY_FAILURES = 100;
const KZ_NICK_DAY = 86400;
// All signed devices of a nick together: more cookies must not mean more attempts.
const KZ_NICK_SIGNED_DAY_FAILURES = 480;
// The keys are part of the stored hash: a renamed key locks out its accounts.
const KZ_NICK_ANIMALS = ['fox' => 'Лиса', 'wolf' => 'Волк', 'bear' => 'Медведь', 'horse' => 'Лошадь', 'camel' => 'Верблюд',
    'eagle' => 'Орёл', 'turtle' => 'Черепаха', 'cat' => 'Кошка', 'rabbit' => 'Кролик'];

// Callable before common.php; without any of these nick.php answers 503 and the owner sees the names.
function nick_missing_extensions(): array {
    return array_keys(array_filter(['mbstring' => !function_exists('mb_strtolower'),
        'zlib' => !function_exists('gzcompress') || !function_exists('gzuncompress')]));
}

function nick_schema(): void {
    if (query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'kz_nick_meta'")->fetchColumn()) return;
    $saltCheck = nick_salt_check(); // Hex; computed before the lock, the salt has a file lock of its own.
    db()->exec("BEGIN IMMEDIATE;
    CREATE TABLE IF NOT EXISTS kz_nick_accounts (
        id TEXT PRIMARY KEY NOT NULL,
        nick TEXT NOT NULL,
        nick_key TEXT NOT NULL UNIQUE,
        pin_animal_hash TEXT NOT NULL,
        disabled INTEGER NOT NULL DEFAULT 0 CHECK(disabled IN (0, 1)),
        device_epoch INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL,
        last_login INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS kz_nick_sessions (
        session_digest TEXT PRIMARY KEY NOT NULL,
        account_id TEXT NOT NULL REFERENCES kz_nick_accounts(id) ON DELETE CASCADE,
        device_id TEXT NOT NULL,
        created_at INTEGER NOT NULL,
        expires_at INTEGER NOT NULL
    );
    CREATE INDEX IF NOT EXISTS kz_nick_sessions_expiry ON kz_nick_sessions(expires_at);
    CREATE TABLE IF NOT EXISTS kz_nick_progress (
        account_id TEXT PRIMARY KEY NOT NULL REFERENCES kz_nick_accounts(id) ON DELETE CASCADE,
        rev INTEGER NOT NULL CHECK(rev > 0),
        state BLOB NOT NULL,
        journey_order TEXT,
        state_version INTEGER NOT NULL,
        updated_at INTEGER NOT NULL,
        device_id TEXT NOT NULL
    );
    CREATE TABLE IF NOT EXISTS kz_nick_budgets (
        id TEXT PRIMARY KEY NOT NULL,
        failures INTEGER NOT NULL DEFAULT 0,
        started_at INTEGER NOT NULL,
        next_attempt INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS kz_nick_meta (id TEXT PRIMARY KEY NOT NULL, value TEXT NOT NULL);
    INSERT OR IGNORE INTO kz_nick_meta(id, value) VALUES ('salt_check', '$saltCheck');
    COMMIT;");
}
// common.php silently creates a missing secret-salt. With another salt every right
// PIN would look wrong, so the database remembers which salt it belongs to.
function nick_salt_check(): string { return hash_hmac('sha256', 'nick-salt-check', secret_salt()); }
function nick_salt_matches(): bool {
    $stored = query("SELECT value FROM kz_nick_meta WHERE id = 'salt_check'")->fetchColumn();
    return is_string($stored) && hash_equals($stored, nick_salt_check());
}

// Same alphabet and 1..20 code points as register.php. The client sends NFC;
// the server repeats it where the optional intl extension exists.
function nick_value($value): ?string {
    if (!is_string($value) || strlen($value) > 80) return null;
    if (class_exists('Normalizer')) $value = (string)Normalizer::normalize($value, Normalizer::FORM_C);
    return $value !== '' && trim($value) === $value && preg_match('/^[\p{L}\p{M}\p{Nd} _-]+$/uD', $value) === 1
        && preg_match_all('/./us', $value) <= 20 ? $value : null;
}
// SQLite lower() is ASCII only, so the unique key is computed here.
function nick_key(string $nick): string { return mb_strtolower($nick, 'UTF-8'); }

function nick_pin_valid($value): bool { return is_string($value) && preg_match('/^[0-9]{4}$/D', $value) === 1; }
function nick_animal_valid($value): bool { return is_string($value) && isset(KZ_NICK_ANIMALS[$value]); }
// Refused only when a PIN is set. Login answers a simple PIN as any other mistake.
function nick_pin_simple(string $pin): bool {
    return $pin === str_repeat($pin[0], 4) || strpos('0123456789', $pin) !== false || strpos('9876543210', $pin) !== false
        || in_array(substr($pin, 0, 2), ['19', '20'], true); // Years 1900-2099.
}
// One string for one hash: nothing stored tells which half was wrong. The salt file
// makes the database alone useless for guessing; without that file nobody can sign in.
// 64 hex characters: below the 72 bytes bcrypt reads, and no NUL bytes.
function nick_secret(string $pin, string $animal): string {
    return hash_hmac('sha256', 'nick-secret:' . $pin . ':' . $animal, secret_salt());
}
function nick_hash(string $secret): string {
    $hash = password_hash($secret, PASSWORD_DEFAULT);
    if (!is_string($hash)) throw new RuntimeException('Secret hash');
    return $hash;
}
// Not the hash of any known secret: an unknown nick costs the same bcrypt work as a real one.
function nick_dummy_hash(): string {
    return sprintf('$2y$%02d$', PASSWORD_BCRYPT_DEFAULT_COST) . '0n4hZNXJmcHwdgToTIyc5uthkVqSZh4oMl9utMN6HgKMM0OFZgbwK';
}

function nick_digest(string $value): string { return hash_hmac('sha256', 'kz-nick:' . $value, secret_salt()); }

// The signature covers one account: signing in to one's own account gives no
// exemption for somebody else's nick. A PIN reset raises the epoch, which voids the
// cookies issued to those who knew the old PIN. The cookie never authenticates anyone.
function nick_device_cookie(string $accountId, int $epoch, string $device): string {
    return $device . '.' . hash_hmac('sha256', 'nick-device:' . $accountId . ':' . $epoch . ':' . $device, secret_salt());
}
function nick_signed_device($cookie, string $accountId, int $epoch): ?string {
    if (!is_string($cookie) || preg_match('/^([a-f0-9]{32})\.[a-f0-9]{64}$/D', $cookie, $parts) !== 1) return null;
    return hash_equals(nick_device_cookie($accountId, $epoch, $parts[1]), $cookie) ? $parts[1] : null;
}

// Counts the attempt before the expensive hash, in a short transaction of its
// own. $limits: id => [maximum, window, pause]; pause 0 = until the window ends.
// Nothing is counted when any of the limits already refuses.
function nick_reserve(array $limits, int $now): array {
    db()->exec('BEGIN IMMEDIATE');
    query('DELETE FROM kz_nick_budgets WHERE started_at <= ? AND next_attempt <= ?', [$now - KZ_NICK_DAY, $now]);
    $rows = []; $retry = 0;
    foreach ($limits as $id => [$maximum, $window, $pause]) {
        $row = query('SELECT failures, started_at, next_attempt FROM kz_nick_budgets WHERE id = ?', [$id])->fetch();
        if ($row) $retry = max($retry, (int)$row['next_attempt'] - $now);
        $fresh = !$row || (int)$row['next_attempt'] > 0 || (int)$row['started_at'] <= $now - $window;
        $rows[$id] = $fresh ? [0, $now] : [(int)$row['failures'], (int)$row['started_at']];
    }
    if ($retry > 0) limit_reply($retry);
    $reserved = [];
    foreach ($limits as $id => [$maximum, $window, $pause]) {
        [$failures, $started] = $rows[$id];
        $next = $failures + 1 < $maximum ? 0 : ($pause > 0 ? $now + $pause : $started + $window);
        query('INSERT OR REPLACE INTO kz_nick_budgets(id, failures, started_at, next_attempt) VALUES (?, ?, ?, ?)', [$id, $failures + 1, $started, $next]);
        $reserved[$id] = $started;
    }
    db()->exec('COMMIT');
    return $reserved;
}
// Inside the caller's transaction: a right secret returns its reservation, so
// only real failures stay counted; the pair starts from zero.
function nick_release(array $reserved, string $pair): void {
    foreach ($reserved as $id => $started) {
        query('UPDATE kz_nick_budgets SET failures = MAX(0, failures - 1), next_attempt = 0 WHERE id = ? AND started_at = ?', [$id, $started]);
    }
    query('DELETE FROM kz_nick_budgets WHERE id = ?', [$pair]);
}
// Inside the caller's transaction: every counter of one nick.
function nick_clear_budgets(string $key): void {
    $digest = nick_digest($key);
    query('DELETE FROM kz_nick_budgets WHERE id IN (?, ?, ?) OR id GLOB ?',
        ['nick:' . $digest, 'nick-day:' . $digest, 'signed-day:' . $digest, 'pair:' . $digest . ':*']);
}

// Inside the caller's transaction. The browser holds one session cookie, so the
// session it replaces is removed together with the previous one of this device.
function nick_add_session(string $accountId, string $device, string $token, $oldToken, int $now): void {
    query('DELETE FROM kz_nick_sessions WHERE expires_at <= ? OR session_digest = ? OR (account_id = ? AND device_id = ?)',
        [$now, is_string($oldToken) ? hash('sha256', $oldToken) : '', $accountId, $device]);
    query('DELETE FROM kz_nick_sessions WHERE account_id = ? AND session_digest NOT IN (SELECT session_digest FROM kz_nick_sessions
        WHERE account_id = ? ORDER BY created_at DESC, rowid DESC LIMIT ' . (KZ_NICK_MAX_SESSIONS - 1) . ')', [$accountId, $accountId]);
    query('INSERT INTO kz_nick_sessions(session_digest, account_id, device_id, created_at, expires_at) VALUES (?, ?, ?, ?, ?)',
        [hash('sha256', $token), $accountId, $device, $now, $now + KZ_NICK_SESSION_SECONDS]);
    query('UPDATE kz_nick_accounts SET last_login = ? WHERE id = ?', [$now, $accountId]);
}
function nick_session($token, int $now): ?array {
    if (!is_string($token) || preg_match('/^[a-f0-9]{64}$/D', $token) !== 1) return null;
    $row = query('SELECT s.session_digest, s.device_id, s.expires_at, a.id, a.nick, a.disabled FROM kz_nick_sessions s
        JOIN kz_nick_accounts a ON a.id = s.account_id WHERE s.session_digest = ? AND s.expires_at > ?', [hash('sha256', $token), $now])->fetch();
    return $row ?: null;
}

// Daily limits of created accounts: id => maximum. The device ID comes from the request,
// so it stops a curious child, not a script; the address and the whole site stop the rest.
const KZ_NICK_CREATED_TOTAL = 'created-all';
function nick_creation_limits(string $device): array {
    return ['created-device:' . nick_digest('device-id:' . $device) => KZ_NEW_NICKS_PER_DEVICE_DAY,
        'created-ip:' . client_ip_id() => KZ_NEW_NICKS_PER_IP_DAY, KZ_NICK_CREATED_TOTAL => KZ_NEW_NICKS_PER_DAY];
}
function nick_created_count(string $id, int $now): int {
    return (int)query('SELECT failures FROM kz_nick_budgets WHERE id = ? AND started_at > ?', [$id, $now - KZ_NICK_DAY])->fetchColumn();
}
function nick_creation_full(array $limits, int $now): bool {
    foreach ($limits as $id => $maximum) if (nick_created_count($id, $now) >= $maximum) return true;
    return false;
}
// Inside the transaction that creates the account.
function nick_count_creation(array $limits, int $now): void {
    foreach ($limits as $id => $maximum) {
        if (nick_created_count($id, $now) > 0) query('UPDATE kz_nick_budgets SET failures = failures + 1 WHERE id = ?', [$id]);
        else query('INSERT OR REPLACE INTO kz_nick_budgets(id, failures, started_at, next_attempt) VALUES (?, 1, ?, 0)', [$id, $now]);
    }
}
// One code and one pause for every limit: the answer does not tell which of them refused.
function nick_creation_refused(): void {
    header('Retry-After: ' . KZ_NICK_HOUR); reply(['error' => 'registration_limit'], 429);
}
// Deleted rows are overwritten with zeros in the file, as in report-store.php. A setting of the
// connection: call it before the transaction that deletes. SQLite answers with the new value.
function nick_secure_delete(): void {
    if ((int)query('PRAGMA secure_delete = ON')->fetchColumn() !== 1) throw new RuntimeException('Secure deletion');
}
// One statement, so a save accepted a moment earlier keeps its account. An open session does
// not count: the device keeps the game and gets 401. CAST: MAX() has no column affinity, and
// SQLite would find any number smaller than the text parameter. A disabled account stays: its
// nick must not become free without the owner.
function nick_remove_empty(int $now): void {
    nick_secure_delete();
    query('DELETE FROM kz_nick_accounts WHERE disabled = 0 AND MAX(created_at, last_login) <= CAST(? AS INTEGER)
        AND NOT EXISTS (SELECT 1 FROM kz_nick_progress WHERE account_id = kz_nick_accounts.id)', [$now - KZ_NICK_EMPTY_DAYS * KZ_NICK_DAY]);
}

function nick_register(string $nick, string $secret, string $device, string $token, $oldToken, int $now): array {
    $key = nick_key($nick);
    // Every request counts, taken nicks too: this bounds probing for existing ones.
    nick_reserve(['create:' . client_ip_id() => [KZ_NEW_NICKS_PER_IP_HOUR, KZ_NICK_HOUR, 0]], $now);
    $limits = nick_creation_limits($device);
    // Before the nick is looked up and the hash computed; checked again under the lock.
    if (nick_creation_full($limits, $now)) nick_creation_refused();
    nick_remove_empty($now);
    if (query('SELECT 1 FROM kz_nick_accounts WHERE nick_key = ?', [$key])->fetchColumn()) return ['error' => 'nick_taken'];
    $hash = nick_hash($secret);
    db()->exec('BEGIN IMMEDIATE');
    if (query('SELECT 1 FROM kz_nick_accounts WHERE nick_key = ?', [$key])->fetchColumn()) {
        db()->exec('ROLLBACK'); return ['error' => 'nick_taken'];
    }
    if (nick_creation_full($limits, $now) || (int)query('SELECT COUNT(*) FROM kz_nick_accounts')->fetchColumn() >= KZ_MAX_NICK_ACCOUNTS) {
        db()->exec('ROLLBACK'); nick_creation_refused();
    }
    $id = new_id();
    query('INSERT INTO kz_nick_accounts(id, nick, nick_key, pin_animal_hash, created_at) VALUES (?, ?, ?, ?, ?)', [$id, $nick, $key, $hash, $now]);
    nick_add_session($id, $device, $token, $oldToken, $now);
    nick_count_creation($limits, $now);
    db()->exec('COMMIT');
    return ['account' => ['id' => $id, 'nick' => $nick], 'rev' => 0, 'device_epoch' => 0];
}

// device_epoch of the result is for the device cookie only: nick.php does not send it.
function nick_login(string $nick, string $secret, string $device, string $token, $oldToken, $deviceCookie, int $now): array {
    $key = nick_key($nick);
    $account = query('SELECT id, pin_animal_hash, device_epoch FROM kz_nick_accounts WHERE nick_key = ?', [$key])->fetch();
    $signed = $account ? nick_signed_device($deviceCookie, $account['id'], (int)$account['device_epoch']) : null;
    // A signed device has its own pair and does not depend on the address, so strangers
    // behind the same address (a class, a family) cannot lock out the child's device.
    $pair = 'pair:' . nick_digest($key) . ':' . ($signed === null ? client_ip_id() : nick_digest('device:' . $signed));
    $limits = [$pair => [KZ_NICK_PAIR_FAILURES, KZ_NICK_PAIR_SECONDS, KZ_NICK_PAIR_SECONDS]];
    if ($signed !== null) $limits['signed-day:' . nick_digest($key)] = [KZ_NICK_SIGNED_DAY_FAILURES, KZ_NICK_DAY, 0];
    else {
        $limits['address:' . client_ip_id()] = [KZ_NICK_ADDRESS_FAILURES, KZ_NICK_HOUR, 0];
        $limits['nick:' . nick_digest($key)] = [KZ_NICK_TOTAL_FAILURES, KZ_NICK_HOUR, 0];
        $limits['nick-day:' . nick_digest($key)] = [KZ_NICK_DAY_FAILURES, KZ_NICK_DAY, 0];
    }
    $reserved = nick_reserve($limits, $now);
    // No transaction is open while the hash is computed.
    $verified = password_verify($secret, $account ? $account['pin_animal_hash'] : nick_dummy_hash());
    if (!$account || !$verified) return ['error' => 'auth'];
    return nick_open_session($account['id'], $account['pin_animal_hash'], $secret, $device, $token, $oldToken, $reserved, $pair, $now);
}
// The owner may have reset the PIN or disabled the account while the hash
// was being checked: both are read again under the write lock.
function nick_open_session(string $id, string $verifiedHash, string $secret, string $device, string $token, $oldToken,
    array $reserved, string $pair, int $now): array {
    $newHash = password_needs_rehash($verifiedHash, PASSWORD_DEFAULT) ? nick_hash($secret) : null;
    db()->exec('BEGIN IMMEDIATE');
    $account = query('SELECT nick, pin_animal_hash, disabled, device_epoch FROM kz_nick_accounts WHERE id = ?', [$id])->fetch();
    if (!$account || !hash_equals($account['pin_animal_hash'], $verifiedHash)) { db()->exec('ROLLBACK'); return ['error' => 'auth']; }
    nick_release($reserved, $pair);
    if ((int)$account['disabled'] !== 0) { db()->exec('COMMIT'); return ['error' => 'disabled']; }
    if ($newHash !== null) query('UPDATE kz_nick_accounts SET pin_animal_hash = ? WHERE id = ?', [$newHash, $id]);
    nick_add_session($id, $device, $token, $oldToken, $now);
    $rev = nick_rev($id);
    db()->exec('COMMIT');
    return ['account' => ['id' => $id, 'nick' => $account['nick']], 'rev' => $rev, 'device_epoch' => (int)$account['device_epoch']];
}

function nick_rev(string $id): int { return (int)query('SELECT rev FROM kz_nick_progress WHERE account_id = ?', [$id])->fetchColumn(); }
// kz_nick_progress.state is a zlib stream (RFC 1950): its checksum reveals damage.
function nick_pack(string $state): string {
    $packed = gzcompress($state);
    if (!is_string($packed)) throw new RuntimeException('Compression');
    return $packed;
}
// No accepted save is larger than the request body. zlib may overshoot its own
// maximum by a part of the buffer, so the length is checked again.
function nick_unpack(string $packed): ?string {
    $limit = KZ_NICK_BODY_KB * 1024;
    $state = @gzuncompress($packed, $limit + 1);
    return is_string($state) && strlen($state) <= $limit ? $state : null;
}
function nick_progress(string $id): array {
    $row = query('SELECT rev, state, journey_order, updated_at FROM kz_nick_progress WHERE account_id = ?', [$id])->fetch();
    if (!$row) return ['rev' => 0, 'state' => null, 'journey_order' => null, 'updated_at' => null];
    $state = nick_unpack((string)$row['state']);
    if ($state === null) {
        error_log('KZ: a stored nick progress is damaged.');
        return ['error' => 'corrupt'];
    }
    return ['rev' => (int)$row['rev'], 'state' => $state, 'journey_order' => $row['journey_order'], 'updated_at' => (int)$row['updated_at']];
}

// The core of src/state/save-format.ts; everything else is the client's business.
// Returns the version of the save, or null when it cannot be a save.
function nick_state_version($raw): ?int {
    if (!is_string($raw)) return null;
    $state = json_decode($raw, false, 32);
    if (!$state instanceof stdClass || property_exists($state, 'readOnly')) return null;
    $integer = function ($value): bool { return is_int($value) && $value >= 0 && $value <= 9007199254740991; };
    $strings = function ($value): bool {
        if (!is_array($value)) return false;
        foreach ($value as $item) if (!is_string($item)) return false;
        return true;
    };
    if (!$integer($state->version ?? null) || $state->version < 1 || !$integer($state->level ?? null) || !$integer($state->money ?? null)) return null;
    foreach (['openedLocations', 'completedQuests', 'learnedMorphemes'] as $name) if (!$strings($state->$name ?? null)) return null;
    if (property_exists($state, 'visitedLocations') && !$strings($state->visitedLocations)) return null;
    return $state->version;
}

// Pages in use, not the file size: SQLite reuses the pages freed by deletion.
function nick_storage_full(int $growth): bool {
    $used = ((int)query('PRAGMA page_count')->fetchColumn() - (int)query('PRAGMA freelist_count')->fetchColumn()) * (int)query('PRAGMA page_size')->fetchColumn();
    return $growth > 0 && $used + $growth > KZ_NICK_DB_MB * 1024 * 1024;
}

function nick_push($token, string $accountId, int $baseRev, string $state, int $version, ?string $order, int $now): array {
    $packed = nick_pack($state); // Before the lock.
    if (strlen($packed) > KZ_NICK_SAVE_KB * 1024) return ['error' => 'size'];
    db()->exec('BEGIN IMMEDIATE');
    // Checked under the lock: a reset or disabling removes the session first.
    $session = nick_session($token, $now);
    $error = nick_session_error($session, $accountId);
    if ($error !== null) { db()->exec('ROLLBACK'); return ['error' => $error]; }
    $current = nick_progress($accountId);
    // A damaged row is never overwritten: the owner decides what to do with it.
    if (isset($current['error'])) { db()->exec('ROLLBACK'); return $current; }
    if ($current['rev'] !== $baseRev) { db()->exec('ROLLBACK'); return ['error' => 'conflict'] + $current; }
    $stored = (int)query('SELECT LENGTH(state) FROM kz_nick_progress WHERE account_id = ?', [$accountId])->fetchColumn();
    if (nick_storage_full(strlen($packed) - $stored)) {
        db()->exec('ROLLBACK'); space_rejections(true); return ['error' => 'storage_full'];
    }
    // query() would bind the binary column as text.
    $statement = db()->prepare('INSERT OR REPLACE INTO kz_nick_progress(account_id, rev, state, journey_order, state_version, updated_at, device_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ([$accountId, $baseRev + 1, $packed, $order, $version, $now, $session['device_id']] as $index => $value) {
        $statement->bindValue($index + 1, $value, $index === 2 ? PDO::PARAM_LOB : PDO::PARAM_STR);
    }
    $statement->execute();
    db()->exec('COMMIT');
    return ['rev' => $baseRev + 1];
}
// account_id comes from the page: a tab opened for another account must not read
// or overwrite the progress of the one that signed in later.
function nick_session_error(?array $session, $accountId): ?string {
    if ($session === null || $session['id'] !== $accountId) return 'auth';
    return (int)$session['disabled'] === 0 ? null : 'disabled';
}

// Owner actions (admin/index.php).
function nick_owner_list(int $page): array {
    return query('SELECT a.id, a.nick, a.disabled, a.created_at, a.last_login, p.rev, p.updated_at, LENGTH(p.state) AS bytes,
        (SELECT COUNT(*) FROM kz_nick_sessions s WHERE s.account_id = a.id AND s.expires_at > ?) AS sessions,
        (SELECT COALESCE(SUM(e.seconds), 0) FROM events e WHERE e.player_id IN (SELECT q.id FROM players q
            WHERE q.name = a.nick AND (q.device_id = p.device_id OR q.device_id IN (SELECT device_id FROM kz_nick_sessions WHERE account_id = a.id)))) AS seconds
        FROM kz_nick_accounts a LEFT JOIN kz_nick_progress p ON p.account_id = a.id
        ORDER BY a.created_at DESC, a.id LIMIT 100 OFFSET ' . ($page * 100), [time()])->fetchAll();
}
function nick_owner_reset(string $id, string $hash): bool {
    db()->exec('BEGIN IMMEDIATE');
    $key = query('SELECT nick_key FROM kz_nick_accounts WHERE id = ?', [$id])->fetchColumn();
    if (!is_string($key)) { db()->exec('ROLLBACK'); return false; }
    query('UPDATE kz_nick_accounts SET pin_animal_hash = ?, device_epoch = device_epoch + 1 WHERE id = ?', [$hash, $id]);
    query('DELETE FROM kz_nick_sessions WHERE account_id = ?', [$id]);
    // The child who forgot the PIN has usually used up the attempts too.
    nick_clear_budgets($key);
    db()->exec('COMMIT');
    return true;
}
// For good: the sessions and the progress go with the account (ON DELETE CASCADE).
function nick_owner_delete(string $id): bool {
    nick_secure_delete();
    db()->exec('BEGIN IMMEDIATE');
    $key = query('SELECT nick_key FROM kz_nick_accounts WHERE id = ?', [$id])->fetchColumn();
    if (!is_string($key)) { db()->exec('ROLLBACK'); return false; }
    query('DELETE FROM kz_nick_accounts WHERE id = ?', [$id]);
    nick_clear_budgets($key);
    db()->exec('COMMIT');
    return true;
}
function nick_owner_disable(string $id, bool $disabled): bool {
    db()->exec('BEGIN IMMEDIATE');
    $found = query('UPDATE kz_nick_accounts SET disabled = ? WHERE id = ?', [$disabled ? 1 : 0, $id])->rowCount() === 1;
    query('DELETE FROM kz_nick_sessions WHERE account_id = ?', [$id]);
    db()->exec('COMMIT');
    return $found;
}
