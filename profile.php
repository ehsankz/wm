<?php
require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require_login();
$user = auth_user();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = [
        'birth_date' => $_POST['birth_date'] ?? null,
        'degree' => trim($_POST['degree'] ?? ''),
        'field_of_study' => trim($_POST['field_of_study'] ?? ''),
        'university' => trim($_POST['university'] ?? ''),
        'work_experience_years' => (int)($_POST['work_experience_years'] ?? 0),
        'mobile' => trim($_POST['mobile'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'agreed_terms' => isset($_POST['agreed_terms']) ? 1 : 0,
    ];

    $stmt = $pdo->prepare('INSERT INTO profiles (user_id, birth_date, degree, field_of_study, university, work_experience_years, mobile, email, address, agreed_terms, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE birth_date=VALUES(birth_date), degree=VALUES(degree), field_of_study=VALUES(field_of_study), university=VALUES(university), work_experience_years=VALUES(work_experience_years), mobile=VALUES(mobile), email=VALUES(email), address=VALUES(address), agreed_terms=VALUES(agreed_terms), updated_at=NOW()');
    $stmt->execute([$user['id'], $data['birth_date'], $data['degree'], $data['field_of_study'], $data['university'], $data['work_experience_years'], $data['mobile'], $data['email'], $data['address'], $data['agreed_terms']]);
    $message = 'اطلاعات فردی ذخیره شد.';
}

$stmt = $pdo->prepare('SELECT * FROM profiles WHERE user_id = ?');
$stmt->execute([$user['id']]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

render_header('اطلاعات فردی');
if ($message) echo '<div class="alert">' . h($message) . '</div>';
?>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <div class="grid">
        <div><label>نام و نام خانوادگی</label><input value="<?= h($user['full_name']) ?>" disabled></div>
        <div><label>کد ملی</label><input value="<?= h((string)$pdo->query('SELECT national_id FROM users WHERE id='.(int)$user['id'])->fetchColumn()) ?>" disabled></div>
        <div><label>تاریخ تولد</label><input type="date" name="birth_date" value="<?= h($profile['birth_date'] ?? '') ?>"></div>
        <div><label>مدرک تحصیلی</label><input name="degree" value="<?= h($profile['degree'] ?? '') ?>"></div>
        <div><label>رشته تحصیلی</label><input name="field_of_study" value="<?= h($profile['field_of_study'] ?? '') ?>"></div>
        <div><label>دانشگاه</label><input name="university" value="<?= h($profile['university'] ?? '') ?>"></div>
        <div><label>سابقه کار (سال)</label><input type="number" name="work_experience_years" value="<?= h((string)($profile['work_experience_years'] ?? 0)) ?>"></div>
        <div><label>تلفن همراه</label><input name="mobile" value="<?= h($profile['mobile'] ?? '') ?>"></div>
        <div><label>ایمیل</label><input type="email" name="email" value="<?= h($profile['email'] ?? '') ?>"></div>
    </div>
    <label>آدرس</label><textarea name="address"><?= h($profile['address'] ?? '') ?></textarea>
    <label><input style="width:auto" type="checkbox" name="agreed_terms" <?= !empty($profile['agreed_terms']) ? 'checked' : '' ?>> قوانین و تعهدنامه را مطالعه و تایید می‌کنم</label>
    <button class="btn" type="submit">ذخیره</button>
</form>
<?php render_footer(); ?>
