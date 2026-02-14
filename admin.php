<?php
require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require_role(['admin']);
$user = auth_user();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $targetUserId = (int)($_POST['target_user_id'] ?? 0);
    $scoreId = (int)($_POST['score_id'] ?? 0);
    $manual = (float)($_POST['manual_adjustment'] ?? 0);
    $stage = trim($_POST['stage_status'] ?? '');
    $final = trim($_POST['final_status'] ?? '');

    if ($scoreId > 0) {
        $stmt = $pdo->prepare('SELECT manual_adjustment, auto_score FROM scores WHERE id = ?');
        $stmt->execute([$scoreId]);
        $old = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($old) {
            $finalScore = (float)$old['auto_score'] + $manual;
            $stmt = $pdo->prepare('UPDATE scores SET manual_adjustment=?, final_score=?, updated_by=?, updated_at=NOW() WHERE id=?');
            $stmt->execute([$manual, $finalScore, $user['id'], $scoreId]);
            log_action($pdo, $user['id'], $targetUserId, 'manual_score_update', (string)$old['manual_adjustment'], (string)$manual);
            $message = 'امتیاز دستی ثبت شد.';
        }
    }

    if ($targetUserId > 0 && $stage) {
        $stmt = $pdo->prepare('SELECT stage_status FROM reviews WHERE user_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$targetUserId]);
        $oldStage = $stmt->fetchColumn() ?: '';

        $stmt = $pdo->prepare('INSERT INTO reviews (user_id, reviewer_id, comments, stage_status, final_status, interview_result, reviewed_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$targetUserId, $user['id'], trim($_POST['comments'] ?? ''), $stage, $final ?: 'در حال بررسی', trim($_POST['interview_result'] ?? '')]);
        log_action($pdo, $user['id'], $targetUserId, 'status_update', $oldStage, $stage);
        $message .= ' وضعیت پرونده به‌روزرسانی شد.';
    }
}

$filters = [
    'min_score' => $_GET['min_score'] ?? '',
    'field' => $_GET['field'] ?? '',
    'status' => $_GET['status'] ?? '',
];

$query = 'SELECT u.id, u.full_name, u.national_id, p.field_of_study,
          COALESCE((SELECT SUM(final_score) FROM scores s WHERE s.user_id=u.id),0) total_score,
          (SELECT r.stage_status FROM reviews r WHERE r.user_id=u.id ORDER BY r.id DESC LIMIT 1) stage_status
          FROM users u LEFT JOIN profiles p ON p.user_id=u.id WHERE u.role="applicant"';
$params = [];

if ($filters['field']) { $query .= ' AND p.field_of_study LIKE ?'; $params[] = '%' . $filters['field'] . '%'; }
if ($filters['status']) { $query .= ' AND EXISTS (SELECT 1 FROM reviews rr WHERE rr.user_id=u.id AND rr.stage_status=?)'; $params[] = $filters['status']; }
if ($filters['min_score'] !== '') { $query .= ' HAVING total_score >= ?'; $params[] = (float)$filters['min_score']; }
$query .= ' ORDER BY total_score DESC';

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);

render_header('پنل مدیریت');
if ($message) echo '<div class="alert">' . h($message) . '</div>';
?>
<p><a class="btn-secondary" style="display:inline-block;padding:8px 12px;color:#fff" href="export.php?type=excel">خروجی Excel (CSV)</a> <a class="btn" style="display:inline-block;padding:8px 12px;color:#fff" href="export.php?type=pdf" target="_blank">خروجی PDF (HTML)</a></p>
<form method="get" class="grid">
    <div><label>حداقل امتیاز</label><input type="number" name="min_score" value="<?= h($filters['min_score']) ?>"></div>
    <div><label>حوزه تخصصی</label><input name="field" value="<?= h($filters['field']) ?>"></div>
    <div><label>وضعیت</label><input name="status" placeholder="غربالگری/مصاحبه/انتخاب نهایی" value="<?= h($filters['status']) ?>"></div>
    <div><label>&nbsp;</label><button class="btn-secondary">فیلتر</button></div>
</form>

<table>
    <tr><th>نام</th><th>کد ملی</th><th>رشته</th><th>امتیاز کل</th><th>وضعیت</th><th>عملیات</th></tr>
    <?php foreach ($applicants as $a): ?>
    <tr>
        <td><?= h($a['full_name']) ?></td><td><?= h($a['national_id']) ?></td><td><?= h($a['field_of_study'] ?? '-') ?></td>
        <td><?= h((string)$a['total_score']) ?></td><td><?= h($a['stage_status'] ?? 'ثبت اولیه') ?></td>
        <td><a href="reviewer.php?user_id=<?= h((string)$a['id']) ?>">مشاهده پرونده</a></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php render_footer(); ?>
