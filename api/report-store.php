<?php
declare(strict_types=1);

final class KzVoiceReportStore
{
    public const MAX_WAV_BYTES = 960044; // Canonical 44-byte header + 30 s of PCM16 mono at 16 kHz.
    private const MAX_AUDIO_BYTES = 48 * 1024 * 1024;
    private const MAX_DATABASE_BYTES = 64 * 1024 * 1024;
    private const MAX_REPORTS = 256;
    private const MAX_TRANSCRIPT_BYTES = 32768;

    private PDO $db;

    private function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public static function open(string $privateDirectory, string $documentRoot): self
    {
        $directory = $privateDirectory !== '' ? realpath($privateDirectory) : false;
        $root = $documentRoot !== '' ? realpath($documentRoot) : false;
        $permissions = $directory !== false ? fileperms($directory) : false;
        if ($directory === false || $root === false || $directory === $root
            || strpos($directory . DIRECTORY_SEPARATOR, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) === 0
            || !is_dir($directory) || !is_writable($directory) || $permissions === false || ($permissions & 0077) !== 0) {
            throw new RuntimeException('Private report storage unavailable');
        }
        $path = $directory . DIRECTORY_SEPARATOR . 'voice-reports.sqlite3';
        if (is_link($path)) throw new RuntimeException('Invalid report storage');
        $mask = umask(0077);
        try {
            $db = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $db->exec('PRAGMA busy_timeout = 5000; PRAGMA secure_delete = ON');
            $pages = intdiv(self::MAX_DATABASE_BYTES, (int)$db->query('PRAGMA page_size')->fetchColumn());
            $db->exec('PRAGMA max_page_count = ' . $pages);
            $db->exec("CREATE TABLE IF NOT EXISTS voice_reports (
                id TEXT PRIMARY KEY,
                request_id TEXT NOT NULL UNIQUE,
                digest TEXT NOT NULL,
                created_at INTEGER NOT NULL,
                audio_bytes INTEGER NOT NULL,
                duration_ms INTEGER NOT NULL,
                audio BLOB NOT NULL,
                status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'accepted', 'rejected')),
                transcript TEXT NOT NULL DEFAULT ''
            );
            CREATE INDEX IF NOT EXISTS voice_reports_recent ON voice_reports(created_at DESC, id DESC);
            CREATE TABLE IF NOT EXISTS voice_report_request_budget (
                id TEXT PRIMARY KEY, minute INTEGER NOT NULL, count INTEGER NOT NULL
            );
            CREATE TABLE IF NOT EXISTS voice_report_request_salt (
                id INTEGER PRIMARY KEY CHECK (id = 1), salt TEXT NOT NULL
            )");
        } finally {
            umask($mask);
        }
        return new self($db);
    }

    public static function validId(string $id): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $id) === 1;
    }

    private static function id(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 15) | 64);
        $bytes[8] = chr((ord($bytes[8]) & 63) | 128);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    public static function wavDuration(string $wav): ?int
    {
        $size = strlen($wav);
        if ($size < 46 || $size > self::MAX_WAV_BYTES || $size % 2 !== 0
            || substr($wav, 0, 4) !== 'RIFF' || substr($wav, 8, 8) !== 'WAVEfmt '
            || substr($wav, 36, 4) !== 'data') return null;
        $format = unpack('Vriff/a8type/Vformat/vcodec/vchannels/VsampleRate/VbyteRate/valign/vbits/a4data/Vpcm', $wav, 4);
        $data = $size - 44;
        if (!$format || $format['riff'] !== $size - 8 || $format['format'] !== 16
            || $format['codec'] !== 1 || $format['channels'] !== 1 || $format['sampleRate'] !== 16000
            || $format['byteRate'] !== 32000 || $format['align'] !== 2 || $format['bits'] !== 16 || $format['pcm'] !== $data) return null;
        return (int)ceil($data / 32);
    }

    private function query(string $sql, array $args = []): PDOStatement
    {
        $query = $this->db->prepare($sql);
        $query->execute($args);
        return $query;
    }

    private function transaction(callable $write)
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $result = $write();
            $this->db->exec('COMMIT');
            return $result;
        } catch (Throwable $error) {
            try { $this->db->exec('ROLLBACK'); } catch (PDOException $ignored) { /* SQLite may already have rolled back. */ }
            throw $error;
        }
    }

    public function allowRequest(string $address): bool
    {
        return $this->transaction(function () use ($address): bool {
            // Use only the server's peer address. Keep a pseudonymous counter for the current minute.
            $salt = $this->query('SELECT salt FROM voice_report_request_salt WHERE id = 1')->fetchColumn();
            if (!is_string($salt)) {
                $salt = bin2hex(random_bytes(32));
                $this->query('INSERT INTO voice_report_request_salt(id, salt) VALUES (1, ?)', [$salt]);
            }
            $minute = intdiv(time(), 60);
            $this->query('DELETE FROM voice_report_request_budget WHERE minute != ?', [$minute]);
            $limits = ['global' => 120, 'peer:' . hash_hmac('sha256', $address, $salt) => 12];
            foreach ($limits as $key => $maximum) {
                if ((int)$this->query('SELECT count FROM voice_report_request_budget WHERE id = ?', [$key])->fetchColumn() >= $maximum) {
                    return false;
                }
            }
            foreach (array_keys($limits) as $key) {
                $this->query('INSERT INTO voice_report_request_budget(id, minute, count) VALUES (?, ?, 1)
                    ON CONFLICT(id) DO UPDATE SET count = count + 1', [$key, $minute]);
            }
            return true;
        });
    }

    /** Returns created or duplicate with the same id, or conflict, full or invalid. */
    public function submit(string $requestId, string $wav): array
    {
        $duration = self::wavDuration($wav);
        if (!self::validId($requestId) || $duration === null) return ['result' => 'invalid'];
        $digest = hash('sha256', $wav);
        return $this->transaction(function () use ($requestId, $wav, $duration, $digest): array {
            $previous = $this->query('SELECT id, digest FROM voice_reports WHERE request_id = ?', [$requestId])->fetch();
            if ($previous) {
                return hash_equals($previous['digest'], $digest)
                    ? ['result' => 'duplicate', 'id' => $previous['id']]
                    : ['result' => 'conflict'];
            }
            $capacity = $this->query('SELECT COUNT(*) AS count, COALESCE(SUM(audio_bytes), 0) AS bytes FROM voice_reports')->fetch();
            if ((int)$capacity['count'] >= self::MAX_REPORTS || (int)$capacity['bytes'] + strlen($wav) > self::MAX_AUDIO_BYTES) {
                return ['result' => 'full'];
            }
            $id = self::id();
            $insert = $this->db->prepare('INSERT INTO voice_reports(id, request_id, digest, created_at, audio_bytes, duration_ms, audio)
                VALUES (:id, :request, :digest, :created, :size, :duration, :audio)');
            $insert->bindValue(':id', $id);
            $insert->bindValue(':request', $requestId);
            $insert->bindValue(':digest', $digest);
            $insert->bindValue(':created', time(), PDO::PARAM_INT);
            $insert->bindValue(':size', strlen($wav), PDO::PARAM_INT);
            $insert->bindValue(':duration', $duration, PDO::PARAM_INT);
            $insert->bindValue(':audio', $wav, PDO::PARAM_LOB);
            $insert->execute();
            return ['result' => 'created', 'id' => $id];
        });
    }

    public function listReports(int $limit = 50, int $offset = 0): array
    {
        $query = $this->db->prepare('SELECT id, created_at, duration_ms, status, transcript FROM voice_reports
            ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
        $query->bindValue(':limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $query->bindValue(':offset', max(0, min(self::MAX_REPORTS, $offset)), PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function audio(string $id): ?string
    {
        if (!self::validId($id)) return null;
        $audio = $this->query('SELECT audio FROM voice_reports WHERE id = ?', [$id])->fetchColumn();
        return is_string($audio) ? $audio : null;
    }

    public function update(string $id, ?string $status, ?string $transcript): bool
    {
        if (!self::validId($id) || ($status === null && $transcript === null)
            || ($status !== null && !in_array($status, ['new', 'accepted', 'rejected'], true))
            || ($transcript !== null && (strlen($transcript) > self::MAX_TRANSCRIPT_BYTES || preg_match('//u', $transcript) !== 1))) return false;
        $query = $this->db->prepare('UPDATE voice_reports SET status = COALESCE(?, status), transcript = COALESCE(?, transcript) WHERE id = ?');
        $query->bindValue(1, $status, $status === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $query->bindValue(2, $transcript, $transcript === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $query->bindValue(3, $id);
        $query->execute();
        return $query->rowCount() === 1;
    }

    public function delete(string $id): bool
    {
        return self::validId($id) && $this->query('DELETE FROM voice_reports WHERE id = ?', [$id])->rowCount() === 1;
    }
}
