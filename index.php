<?php
require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';

if (auth_user()) {
    header('Location: dashboard.php');
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $fullName = trim($_POST['full_name'] ?? '');
        $nationalId = trim($_POST['national_id'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$fullName || !$nationalId || !$mobile || !$email || !$password) {
            $message = 'تمام فیلدها الزامی هستند.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE national_id = ? OR email = ?');
            $stmt->execute([$nationalId, $email]);
            if ($stmt->fetch()) {
                $message = 'کاربری با این کد ملی یا ایمیل قبلاً ثبت شده است.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO users (full_name, national_id, mobile, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, "applicant", NOW())');
                $stmt->execute([$fullName, $nationalId, $mobile, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $message = 'ثبت‌نام با موفقیت انجام شد. اکنون وارد شوید.';
            }
        }
    }

    if ($action === 'login') {
        $nationalId = trim($_POST['national_id'] ?? '');
        $password = $_POST['password'] ?? '';
        $stmt = $pdo->prepare('SELECT * FROM users WHERE national_id = ?');
        $stmt->execute([$nationalId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'full_name' => $user['full_name'],
                'role' => $user['role'],
            ];
            header('Location: dashboard.php');
            exit;
        }
        $message = 'اطلاعات ورود نادرست است.';
    }
}

render_header('ورود و ثبت‌نام');
if ($message) echo '<div class="alert">' . h($message) . '</div>';
?>
<div class="grid">
    <form method="post">
        <h3>ورود</h3>
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="login">
        <label>کد ملی</label>
        <input name="national_id" required>
        <label>رمز عبور</label>
        <input type="password" name="password" required>
        <button class="btn" type="submit">ورود</button>
    </form>

    <form method="post">
        <h3>ثبت‌نام متقاضی</h3>
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="register">
        <label>نام و نام خانوادگی</label><input name="full_name" required>
        <label>کد ملی</label><input name="national_id" required>
        <label>شماره موبایل</label><input name="mobile" required>
        <label>ایمیل</label><input type="email" name="email" required>
        <label>رمز عبور</label><input type="password" name="password" required>
        <button class="btn-secondary" type="submit">ثبت‌نام</button>
    </form>
</div>
<p class="muted">با ثبت اطلاعات، قوانین و تعهدنامه سامانه را می‌پذیرم.</p>
<?php render_footer(); ?>
