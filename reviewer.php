<?php
require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require_role(['reviewer', 'admin']);
$actor = auth_user();
$message = '';

$targetUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
if (!$targetUserId && $actor['role'] === 'reviewer') {
    $stmt = $pdo->query('SELECT id FROM users WHERE role="applicant" ORDER BY id DESC LIMIT 1');
    $targetUserId = (int)$stmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $targetUserId = (int)$_POST['user_id'];
    $scoreId = (int)$_POST['score_id'];
    $manualAdj = (float)($_POST['manual_adjustment'] ?? 0);

    if ($scoreId > 0) {
        $stmt = $pdo->prepare('SELECT auto_score, manual_adjustment FROM scores WHERE id = ?');
        $stmt->execute([$scoreId]);
        $score = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($score) {
            $finalScore = (float)$score['auto_score'] + $manualAdj;
            $stmt = $pdo->prepare('UPDATE scores SET manual_adjustment=?, final_score=?, updated_by=?, updated_at=NOW() WHERE id=?');
            $stmt->execute([$manualAdj, $finalScore, $actor['id'], $scoreId]);
            log_action($pdo, $actor['id'], $targetUserId, 'reviewer_score_update', (string)$score['manual_adjustment'], (string)$manualAdj);
            $message = 'امتیاز پرونده ویرایش شد.';
        }
    }

    if (!empty($_POST['stage_status'])) {
        $stage = trim($_POST['stage_status']);
        $finalStatus = trim($_POST['final_status'] ?? 'در حال بررسی');
        $comments = trim($_POST['comments'] ?? '');
        $interview = trim($_POST['interview_result'] ?? '');
        $stmt = $pdo->prepare('INSERT INTO reviews (user_id, reviewer_id, comments, stage_status, final_status, interview_result, reviewed_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$targetUserId, $actor['id'], $comments, $stage, $finalStatus, $interview]);
        log_action($pdo, $actor['id'], $targetUserId, 'review_status_update', null, $stage . '|' . $finalStatus);
        $message .= ' نتیجه داوری ثبت شد.';
    }
}

$applicants = $pdo->query('SELECT id, full_name FROM users WHERE role="applicant" ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
$target = null;
$scores = [];
$docs = [];
if ($targetUserId) {
    $stmt = $pdo->prepare('SELECT id, full_name, national_id, email FROM users WHERE id=?');
    $stmt->execute([$targetUserId]);
    $target = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare('SELECT s.*, i.title FROM scores s JOIN indicators i ON i.id=s.indicator_id WHERE s.user_id=? ORDER BY s.id DESC');
    $stmt->execute([$targetUserId]);
    $scores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare('SELECT * FROM documents WHERE user_id=? ORDER BY id DESC');
    $stmt->execute([$targetUserId]);
    $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

render_header('پنل داوری / کمیته علمی');
if ($message) echo '<div class="alert">' . h($message) . '</div>';
?>
<form method="get">
    <label>انتخاب متقاضی</label>
    <select name="user_id" onchange="this.form.submit()">
        <option value="">--</option>
        <?php foreach ($applicants as $a): ?>
            <option value="<?= h((string)$a['id']) ?>" <?= $targetUserId === (int)$a['id'] ? 'selected' : '' ?>><?= h($a['full_name']) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<?php if ($target): ?>
<h3>پرونده: <?= h($target['full_name']) ?></h3>
<table>
    <tr><th>دستاورد</th><th>امتیاز خودکار</th><th>تعدیل دستی</th><th>نهایی</th><th>ثبت تعدیل</th></tr>
    <?php foreach ($scores as $s): ?>
    <tr>
        <td><?= h($s['title']) ?></td><td><?= h((string)$s['auto_score']) ?></td><td><?= h((string)$s['manual_adjustment']) ?></td><td><?= h((string)$s['final_score']) ?></td>
        <td>
            <form method="post" style="display:flex;gap:5px;align-items:center">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="user_id" value="<?= h((string)$targetUserId) ?>">
                <input type="hidden" name="score_id" value="<?= h((string)$s['id']) ?>">
                <input style="width:120px" type="number" step="0.5" name="manual_adjustment" value="<?= h((string)$s['manual_adjustment']) ?>">
                <button class="btn-secondary" type="submit">ثبت</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

<h4>مدارک</h4>
<ul>
    <?php foreach ($docs as $d): ?>
    <li><?= h($d['title']) ?> - <a target="_blank" href="<?= h($d['file_path']) ?>">مشاهده فایل</a></li>
    <?php endforeach; ?>
</ul>

<form method="post">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="user_id" value="<?= h((string)$targetUserId) ?>">
    <label>مرحله ارزیابی</label>
    <select name="stage_status">
        <option>غربالگری</option>
        <option>مصاحبه</option>
        <option>انتخاب نهایی</option>
    </select>
    <label>نتیجه نهایی</label>
    <select name="final_status">
        <option>در حال بررسی</option>
        <option>تایید</option>
        <option>رد</option>
    </select>
    <label>نتیجه مصاحبه تخصصی</label><textarea name="interview_result"></textarea>
    <label>نظر داور</label><textarea name="comments"></textarea>
    <button class="btn" type="submit">ثبت ارزیابی</button>
</form>
<?php endif; ?>
<?php render_footer(); ?>
