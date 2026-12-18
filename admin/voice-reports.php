<?php
declare(strict_types=1);

if (!isset($_SESSION['authenticated_at']) || !function_exists('csrf')) {
    http_response_code(403);
    exit('Запрос отклонён.');
}
require_once __DIR__ . '/../api/report-store.php';

const REPORT_ADMIN_STATUSES = [
    'new' => 'Новый',
    'accepted' => 'Принят в работу',
    'rejected' => 'Отклонён',
];

function admin_report_store(): KzVoiceReportStore {
    require_once __DIR__ . '/../api/report-site.php';
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    return KzVoiceReportStore::open(KzVoiceReportSite::directory(), $documentRoot);
}

function admin_report_audio($id, bool $download): void {
    if (!is_string($id) || !KzVoiceReportStore::validId($id)) { http_response_code(404); exit; }
    session_write_close();
    $wav = admin_report_store()->audio($id);
    if ($wav === null) { http_response_code(404); exit; }

    $size = strlen($wav);
    $first = 0;
    $last = $size - 1;
    $range = $_SERVER['HTTP_RANGE'] ?? '';
    header('Accept-Ranges: bytes');
    if (preg_match('/^bytes=([0-9]{0,12})-([0-9]{0,12})$/D', $range, $rangeParts) === 1) {
        $first = $rangeParts[1] === '' ? max(0, $size - (int)$rangeParts[2]) : (int)$rangeParts[1];
        if ($rangeParts[1] !== '' && $rangeParts[2] !== '') $last = min($last, (int)$rangeParts[2]);
        if ($first > $last) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            exit;
        }
        http_response_code(206);
        header('Content-Range: bytes ' . $first . '-' . $last . '/' . $size);
    }
    $length = $last - $first + 1;
    header('Content-Type: audio/wav');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="kz-report-' . $id . '.wav"');
    header('Content-Length: ' . $length);
    echo substr($wav, $first, $length);
    exit;
}

function admin_report_save(array $input): void {
    $id = $input['report_id'] ?? null;
    $status = $input['status'] ?? null;
    $transcript = $input['transcript'] ?? null;
    if (!is_string($id) || !KzVoiceReportStore::validId($id) || !is_string($status) || !isset(REPORT_ADMIN_STATUSES[$status])
        || !is_string($transcript) || strlen($transcript) > 32768 || preg_match('//u', $transcript) !== 1) {
        http_response_code(422);
        exit('Проверьте статус и текст расшифровки.');
    }
    if (!admin_report_store()->update($id, $status, $transcript)) { http_response_code(404); exit('Отчёт не найден.'); }
    header('Location: /admin/?view=reports&page=' . admin_report_page_number($input['report_page'] ?? null) . '#' . $id, true, 303);
    exit;
}

function admin_report_delete(array $input): void {
    $id = $input['report_id'] ?? null;
    if (!is_string($id) || !KzVoiceReportStore::validId($id) || ($input['confirm_report_delete'] ?? '') !== 'yes') {
        http_response_code(422);
        exit('Подтвердите удаление записи и расшифровки.');
    }
    if (!admin_report_store()->delete($id)) { http_response_code(404); exit('Отчёт не найден.'); }
    header('Location: /admin/?view=reports&page=' . admin_report_page_number($input['report_page'] ?? null), true, 303);
    exit;
}

function admin_report_page_number($value): int {
    return is_string($value) && preg_match('/^[0-9]{1,6}$/D', $value) === 1 ? (int)$value : 0;
}

function admin_report_list($requestedPage): void {
    $page = admin_report_page_number($requestedPage);
    $limit = 50;
    $reports = admin_report_store()->listReports($limit, $page * $limit);
    ?>
<h2>Голосовые отчёты</h2>
<p><a href="/admin/">Все игроки</a></p>
<p>Скачайте запись для локальной расшифровки на Mac и вставьте проверенный текст в карточку с тем же ID.</p>
<?php if (!$reports): ?><p>На этой странице отчётов нет.</p><?php endif; ?>
<?php foreach ($reports as $report):
    $id = $report['id'];
    $audio = '/admin/?report_audio=' . rawurlencode($id);
    ?>
<article id="<?= h($id) ?>">
<h3><?= h(stamp($report['created_at'])) ?> · <?= h(number_format($report['duration_ms'] / 1000, 1, ',', '')) ?> с</h3>
<p>ID <code><?= h($id) ?></code></p>
<audio controls preload="none" aria-label="<?= h('Запись ' . $id) ?>" src="<?= h($audio) ?>"></audio>
<p><a href="<?= h($audio . '&download=1') ?>">Скачать WAV</a></p>
<form method="post" action="/admin/"><?= csrf() ?>
<input type="hidden" name="report_id" value="<?= h($id) ?>">
<input type="hidden" name="report_page" value="<?= $page ?>">
<label>Статус <select name="status">
<?php foreach (REPORT_ADMIN_STATUSES as $status => $label): ?>
<option value="<?= h($status) ?>"<?= $status === $report['status'] ? ' selected' : '' ?>><?= h($label) ?></option>
<?php endforeach; ?>
</select></label>
<label>Расшифровка <textarea name="transcript" rows="4" cols="60" maxlength="32768"><?= h($report['transcript']) ?></textarea></label>
<button name="action" value="report_save">Сохранить</button>
</form>
<details>
<summary>Удалить отчёт</summary>
<form method="post" action="/admin/"><?= csrf() ?>
<input type="hidden" name="report_id" value="<?= h($id) ?>">
<input type="hidden" name="report_page" value="<?= $page ?>">
<label><input type="checkbox" name="confirm_report_delete" value="yes" required> Удалить запись и расшифровку</label>
<button name="action" value="report_delete">Удалить</button>
</form>
</details>
</article>
<?php endforeach; ?>
<?php if ($page > 0): ?><a href="?view=reports&amp;page=<?= $page - 1 ?>">Назад</a><?php endif; ?>
<?php if (count($reports) === $limit): ?><a href="?view=reports&amp;page=<?= $page + 1 ?>">Далее</a><?php endif; ?>
<?php
}
