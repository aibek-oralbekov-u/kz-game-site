<?php
declare(strict_types=1);
header('Referrer-Policy: no-referrer');
// Keep error responses short even if a query fails while rendering the page.
ob_start();
require_once __DIR__ . '/../api/common.php';
require_once __DIR__ . '/../api/account-store.php';
if (KZ_NICK_ACCOUNTS_ENABLED) require_once __DIR__ . '/../api/nick-store.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
$adminCsp = "default-src 'none'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'";
header('Content-Security-Policy: ' . $adminCsp);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('kz_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/admin/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
session_start();
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }
function setup_code(string $path): ?string {
    $code = is_file($path) ? file_get_contents($path, false, null, 0, 33) : false;
    return is_string($code) && preg_match('/^[a-f0-9]{32}$/D', $code) === 1 ? $code : null;
}
function stamp($value): string { return $value ? date('d.m.Y H:i:s', (int)$value) : '—'; }
function duration($seconds): string { $s = (int)$seconds; return sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60); }
function delete_players(string $where, array $params): void {
    $devices = query('SELECT DISTINCT device_id FROM players WHERE ' . $where, $params)->fetchAll(PDO::FETCH_COLUMN);
    query('DELETE FROM events WHERE player_id IN (SELECT id FROM players WHERE ' . $where . ')', $params);
    query('DELETE FROM players WHERE ' . $where, $params);
    $statement = db()->prepare('DELETE FROM devices WHERE id = ? AND NOT EXISTS (SELECT 1 FROM players WHERE device_id = devices.id)');
    foreach ($devices as $device) $statement->execute([$device]);
}
function deletion_snapshot(string $where, array $params): array {
    $statement = query('SELECT id FROM players WHERE ' . $where . ' ORDER BY id', $params);
    $hash = hash_init('sha256'); $count = 0;
    while ($row = $statement->fetch()) { hash_update($hash, $row['id'] . "\n"); $count++; }
    return ['count' => $count, 'hash' => hash_final($hash)];
}
$passwordFile = KZ_DATA_DIR . '/admin-password.json';
$setupFile = KZ_DATA_DIR . '/admin-setup-code.txt';
db();
$error = '';
$bulkPreview = null;
$storedPassword = is_file($passwordFile) ? json_decode((string)file_get_contents($passwordFile), true) : null;
$passwordVersion = is_string($storedPassword['hash'] ?? null) ? hash('sha256', $storedPassword['hash']) : '';
if (isset($_SESSION['authenticated_at']) && (time() - (int)$_SESSION['authenticated_at'] > 8 * 3600
    || $passwordVersion === '' || !hash_equals($passwordVersion, (string)($_SESSION['password_version'] ?? '')))) {
    unset($_SESSION['authenticated_at'], $_SESSION['password_version'], $_SESSION['bulk_delete']);
}
// A signed device cookie grants a separate attempt budget, never authentication.
$ownerDevice = '';
$ownerCookie = $_COOKIE['kz_admin_device'] ?? '';
if (is_string($ownerCookie) && preg_match('/^([a-f0-9]{32})\.([a-f0-9]{64})$/D', $ownerCookie, $parts) === 1
    && hash_equals(hash_hmac('sha256', 'admin-device:' . $parts[1], secret_salt()), $parts[2])) $ownerDevice = $parts[1];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    if (array_key_exists('report_audio', $_GET)) {
        if (!isset($_SESSION['authenticated_at'])) { http_response_code(403); exit('Запрос отклонён.'); }
        require_once __DIR__ . '/voice-reports.php';
        admin_report_audio($_GET['report_audio'], ($_GET['download'] ?? '') === '1');
    }
    $lock = storage_lock('admin');
    try { if (!is_file($passwordFile) && !is_file($setupFile)) private_code($setupFile); }
    finally { flock($lock, LOCK_UN); fclose($lock); }
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = $_POST['csrf'] ?? null;
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $authority = parse_url(KZ_ORIGIN, PHP_URL_HOST) . (parse_url(KZ_ORIGIN, PHP_URL_PORT) ? ':' . parse_url(KZ_ORIGIN, PHP_URL_PORT) : '');
    $sameOrigin = $origin === KZ_ORIGIN || (($origin === '' || $origin === 'null') && strtolower($_SERVER['HTTP_HOST'] ?? '') === $authority);
    // A no-referrer form may have an opaque Origin. Still require its Strict
    // session cookie and CSRF token; never accept a different explicit Origin.
    $sessionCookie = $_COOKIE[session_name()] ?? null;
    if (!is_string($sessionCookie) || $sessionCookie === '' || !is_string($token) || !hash_equals($_SESSION['csrf'], $token) || !$sameOrigin) {
        http_response_code(403); exit('Запрос отклонён.');
    }
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['access_rotate', 'access_close_free', 'access_open_free'], true)) {
        if (!isset($_SESSION['authenticated_at']) || !accounts_enabled()) { http_response_code(403); exit('Запрос отклонён.'); }
        account_schema();
        $revision = filter_var($_POST['revision'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($revision === false || ($action === 'access_rotate' && ($_POST['confirm_access'] ?? '') !== 'yes')) {
            http_response_code(422); exit('Подтвердите смену версии доступа.');
        }
        if (!account_change_policy($action, $revision)) { http_response_code(409); exit('Версия доступа изменилась. Обновите страницу.'); }
        header('Location: /admin/#access-policy', true, 303); exit;
    }
    if (in_array($action, ['nick_reset', 'nick_disable', 'nick_enable', 'nick_delete'], true)) {
        if (!isset($_SESSION['authenticated_at']) || !KZ_NICK_ACCOUNTS_ENABLED) { http_response_code(403); exit('Запрос отклонён.'); }
        $accountId = $_POST['account_id'] ?? null;
        // Deletion has a checkbox of its own: the one of another action does not confirm it.
        if (!uuid($accountId) || ($_POST[$action === 'nick_delete' ? 'confirm_nick_delete' : 'confirm_nick'] ?? '') !== 'yes') { http_response_code(422); exit('Подтвердите действие с учёткой.'); }
        nick_schema();
        // A PIN set with a foreign salt would stop working once the right file is back.
        if (!nick_salt_matches()) { http_response_code(503); exit('Сначала верните прежний файл secret-salt: действия с учётками остановлены.'); }
        if ($action === 'nick_reset') {
            $pin = $_POST['new_pin'] ?? null;
            $animal = $_POST['new_animal'] ?? null;
            if (!nick_pin_valid($pin) || !nick_animal_valid($animal)) { http_response_code(422); exit('Нужны PIN ровно из 4 цифр и животное из списка.'); }
            if (nick_pin_simple($pin)) { http_response_code(422); exit('Слишком простой PIN: не подходят четыре одинаковые цифры, цифры подряд и годы 1900–2099.'); }
            $done = nick_owner_reset($accountId, nick_hash(nick_secret($pin, $animal)));
        } elseif ($action === 'nick_delete') $done = nick_owner_delete($accountId);
        else $done = nick_owner_disable($accountId, $action === 'nick_disable');
        if (!$done) { http_response_code(404); exit('Учётка не найдена.'); }
        header('Location: /admin/?view=nicks&page=' . max(0, min(1000000, (int)($_POST['page'] ?? 0))), true, 303); exit;
    }
    if ($action === 'report_save' || $action === 'report_delete') {
        if (!isset($_SESSION['authenticated_at'])) { http_response_code(403); exit('Запрос отклонён.'); }
        require_once __DIR__ . '/voice-reports.php';
        if ($action === 'report_delete') admin_report_delete($_POST);
        admin_report_save($_POST);
    }
    if ($action === 'logout') {
        $_SESSION = []; session_regenerate_id(true); header('Location: /admin/'); exit;
    }
    if ($action === 'delete') {
        if (!isset($_SESSION['authenticated_at'])) { http_response_code(403); exit('Запрос отклонён.'); }
        $playerId = $_POST['player_id'] ?? null;
        if (!uuid($playerId) || ($_POST['confirm_delete'] ?? '') !== 'yes') { http_response_code(422); exit('Подтвердите удаление игрока и всех его событий.'); }
        db()->exec('BEGIN IMMEDIATE');
        delete_players('id = ?', [$playerId]);
        db()->exec('COMMIT');
        header('Location: /admin/'); exit;
    }
    if ($action === 'bulk_preview' || $action === 'bulk_delete') {
        if (!isset($_SESSION['authenticated_at'])) { http_response_code(403); exit('Запрос отклонён.'); }
        if ($action === 'bulk_preview') {
            unset($_SESSION['bulk_delete']);
            $kind = $_POST['delete_kind'] ?? null;
            $params = [];
            if ($kind === 'empty') {
                $where = 'NOT EXISTS (SELECT 1 FROM events WHERE player_id = players.id)';
                $label = 'Удалить игроков без событий';
            } elseif ($kind === 'before') {
                $date = $_POST['before_date'] ?? null;
                $cutoff = is_string($date) && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date) === 1 ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
                if (!$cutoff || $cutoff->format('Y-m-d') !== $date) { http_response_code(422); exit('Укажите дату.'); }
                $where = 'registered_at < CAST(? AS INTEGER)';
                $params = [$cutoff->getTimestamp()];
                $label = 'Удалить зарегистрированных до ' . $date . ' (00:00 Asia/Almaty)';
            } else { http_response_code(422); exit('Выберите условие удаления.'); }
            $bulkPreview = ['id' => bin2hex(random_bytes(32)), 'where' => $where, 'params' => $params, 'label' => $label] + deletion_snapshot($where, $params);
            $_SESSION['bulk_delete'] = $bulkPreview;
        } else {
            $preview = $_SESSION['bulk_delete'] ?? null;
            $previewId = $_POST['preview_id'] ?? null;
            if (!is_array($preview) || !is_string($preview['id'] ?? null) || !is_string($previewId) || !hash_equals($preview['id'], $previewId) || ($_POST['confirm_delete'] ?? '') !== 'yes' || ($_POST['delete_count'] ?? '') !== (string)$preview['count']) { http_response_code(422); exit('Подтвердите актуальный предпросмотр удаления.'); }
            unset($_SESSION['bulk_delete']);
            db()->exec('BEGIN IMMEDIATE');
            $current = deletion_snapshot($preview['where'], $preview['params']);
            if ($current['count'] !== $preview['count'] || !hash_equals($preview['hash'], $current['hash'])) {
                db()->exec('ROLLBACK'); unset($_SESSION['bulk_delete']);
                http_response_code(409); exit('Список игроков изменился. Откройте /admin/ и повторите предварительный подсчёт.');
            }
            delete_players($preview['where'], $preview['params']);
            db()->exec('COMMIT'); unset($_SESSION['bulk_delete']);
            header('Location: /admin/'); exit;
        }
    } else {
    if (isset($_SESSION['authenticated_at']) || $action !== '') { http_response_code(400); exit('Запрос отклонён.'); }
    // File lock also serializes first setup and prevents overwriting the hash.
    $lock = storage_lock('admin');
    $setup = !is_file($passwordFile);
    $storedCode = $setup ? setup_code($setupFile) : null;
    if ($setup && $storedCode === null) {
        http_response_code(503); exit('Установка запрещена: файл admin-setup-code.txt пуст, повреждён или отсутствует. Владелец должен восстановить код установки в kz-data (32 шестнадцатеричных символа).');
    }
    $code = $_POST['setup_code'] ?? null;
    $validCode = $setup && is_string($code) && preg_match('/^[a-f0-9]{32}$/D', $code) === 1 && hash_equals($storedCode, $code);
    // Knowledge of the random setup code grants its own budget before an owner
    // cookie exists. Public failures cannot lock the owner out of first setup.
    $budget = $validCode ? 'setup' : ($ownerDevice === '' ? 'public' : 'owner:' . $ownerDevice);
    query('INSERT OR IGNORE INTO admin_budgets(id) VALUES (?)', [$budget]);
    $attempt = query('SELECT failures, next_attempt FROM admin_budgets WHERE id = ?', [$budget])->fetch();
    if ((int)$attempt['next_attempt'] > time()) {
        http_response_code(429); header('Retry-After: ' . ((int)$attempt['next_attempt'] - time()));
        $error = 'Слишком много попыток. Попробуйте позже.';
    } else {
        $password = $_POST['password'] ?? null;
        $valid = is_string($password) && strlen($password) >= 12 && strlen($password) <= 72;
        if ($setup) {
            $valid = $valid && is_string($_POST['confirmation'] ?? null) && hash_equals($password, $_POST['confirmation'])
                && $validCode;
            if ($valid) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $temporary = tempnam(KZ_DATA_DIR, 'admin-password-');
                if (!is_string($hash) || $temporary === false) throw new RuntimeException('Password storage');
                try {
                    $encoded = json_encode(['hash' => $hash], JSON_THROW_ON_ERROR);
                    if (!chmod($temporary, 0600) || file_put_contents($temporary, $encoded, LOCK_EX) !== strlen($encoded) || !rename($temporary, $passwordFile)) throw new RuntimeException('Password storage');
                } finally {
                    if (is_file($temporary)) unlink($temporary);
                }
                if (!@unlink($setupFile)) $_SESSION['setup_cleanup'] = true;
            }
        } else {
            $stored = json_decode((string)file_get_contents($passwordFile), true);
            $valid = $valid && isset($stored['hash']) && password_verify($password, $stored['hash']);
        }
        if ($valid) {
            query("UPDATE admin_budgets SET failures = 0, next_attempt = 0 WHERE id IN ('public', ?)", [$budget]);
            if ($ownerDevice === '') $ownerDevice = bin2hex(random_bytes(16));
            $cookie = $ownerDevice . '.' . hash_hmac('sha256', 'admin-device:' . $ownerDevice, secret_salt());
            setcookie('kz_admin_device', $cookie, ['expires' => time() + 365 * 86400, 'path' => '/admin/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
            session_regenerate_id(true); $_SESSION['authenticated_at'] = time(); $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $_SESSION['password_version'] = hash('sha256', $setup ? $hash : $stored['hash']);
            flock($lock, LOCK_UN); fclose($lock); header('Location: /admin/'); exit;
        }
        // Owner/setup budgets start a fresh window after an expired block.
        // Public failures persist until success; every further failure doubles the pause.
        $failures = min(2147483647, ($budget !== 'public' && (int)$attempt['next_attempt'] > 0 ? 0 : (int)$attempt['failures']) + 1);
        $delay = $failures < 5 ? 0 : ($budget === 'public' ? min(86400, 900 * (2 ** min(7, $failures - 5))) : 900);
        query('UPDATE admin_budgets SET failures = ?, next_attempt = ? WHERE id = ?', [$failures, $delay ? time() + $delay : 0, $budget]);
        $error = $setup ? 'Проверьте код установки, пароль (12–72 байта) и подтверждение.' : 'Не удалось войти.';
    }
    flock($lock, LOCK_UN); fclose($lock);
    }
}
$setup = !is_file($passwordFile);
$setupBlocked = $setup && setup_code($setupFile) === null;
if ($setupBlocked) {
    http_response_code(503);
    $error = 'Установка запрещена: файл admin-setup-code.txt пуст или повреждён. Владелец должен восстановить код установки в kz-data (32 шестнадцатеричных символа).';
}
$showReports = isset($_SESSION['authenticated_at']) && ($_GET['view'] ?? '') === 'reports';
if ($showReports) {
    header('Content-Security-Policy: ' . $adminCsp . "; media-src 'self'");
    require_once __DIR__ . '/voice-reports.php';
}
$autocomplete = 'current-password';
if ($setup) {
    $autocomplete = 'new-password';
}
?><!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Игроки — KZ</title><link rel="stylesheet" href="/admin/style.css"></head><body>
<h1>Учёт игры</h1>
<?php if ($error !== ''): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
<?php if (!isset($_SESSION['authenticated_at'])): ?>
<h2><?= $setup ? 'Первичная установка пароля владельца' : 'Вход владельца' ?></h2>
<?php if ($setup): ?><p>Возьмите код в Plesk → Файлы → kz-data → admin-setup-code.txt. Задайте пароль (12–72 байта). Сохранится только его хеш.</p><?php endif; ?>
<?php if (!$setupBlocked): ?><form method="post" action="/admin/"><?= csrf() ?>
<?php if ($setup): ?><label>Код установки <input name="setup_code" required minlength="32" maxlength="32" autocomplete="off"></label><?php endif; ?>
<label>Пароль
  <input
    type="password"
    name="password"
    required
    minlength="12"
    maxlength="72"
    autocomplete="<?= h($autocomplete) ?>"
  >
</label>
<?php if ($setup): ?><label>Повторите пароль <input type="password" name="confirmation" required minlength="12" maxlength="72" autocomplete="new-password"></label><?php endif; ?>
<button type="submit"><?= $setup ? 'Установить пароль' : 'Войти' ?></button></form><?php endif; ?>
<?php else: ?>
<form method="post" action="/admin/"><?= csrf() ?><button name="action" value="logout">Выйти</button></form>
<?php if ($showReports): admin_report_list($_GET['page'] ?? null); ?></body></html><?php exit; endif; ?>
<p><a href="/admin/?view=reports">Голосовые отчёты</a></p>
<?php if (KZ_NICK_ACCOUNTS_ENABLED): ?><p><a href="/admin/?view=nicks">Учётки</a></p><?php endif; ?>
<?php if (KZ_NICK_ACCOUNTS_ENABLED && ($_GET['view'] ?? '') === 'nicks'): nick_schema();
    $page = max(0, min(1000000, (int)($_GET['page'] ?? 0)));
    $accounts = nick_owner_list($page); ?>
<p><a href="/admin/">Все игроки</a></p>
<h2>Учётки</h2>
<?php foreach (nick_missing_extensions() as $extension): ?><p class="error" role="alert">На сервере не включено расширение PHP <?= h($extension) ?>: вход по нику не работает. Включите его в настройках PHP домена.</p><?php endforeach; ?>
<?php if (!nick_salt_matches()): ?><p class="error" role="alert">Файл secret-salt не подходит к этой базе: вход по нику и сохранение прогресса остановлены. Верните в kz-data файл secret-salt из той же резервной копии, что и база, и обновите страницу. Учётки не удаляйте: прогресс детей цел.</p><?php endif; ?>
<p>Учёток: <?= h(query('SELECT COUNT(*) FROM kz_nick_accounts')->fetchColumn()) ?> из <?= h(KZ_MAX_NICK_ACCOUNTS) ?>.<?php if (nick_storage_full(1)): ?> <strong class="error">Место для прогресса закончилось: новые сохранения не принимаются.</strong><?php endif; ?></p>
<p>Создано за сутки: <?= h(nick_created_count(KZ_NICK_CREATED_TOTAL, time())) ?> из <?= h(KZ_NEW_NICKS_PER_DAY) ?>.</p>
<p class="muted">Сброс PIN и отключение завершают вход на всех устройствах учётки. Новые PIN и животное сообщите ребёнку сами: здесь они больше не показываются. Размер прогресса — в базе, после сжатия. Время игры — по имени, совпадающему с ником, на устройствах с действующим входом и на устройстве последнего сохранения.</p>
<p class="muted">Резервная копия: копируйте весь каталог kz-data вместе с файлом secret-salt. Без этого файла по нику и PIN не сможет войти никто. Копию никому не передавайте.</p>
<div class="table"><table><thead><tr><th>Ник</th><th>Создана</th><th>Последний вход</th><th>Состояние</th><th>Прогресс</th><th>Входов сейчас</th><th>Время игры</th><th>Действия</th></tr></thead><tbody>
<?php foreach ($accounts as $row): $off = (int)$row['disabled'] !== 0; ?>
<tr><td><?= h($row['nick']) ?></td><td><?= h(stamp($row['created_at'])) ?></td><td><?= h(stamp($row['last_login'])) ?></td><td><?= $off ? 'Отключена' : 'Включена' ?></td>
<td><?= $row['rev'] === null ? '—' : h(number_format((int)$row['bytes'] / 1024, 1, ',', '') . ' КиБ, ' . stamp($row['updated_at'])) ?></td><td><?= h($row['sessions']) ?></td><td><?= h(duration($row['seconds'])) ?></td>
<td><form method="post" action="/admin/"><?= csrf() ?>
<input type="hidden" name="account_id" value="<?= h($row['id']) ?>"><input type="hidden" name="page" value="<?= h($page) ?>">
<label>Новый PIN <input type="text" name="new_pin" required inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="off"></label>
<label>Животное <select name="new_animal" required><option value="">Выберите</option><?php foreach (KZ_NICK_ANIMALS as $animal => $label): ?><option value="<?= h($animal) ?>"><?= h($label) ?></option><?php endforeach; ?></select></label>
<label><input type="checkbox" name="confirm_nick" value="yes" required> Подтверждаю сброс PIN и животного</label>
<button name="action" value="nick_reset">Сбросить PIN</button></form>
<form method="post" action="/admin/"><?= csrf() ?>
<input type="hidden" name="account_id" value="<?= h($row['id']) ?>"><input type="hidden" name="page" value="<?= h($page) ?>">
<label><input type="checkbox" name="confirm_nick" value="yes" required> Подтверждаю <?= $off ? 'включение' : 'отключение' ?></label>
<button name="action" value="<?= $off ? 'nick_enable' : 'nick_disable' ?>"><?= $off ? 'Включить' : 'Отключить' ?></button></form>
<form method="post" action="/admin/"><?= csrf() ?>
<input type="hidden" name="account_id" value="<?= h($row['id']) ?>"><input type="hidden" name="page" value="<?= h($page) ?>">
<p class="error">Удаление безвозвратно: пропадут ник, PIN и весь прогресс ребёнка на сервере. Вернуть их нельзя. Имя и время игры в списке «Все игроки» удаляются отдельно.</p>
<label><input type="checkbox" name="confirm_nick_delete" value="yes" required> Понимаю, что прогресс «<?= h($row['nick']) ?>» удаляется безвозвратно</label>
<button name="action" value="nick_delete">Удалить учётку</button></form></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if ($page > 0): ?><a href="/admin/?view=nicks&amp;page=<?= $page - 1 ?>">Назад</a><?php endif; ?>
<?php if (count($accounts) === 100): ?><a href="/admin/?view=nicks&amp;page=<?= $page + 1 ?>">Далее</a><?php endif; ?>
</body></html><?php exit; endif; ?>
<?php if (accounts_enabled()): account_schema(); $access = account_policy(); $free = (int)$access['free_enabled'] === 1; ?>
<section id="access-policy">
<h2>Доступ к игре</h2>
<p>Версия доступа <?= h($access['revision']) ?>. Бесплатный доступ <?= $free ? 'открыт' : 'закрыт' ?>.</p>
<form method="post" action="/admin/"><?= csrf() ?>
<input type="hidden" name="revision" value="<?= h($access['revision']) ?>">
<button name="action" value="<?= $free ? 'access_close_free' : 'access_open_free' ?>"><?= $free ? 'Закрыть бесплатный доступ' : 'Открыть бесплатный доступ' ?></button>
</form>
<form method="post" action="/admin/"><?= csrf() ?>
<input type="hidden" name="revision" value="<?= h($access['revision']) ?>">
<label><input type="checkbox" name="confirm_access" value="yes" required> Подтверждаю смену версии доступа</label>
<button name="action" value="access_rotate">Отключить предыдущие сборки</button>
</form>
</section>
<?php endif; ?>
<?php if (isset($_SESSION['setup_cleanup']) || is_file($setupFile)): ?><p class="error" role="alert">Пароль установлен; удалите admin-setup-code.txt вручную в kz-data.</p><?php unset($_SESSION['setup_cleanup']); endif; ?>
<?php $dbPercent = (int)ceil(filesize(KZ_DB_PATH) / (KZ_MAX_DB_MB * 1024 * 1024) * 100); ?>
<p<?= $dbPercent >= 100 ? ' class="error" role="alert"' : '' ?>>База заполнена на <?= h($dbPercent) ?>%. Отказов из-за места: <?= h(space_rejections()) ?>.</p>
<p>Отказов регистрации из-за имени: <?= h(query("SELECT value FROM counters WHERE id = 'name_rejections'")->fetchColumn()) ?>. Имена отказов не сохраняются.</p>
<p class="muted">Время: Asia/Almaty. Сегодня — с полуночи; 7 дней — последние 168 часов. Длительность Ч:ММ:СС — сигналы видимой вкладки; без сигнала время не добавляется. Один игрок здесь — имя на одном устройстве.</p>
<?php
$playerId = is_string($_GET['player'] ?? null) ? $_GET['player'] : '';
if ($playerId !== ''):
    $player = uuid($playerId) ? query('SELECT * FROM players WHERE id = ?', [$playerId])->fetch() : false;
    if (!$player): http_response_code(404); ?><p>Игрок не найден.</p><?php else:
    $page = max(0, min(1000000, (int)($_GET['page'] ?? 0)));
    $visits = query('SELECT e.occurred_at, e.mode, e.version, COALESCE((SELECT SUM(s.seconds) FROM events s WHERE s.player_id=e.player_id AND s.session_id=e.session_id),0) AS seconds FROM events e WHERE e.player_id=? AND e.type=\'enter\' ORDER BY e.occurred_at DESC LIMIT 100 OFFSET ' . ($page * 100), [$playerId])->fetchAll();
?><h2><?= h($player['name']) ?></h2><p>Регистрация: <?= h(stamp($player['registered_at'])) ?></p><div class="table"><table><thead><tr><th>Вход</th><th>Режим</th><th>Сборка</th><th>Время игры</th></tr></thead><tbody>
<?php foreach ($visits as $visit): ?><tr><td><?= h(stamp($visit['occurred_at'])) ?></td><td><?= h($visit['mode']) ?></td><td><?= h($visit['version']) ?></td><td><?= h(duration($visit['seconds'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if ($page > 0): ?><a href="?player=<?= h($playerId) ?>&amp;page=<?= $page - 1 ?>">Назад</a><?php endif; ?>
<?php if (count($visits) === 100): ?><a href="?player=<?= h($playerId) ?>&amp;page=<?= $page + 1 ?>">Далее</a><?php endif; ?>
<form method="post" action="/admin/"><?= csrf() ?>
<input type="hidden" name="player_id" value="<?= h($playerId) ?>">
<label><input type="checkbox" name="confirm_delete" value="yes" required> Подтверждаю удаление игрока и всех его событий</label>
<button name="action" value="delete">Удалить игрока со всеми событиями</button></form>
<?php endif; ?><p><a href="/admin/">Все игроки</a></p>
<?php else:
    if ($bulkPreview !== null): ?>
<h2>Подтверждение массового удаления</h2>
<p><?= h($bulkPreview['label']) ?>. Игроков к удалению: <?= h($bulkPreview['count']) ?>. Все их события также будут удалены.</p>
<?php if ($bulkPreview['count'] > 0): ?><form method="post" action="/admin/"><?= csrf() ?>
<input type="hidden" name="delete_count" value="<?= h($bulkPreview['count']) ?>">
<input type="hidden" name="preview_id" value="<?= h($bulkPreview['id']) ?>">
<label><input type="checkbox" name="confirm_delete" value="yes" required> Подтверждаю удаление <?= h($bulkPreview['count']) ?> игроков и всех их событий</label>
<button name="action" value="bulk_delete">Удалить <?= h($bulkPreview['count']) ?> игроков</button></form><?php endif; ?>
<p><a href="/admin/">Отмена</a></p>
<?php endif; ?>
<h2>Массовое удаление</h2>
<form method="post" action="/admin/"><?= csrf() ?>
<input type="hidden" name="delete_kind" value="empty">
<button name="action" value="bulk_preview">Удалить игроков без событий — подсчитать</button></form>
<form method="post" action="/admin/"><?= csrf() ?>
<input type="hidden" name="delete_kind" value="before">
<label>Зарегистрированы до даты (Asia/Almaty) <input type="date" name="before_date" required></label>
<button name="action" value="bulk_preview">Удалить зарегистрированных до даты — подсчитать</button></form>
<?php
    $sorts = ['name' => 'p.name COLLATE NOCASE', 'registered' => 'p.registered_at', 'last' => 'last_entry', 'visits' => 'visits', 'today' => 'today', 'week' => 'week', 'total' => 'total'];
    $sort = is_string($_GET['sort'] ?? null) && isset($sorts[$_GET['sort']]) ? $_GET['sort'] : 'last';
    $direction = ($_GET['dir'] ?? '') === 'asc' ? 'asc' : 'desc';
    $page = max(0, min(1000000, (int)($_GET['page'] ?? 0)));
    $today = strtotime('today'); $week = time() - 7 * 86400;
    $rows = query('SELECT p.id, p.name, p.registered_at, MAX(CASE WHEN e.type=\'enter\' THEN e.occurred_at END) AS last_entry, SUM(CASE WHEN e.type=\'enter\' THEN 1 ELSE 0 END) AS visits, COALESCE(SUM(e.seconds),0) AS total,
        COALESCE(SUM(CASE WHEN e.occurred_at >= ? THEN MIN(e.seconds, e.occurred_at - ?) ELSE 0 END),0) AS today,
        COALESCE(SUM(CASE WHEN e.occurred_at >= ? THEN MIN(e.seconds, e.occurred_at - ?) ELSE 0 END),0) AS week
        FROM players p LEFT JOIN events e ON e.player_id=p.id GROUP BY p.id ORDER BY ' . $sorts[$sort] . ' ' . $direction . ', p.id LIMIT 100 OFFSET ' . ($page * 100), [$today, $today, $week, $week])->fetchAll();
    $labels = ['name' => 'Имя', 'registered' => 'Регистрация', 'last' => 'Последний вход', 'visits' => 'Входов', 'today' => 'Сегодня', 'week' => '7 дней', 'total' => 'Всего'];
?><div class="table"><table><thead><tr>
<?php foreach ($labels as $key => $label): ?><th><a href="?sort=<?= h($key) ?>&amp;dir=<?= $sort === $key && $direction === 'desc' ? 'asc' : 'desc' ?>"><?= h($label) ?></a></th><?php endforeach; ?>
</tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><a href="?player=<?= h($row['id']) ?>"><?= h($row['name']) ?></a></td><td><?= h(stamp($row['registered_at'])) ?></td><td><?= h(stamp($row['last_entry'])) ?></td><td><?= h($row['visits']) ?></td><td><?= h(duration($row['today'])) ?></td><td><?= h(duration($row['week'])) ?></td><td><?= h(duration($row['total'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php if ($page > 0): ?><a href="?sort=<?= h($sort) ?>&amp;dir=<?= h($direction) ?>&amp;page=<?= $page - 1 ?>">Назад</a><?php endif; ?>
<?php if (count($rows) === 100): ?><a href="?sort=<?= h($sort) ?>&amp;dir=<?= h($direction) ?>&amp;page=<?= $page + 1 ?>">Далее</a><?php endif; ?>
<?php endif; endif; ?>
</body></html>
