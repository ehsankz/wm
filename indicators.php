<?php
require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require_login();
$user = auth_user();
$message = '';
$scoreMap = indicator_score_map();

$categories = [
    'scientific' => 'علمی–پژوهشی',
    'technology' => 'فناورانه و نوآوری',
    'management' => 'مدیریتی',
    'education' => 'آموزشی',
    'international' => 'بین‌المللی',
    'social' => 'اثرگذاری اجتماعی',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $category = $_POST['category'] ?? '';
    $indicatorType = $_POST['indicator_type'] ?? '';
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));

    if (!$title || !$category || !$indicatorType || !isset($scoreMap[$indicatorType])) {
        $message = 'ورودی شاخص معتبر نیست.';
    } else {
        $dupHash = hash('sha256', strtolower($user['id'] . '|' . $title . '|' . $indicatorType));
        $stmt = $pdo->prepare('SELECT id FROM indicators WHERE duplicate_hash = ?');
        $stmt->execute([$dupHash]);
        if ($stmt->fetch()) {
            $message = 'این دستاورد قبلاً ثبت شده و امتیاز تکراری دریافت نمی‌کند.';
        } else {
            $auto = $scoreMap[$indicatorType] * $quantity;
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO indicators (user_id, category, indicator_type, title, quantity, duplicate_hash, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
            $stmt->execute([$user['id'], $category, $indicatorType, $title, $quantity, $dupHash]);
            $indicatorId = (int)$pdo->lastInsertId();
            $stmt = $pdo->prepare('INSERT INTO scores (user_id, indicator_id, indicator_type, auto_score, manual_adjustment, final_score, updated_by, updated_at) VALUES (?, ?, ?, ?, 0, ?, ?, NOW())');
            $stmt->execute([$user['id'], $indicatorId, $indicatorType, $auto, $auto, $user['id']]);
            log_action($pdo, $user['id'], $user['id'], 'score_auto_created', null, 'indicator:' . $indicatorId . ',score:' . $auto);
            $pdo->commit();
            $message = 'شاخص ثبت و امتیاز اولیه محاسبه شد.';
        }
    }
}

$stmt = $pdo->prepare('SELECT i.*, s.final_score FROM indicators i LEFT JOIN scores s ON s.indicator_id = i.id WHERE i.user_id = ? ORDER BY i.id DESC');
$stmt->execute([$user['id']]);
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);

render_header('ثبت شاخص‌های نخبگی');
if ($message) echo '<div class="alert">' . h($message) . '</div>';
?>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <div class="grid">
        <div><label>عنوان دستاورد</label><input name="title" required></div>
        <div><label>دسته شاخص</label>
            <select name="category" required>
                <option value="">انتخاب کنید</option>
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?= h($key) ?>"><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label>نوع شاخص</label>
            <select name="indicator_type" required>
                <option value="">انتخاب کنید</option>
                <?php foreach ($scoreMap as $type => $score): ?>
                    <option value="<?= h($type) ?>"><?= h($type) ?> (<?= h((string)$score) ?> امتیاز)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label>تعداد</label><input type="number" name="quantity" min="1" value="1"></div>
    </div>
    <button class="btn" type="submit">ثبت شاخص</button>
</form>

<table>
    <tr><th>ردیف</th><th>دسته</th><th>نوع</th><th>عنوان</th><th>تعداد</th><th>امتیاز نهایی</th></tr>
    <?php foreach ($list as $row): ?>
    <tr>
        <td><?= h((string)$row['id']) ?></td>
        <td><?= h($categories[$row['category']] ?? $row['category']) ?></td>
        <td><?= h($row['indicator_type']) ?></td>
        <td><?= h($row['title']) ?></td>
        <td><?= h((string)$row['quantity']) ?></td>
        <td><?= h((string)$row['final_score']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php render_footer(); ?>
