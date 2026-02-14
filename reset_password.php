<?php
require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require_login();
$user = auth_user();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';

    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $hash = (string)$stmt->fetchColumn();

    if (!$hash || !password_verify($current, $hash)) {
        $message = 'رمز فعلی صحیح نیست.';
    } elseif (strlen($new) < 6) {
        $message = 'رمز جدید باید حداقل ۶ کاراکتر باشد.';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        log_action($pdo, $user['id'], $user['id'], 'password_reset', null, 'changed');
        $message = 'رمز عبور با موفقیت تغییر یافت.';
    }
}

render_header('بازیابی/تغییر رمز عبور');
if ($message) echo '<div class="alert">' . h($message) . '</div>';
?>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <label>رمز فعلی</label>
    <input type="password" name="current_password" required>
    <label>رمز جدید</label>
    <input type="password" name="new_password" required>
    <button class="btn" type="submit">ثبت</button>
</form>
<?php render_footer(); ?>
