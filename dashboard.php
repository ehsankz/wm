<?php
require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require_login();
$user = auth_user();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(final_score),0) total_score FROM scores WHERE user_id = ?');
$stmt->execute([$user['id']]);
$total = (float)$stmt->fetchColumn();

$techTypes = tech_indicator_types();
$in = implode(',', array_fill(0, count($techTypes), '?'));
$params = array_merge([$user['id']], $techTypes);
$stmt = $pdo->prepare("SELECT COALESCE(SUM(final_score),0) FROM scores WHERE user_id = ? AND indicator_type IN ($in)");
$stmt->execute($params);
$techScore = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT stage_status, final_status FROM reviews WHERE user_id = ? ORDER BY id DESC LIMIT 1');
$stmt->execute([$user['id']]);
$review = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['stage_status' => 'غربالگری', 'final_status' => 'در حال بررسی'];

render_header('داشبورد');
?>
<div class="grid">
    <div><h3>امتیاز کل</h3><p><?= h((string)$total) ?></p></div>
    <div><h3>امتیاز فناورانه</h3><p><?= h((string)$techScore) ?></p></div>
    <div><h3>وضعیت مرحله</h3><p><?= h($review['stage_status']) ?></p></div>
    <div><h3>نتیجه نهایی</h3><p><?= h($review['final_status']) ?></p></div>
</div>
<div class="alert">
    حد نصاب کل: <?= h((string)$config['score_threshold_total']) ?> | حد نصاب فناورانه: <?= h((string)$config['score_threshold_tech']) ?>
</div>
<?php if ($user['role'] === 'admin'): ?>
<?php
$stats = $pdo->query('SELECT COUNT(*) total_users, (SELECT AVG(t.total_score) FROM (SELECT user_id, SUM(final_score) total_score FROM scores GROUP BY user_id) t) avg_score FROM users')->fetch(PDO::FETCH_ASSOC);
?>
<div class="alert">ثبت‌نام کل: <?= h((string)$stats['total_users']) ?> | میانگین امتیاز: <?= h(number_format((float)$stats['avg_score'],2)) ?></div>
<?php endif; ?>
<?php render_footer(); ?>
