<?php
declare(strict_types=1);

/**
 * KZ-177: crashes of the game, in a file of their own. The players' database and its secret salt are not opened here.
 * One row is one accepted record: build, error name, file, line, column. No time, address, nick or device is kept with it.
 */
final class KzCrashStore
{
    /** The longest valid record is 171 bytes («longest» in tests/fixtures/crash-records.json). */
    public const MAX_BODY_BYTES = 512;
    /** The newest records stay, the oldest leave: the file never has to be cleaned by hand. */
    public const MAX_RECORDS = 10000;
    /** A second stop above MAX_RECORDS, which take about 1 MB. */
    private const MAX_DATABASE_BYTES = 4 * 1024 * 1024;
    /** A session sends 5 at most, so 20 leaves room for a family behind one address. */
    public const PEER_PER_MINUTE = 20;
    public const ALL_PER_MINUTE = 120;
    /** The same list as CRASH_NAMES in src/telemetry/crashes.ts; tests/fixtures/crash-records.json holds both to it. */
    private const NAMES = [
        'Error', 'AggregateError', 'EvalError', 'RangeError', 'ReferenceError', 'SyntaxError', 'TypeError', 'URIError',
        'CompileError', 'LinkError', 'RuntimeError', 'ContentError', 'GraphNotLoadedError',
        'AbortError', 'ConstraintError', 'DataCloneError', 'DataError', 'EncodingError', 'HierarchyRequestError', 'IndexSizeError',
        'InvalidAccessError', 'InvalidCharacterError', 'InvalidStateError', 'NetworkError', 'NotAllowedError', 'NotFoundError',
        'NotReadableError', 'NotSupportedError', 'OperationError', 'OverconstrainedError', 'QuotaExceededError', 'ReadOnlyError',
        'SecurityError', 'TimeoutError', 'TransactionInactiveError', 'UnknownError', 'VersionError',
    ];

    private PDO $db;

    private function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** The record, or null for anything that is not exactly five fields of the strict form. */
    public static function parse(string $body): ?array
    {
        if (strlen($body) > self::MAX_BODY_BYTES) return null;
        $value = json_decode($body, true, 2);
        if (!is_array($value) || count($value) !== 5) return null;
        $build = $value['build'] ?? null;
        $name = $value['name'] ?? null;
        $file = $value['file'] ?? null;
        $line = $value['line'] ?? null;
        $column = $value['column'] ?? null;
        if (!is_string($build) || preg_match('/^[0-9a-f]{12}$/D', $build) !== 1
            || !is_string($name) || !in_array($name, self::NAMES, true)
            || !is_string($file) || preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]{0,59}-[A-Za-z0-9_-]{8}\.js$/D', $file) !== 1
            || !is_int($line) || $line < 1 || $line > 999999
            || !is_int($column) || $column < 1 || $column > 9999999) return null;
        return ['build' => $build, 'name' => $name, 'file' => $file, 'line' => $line, 'column' => $column];
    }

    /** $dataDirectory is the private folder of the site; the store makes its own folder inside. */
    public static function open(string $dataDirectory, string $documentRoot): self
    {
        $path = $dataDirectory . '/crashes';
        if (!is_dir($path) && !@mkdir($path, 0700) && !is_dir($path)) throw new RuntimeException('Crash storage');
        $directory = is_link($path) ? false : realpath($path);
        $root = $documentRoot !== '' ? realpath($documentRoot) : false;
        $permissions = $directory !== false ? fileperms($directory) : false;
        if ($directory === false || $root === false
            || strpos($directory . DIRECTORY_SEPARATOR, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) === 0
            || !is_writable($directory) || $permissions === false || ($permissions & 0077) !== 0) {
            throw new RuntimeException('Crash storage');
        }
        $file = $directory . DIRECTORY_SEPARATOR . 'crashes.sqlite3';
        if (is_link($file)) throw new RuntimeException('Crash storage');
        $mask = umask(0077);
        try {
            $db = new PDO('sqlite:' . $file, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            // A short wait: under a flood a record is lost, but PHP stays free for the entrance and the saves.
            $db->exec('PRAGMA busy_timeout = 250; PRAGMA secure_delete = ON');
            $pages = intdiv(self::MAX_DATABASE_BYTES, (int)$db->query('PRAGMA page_size')->fetchColumn());
            $db->exec('PRAGMA max_page_count = ' . $pages);
            $db->exec('CREATE TABLE IF NOT EXISTS crashes (
                id INTEGER PRIMARY KEY, build TEXT NOT NULL, name TEXT NOT NULL, file TEXT NOT NULL, line INTEGER NOT NULL,
                "column" INTEGER NOT NULL
            );
            CREATE TABLE IF NOT EXISTS crash_request_budget (
                id TEXT PRIMARY KEY, minute INTEGER NOT NULL, count INTEGER NOT NULL
            );
            CREATE TABLE IF NOT EXISTS crash_request_salt (
                id INTEGER PRIMARY KEY CHECK (id = 1), salt TEXT NOT NULL
            )');
        } finally {
            umask($mask);
        }
        return new self($db);
    }

    private function query(string $sql, array $args = []): PDOStatement
    {
        $query = $this->db->prepare($sql);
        $query->execute($args);
        return $query;
    }

    /** False: the limit of the minute is reached and no record is written. $record comes from parse(). */
    public function submit(string $address, array $record): bool
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $accepted = $this->takeBudget($address);
            if ($accepted) {
                $this->query('INSERT INTO crashes(build, name, file, line, "column") VALUES (?, ?, ?, CAST(? AS INTEGER), CAST(? AS INTEGER))',
                    [$record['build'], $record['name'], $record['file'], $record['line'], $record['column']]);
                $this->query('DELETE FROM crashes WHERE id <= CAST(? AS INTEGER)', [(int)$this->db->lastInsertId() - self::MAX_RECORDS]);
            }
            $this->db->exec('COMMIT');
            return $accepted;
        } catch (Throwable $error) {
            try { $this->db->exec('ROLLBACK'); } catch (PDOException $ignored) { /* SQLite may already have rolled back. */ }
            throw $error;
        }
    }

    private function takeBudget(string $address): bool
    {
        // As in report-store.php: the server's peer address only, as a keyed hash, and only for the current minute.
        $salt = $this->query('SELECT salt FROM crash_request_salt WHERE id = 1')->fetchColumn();
        if (!is_string($salt)) {
            $salt = bin2hex(random_bytes(32));
            $this->query('INSERT INTO crash_request_salt(id, salt) VALUES (1, ?)', [$salt]);
        }
        $minute = intdiv(time(), 60);
        $this->query('DELETE FROM crash_request_budget WHERE minute != CAST(? AS INTEGER)', [$minute]);
        $limits = ['all' => self::ALL_PER_MINUTE, 'peer:' . hash_hmac('sha256', $address, $salt) => self::PEER_PER_MINUTE];
        foreach ($limits as $key => $maximum) {
            if ((int)$this->query('SELECT count FROM crash_request_budget WHERE id = ?', [$key])->fetchColumn() >= $maximum) return false;
        }
        foreach (array_keys($limits) as $key) {
            $this->query('INSERT INTO crash_request_budget(id, minute, count) VALUES (?, CAST(? AS INTEGER), 1)
                ON CONFLICT(id) DO UPDATE SET count = count + 1', [$key, $minute]);
        }
        return true;
    }
}
