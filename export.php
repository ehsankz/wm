<?php
require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require_role(['admin','reviewer']);

$type = $_GET['type'] ?? 'excel';
$stmt = $pdo->query('SELECT u.full_name, u.national_id, COALESCE(SUM(s.final_score),0) total_score,
    (SELECT stage_status FROM reviews r WHERE r.user_id=u.id ORDER BY id DESC LIMIT 1) stage_status,
    (SELECT final_status FROM reviews r WHERE r.user_id=u.id ORDER BY id DESC LIMIT 1) final_status
    FROM users u LEFT JOIN scores s ON s.user_id=u.id WHERE u.role="applicant" GROUP BY u.id');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($type === 'pdf') {
    header('Content-Type: text/html; charset=utf-8');
    echo '<html lang="fa" dir="rtl"><meta charset="utf-8"><h3>گزارش ارزیابی متقاضیان</h3><table border="1" cellpadding="6"><tr><th>نام</th><th>کد ملی</th><th>امتیاز</th><th>مرحله</th><th>نتیجه</th></tr>';
    foreach ($rows as $r) {
        echo '<tr><td>' . h($r['full_name']) . '</td><td>' . h($r['national_id']) . '</td><td>' . h((string)$r['total_score']) . '</td><td>' . h($r['stage_status'] ?? '-') . '</td><td>' . h($r['final_status'] ?? '-') . '</td></tr>';
    }
    echo '</table></html>';
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=applicants_export.csv');
$out = fopen('php://output', 'w');
fputcsv($out, ['نام','کد ملی','امتیاز کل','مرحله','نتیجه']);
foreach ($rows as $r) {
    fputcsv($out, [$r['full_name'], $r['national_id'], $r['total_score'], $r['stage_status'], $r['final_status']]);
}
fclose($out);
exit;
