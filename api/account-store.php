<?php
declare(strict_types=1);

const KZ_ACCOUNT_COOKIE = 'kz_email_session';
const KZ_ACCOUNT_DEVICE_COOKIE = 'kz_email_device';
const KZ_ACCOUNT_SESSION_SECONDS = 86400;
const KZ_EMAIL_CODE_SECONDS = 600;

function accounts_enabled(): bool { return getenv('KZ_ACCOUNTS_ENABLED') === '1'; }

function account_request_same_origin(): bool {
    return in_array($_SERVER['HTTPS'] ?? '', ['on', '1'], true)
        && parse_url(KZ_ORIGIN, PHP_URL_SCHEME) === 'https'
        && ($_SERVER['HTTP_ORIGIN'] ?? '') === KZ_ORIGIN;
}

function account_schema(): void {
    if (query("SELECT 1 FROM sqlite_master WHERE type = 'index' AND name = 'kz_email_sessions_expiry'")->fetchColumn()) return;
    db()->exec("BEGIN IMMEDIATE;
    CREATE TABLE IF NOT EXISTS kz_access_policy (
        id INTEGER PRIMARY KEY CHECK(id = 1),
        revision INTEGER NOT NULL CHECK(revision > 0),
        free_enabled INTEGER NOT NULL CHECK(free_enabled IN (0, 1))
    );
    INSERT OR IGNORE INTO kz_access_policy(id, revision, free_enabled) VALUES(1, 1, 1);
    CREATE TABLE IF NOT EXISTS kz_email_accounts (
        id TEXT PRIMARY KEY NOT NULL,
        email_digest TEXT NOT NULL UNIQUE,
        name TEXT,
        created_at INTEGER NOT NULL
    );
    CREATE TABLE IF NOT EXISTS kz_email_codes (
        email_digest TEXT PRIMARY KEY NOT NULL,
        code_digest TEXT NOT NULL,
        revision INTEGER NOT NULL,
        sent_at INTEGER NOT NULL,
        expires_at INTEGER NOT NULL,
        attempts INTEGER NOT NULL DEFAULT 0
    );
    CREATE INDEX IF NOT EXISTS kz_email_codes_expiry ON kz_email_codes(expires_at);
    CREATE TABLE IF NOT EXISTS kz_email_sessions (
        session_digest TEXT PRIMARY KEY NOT NULL,
        account_id TEXT NOT NULL REFERENCES kz_email_accounts(id) ON DELETE CASCADE,
        device_id TEXT NOT NULL,
        revision INTEGER NOT NULL,
        expires_at INTEGER NOT NULL
    );
    CREATE INDEX IF NOT EXISTS kz_email_sessions_expiry ON kz_email_sessions(expires_at);
    COMMIT;");
}

function account_policy(): array {
    return query('SELECT revision, free_enabled FROM kz_access_policy WHERE id = 1')->fetch();
}

function account_policy_error(int $revision): ?string {
    $policy = account_policy();
    if ($revision !== (int)$policy['revision']) return 'update_required';
    return (int)$policy['free_enabled'] === 1 ? null : 'access_closed';
}

function account_change_policy(string $action, int $revision): bool {
    db()->exec('BEGIN IMMEDIATE');
    if ((int)account_policy()['revision'] !== $revision) { db()->exec('ROLLBACK'); return false; }
    if ($action === 'access_rotate') {
        query('UPDATE kz_access_policy SET revision = revision + 1 WHERE id = 1');
        query('DELETE FROM kz_email_sessions');
        query('DELETE FROM kz_email_codes');
    } else {
        $open = $action === 'access_open_free';
        query('UPDATE kz_access_policy SET free_enabled = ? WHERE id = 1', [$open ? 1 : 0]);
        if (!$open) {
            query('DELETE FROM kz_email_sessions');
            query('DELETE FROM kz_email_codes');
        }
    }
    db()->exec('COMMIT');
    return true;
}

function account_email($value): ?string {
    if (!is_string($value)) return null;
    $email = strtolower(trim($value));
    return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null;
}

function account_name($value): ?string {
    if (!is_string($value) || strlen($value) > 80 || trim($value) !== $value
        || preg_match('/^[\p{L}\p{M}\p{Nd} _-]+$/uD', $value) !== 1
        || preg_match_all('/./us', $value) > 20) return null;
    return $value;
}

function account_email_digest(string $email): string {
    return hash_hmac('sha256', 'kz-email:' . $email, secret_salt());
}

function account_code_digest(string $emailDigest, int $revision, string $code): string {
    return hash_hmac('sha256', 'kz-code:' . $emailDigest . ':' . $revision . ':' . $code, secret_salt());
}

function account_request_code(string $email, int $revision, int $now): ?string {
    $sender = account_email(getenv('KZ_ACCESS_FROM'));
    if ($sender === null) return 'mail_unavailable';
    $emailDigest = account_email_digest($email);
    $code = sprintf('%06d', random_int(0, 999999));
    $digest = account_code_digest($emailDigest, $revision, $code);
    db()->exec('BEGIN IMMEDIATE');
    $error = account_policy_error($revision);
    if ($error) { db()->exec('ROLLBACK'); return $error; }
    $previous = query('SELECT sent_at FROM kz_email_codes WHERE email_digest = ?', [$emailDigest])->fetchColumn();
    if ($previous !== false && $now < (int)$previous + 60) limit_reply((int)$previous + 60 - $now);
    creation_budget('kz_email_codes', KZ_NEW_PLAYERS_PER_HOUR, KZ_NEW_PLAYERS_PER_IP_HOUR);
    query('DELETE FROM kz_email_codes WHERE expires_at <= CAST(? AS INTEGER)', [$now]);
    query('INSERT OR REPLACE INTO kz_email_codes(email_digest, code_digest, revision, sent_at, expires_at) VALUES (?, ?, ?, ?, ?)',
        [$emailDigest, $digest, $revision, $now, $now + KZ_EMAIL_CODE_SECONDS]);
    db()->exec('COMMIT');
    try {
        $sent = mail($email, 'KZ game sign-in code', "Your KZ game sign-in code is: " . $code . "\r\nIt expires in 10 minutes.\r\n",
            ['From' => $sender, 'Content-Type' => 'text/plain; charset=UTF-8']);
    } catch (Throwable $ignored) { $sent = false; }
    if ($sent) return null;
    // Retain the request timestamp to throttle mail retries, but never accept this code.
    query('UPDATE kz_email_codes SET attempts = 5 WHERE email_digest = ? AND code_digest = ?', [$emailDigest, $digest]);
    return 'mail_unavailable';
}

function account_verify_code(string $email, string $code, int $revision, string $device, string $token, int $now): array {
    $emailDigest = account_email_digest($email);
    db()->exec('BEGIN IMMEDIATE');
    $error = account_policy_error($revision);
    if ($error) { db()->exec('ROLLBACK'); return ['error' => $error]; }
    $challenge = query('SELECT code_digest, attempts FROM kz_email_codes
        WHERE email_digest = ? AND revision = CAST(? AS INTEGER) AND expires_at > CAST(? AS INTEGER)',
        [$emailDigest, $revision, $now])->fetch();
    if (!$challenge || (int)$challenge['attempts'] >= 5) { db()->exec('ROLLBACK'); return ['error' => 'auth']; }
    if (!hash_equals($challenge['code_digest'], account_code_digest($emailDigest, $revision, $code))) {
        query('UPDATE kz_email_codes SET attempts = attempts + 1 WHERE email_digest = ?', [$emailDigest]);
        db()->exec('COMMIT');
        return ['error' => 'auth'];
    }
    $account = query('SELECT id, name AS nick FROM kz_email_accounts WHERE email_digest = ?', [$emailDigest])->fetch();
    if (!$account) {
        if ((int)query('SELECT COUNT(*) FROM kz_email_accounts')->fetchColumn() >= KZ_MAX_PLAYERS) limit_reply(3600);
        $account = ['id' => new_id(), 'nick' => null];
        query('INSERT INTO kz_email_accounts(id, email_digest, created_at) VALUES (?, ?, ?)', [$account['id'], $emailDigest, $now]);
    }
    query('DELETE FROM kz_email_codes WHERE email_digest = ?', [$emailDigest]);
    query('DELETE FROM kz_email_sessions WHERE expires_at <= CAST(? AS INTEGER) OR (account_id = ? AND device_id = ?)',
        [$now, $account['id'], $device]);
    query('INSERT INTO kz_email_sessions(session_digest, account_id, device_id, revision, expires_at) VALUES (?, ?, ?, ?, ?)',
        [hash('sha256', $token), $account['id'], $device, $revision, $now + KZ_ACCOUNT_SESSION_SECONDS]);
    db()->exec('COMMIT');
    return ['account' => $account, 'revision' => $revision];
}

function account_lookup_session($token, $device, int $now): ?array {
    if (!is_string($token) || preg_match('/^[a-f0-9]{64}$/D', $token) !== 1 || !uuid($device)) return null;
    $row = query('SELECT a.id, a.name AS nick, s.revision FROM kz_email_sessions s
        JOIN kz_email_accounts a ON a.id = s.account_id
        JOIN kz_access_policy p ON p.id = 1 AND p.revision = s.revision AND p.free_enabled = 1
        WHERE s.session_digest = ? AND s.device_id = ? AND s.expires_at > CAST(? AS INTEGER)',
        [hash('sha256', $token), $device, $now])->fetch();
    return $row ?: null;
}

function account_set_name($token, $device, int $revision, string $accountId, string $name, int $now): array {
    db()->exec('BEGIN IMMEDIATE');
    $error = account_policy_error($revision);
    $account = $error ? null : account_lookup_session($token, $device, $now);
    if (!$account || $account['id'] !== $accountId) { db()->exec('ROLLBACK'); return ['error' => $error ?? 'auth']; }
    if ($account['nick'] === null) {
        query('UPDATE kz_email_accounts SET name = ? WHERE id = ? AND name IS NULL', [$name, $account['id']]);
        $account['nick'] = $name;
    }
    db()->exec('COMMIT');
    return ['account' => ['id' => $account['id'], 'nick' => $account['nick']], 'revision' => $revision];
}
