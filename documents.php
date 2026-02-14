<?php
require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require_login();
$user = auth_user();
$message = '';

if (!is_dir($config['upload_dir'])) {
    mkdir($config['upload_dir'], 0775, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    verify_csrf();
    if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $message = 'خطا در آپلود فایل.';
    } elseif ($_FILES['file']['size'] > $config['max_upload_size']) {
        $message = 'حجم فایل بیش از حد مجاز است.';
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES['file']['tmp_name']);
        if (!in_array($mime, $config['allowed_mime'], true)) {
            $message = 'نوع فایل مجاز نیست.';
        } else {
            $ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
            $safe = bin2hex(random_bytes(12)) . '.' . strtolower($ext);
            $target = $config['upload_dir'] . '/' . $safe;
            if (move_uploaded_file($_FILES['file']['tmp_name'], $target)) {
                $stmt = $pdo->prepare('INSERT INTO documents (user_id, indicator_id, title, document_type, related_indicator, file_path, file_mime, file_size, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
                $stmt->execute([
                    $user['id'],
                    !empty($_POST['indicator_id']) ? (int)$_POST['indicator_id'] : null,
                    trim($_POST['title'] ?? ''),
                    trim($_POST['document_type'] ?? ''),
                    trim($_POST['related_indicator'] ?? ''),
                    'uploads/' . $safe,
                    $mime,
                    (int)$_FILES['file']['size']
                ]);
                $message = 'مدرک با موفقیت بارگذاری شد.';
            } else {
                $message = 'ذخیره فایل ناموفق بود.';
            }
        }
    }
}

$indicators = $pdo->prepare('SELECT id, title FROM indicators WHERE user_id = ? ORDER BY id DESC');
$indicators->execute([$user['id']]);
$indicatorList = $indicators->fetchAll(PDO::FETCH_ASSOC);

$docs = $pdo->prepare('SELECT * FROM documents WHERE user_id = ? ORDER BY id DESC');
$docs->execute([$user['id']]);
$documents = $docs->fetchAll(PDO::FETCH_ASSOC);

render_header('بارگذاری مدارک');
if ($message) echo '<div class="alert">' . h($message) . '</div>';
?>
<form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <div class="grid">
        <div><label>عنوان</label><input name="title" required></div>
        <div><label>نوع مدرک</label><input name="document_type" placeholder="رزومه، مقاله، اختراع ..." required></div>
        <div><label>مرتبط با شاخص</label><input name="related_indicator"></div>
        <div><label>انتخاب شاخص ثبت‌شده</label>
            <select name="indicator_id">
                <option value="">بدون شاخص</option>
                <?php foreach ($indicatorList as $it): ?>
                <option value="<?= h((string)$it['id']) ?>"><?= h($it['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label>فایل (PDF/JPG/PNG)</label><input type="file" name="file" required></div>
    </div>
    <button class="btn" type="submit">بارگذاری</button>
</form>

<table>
    <tr><th>عنوان</th><th>نوع</th><th>شاخص مرتبط</th><th>فایل</th><th>زمان</th></tr>
    <?php foreach ($documents as $d): ?>
    <tr>
        <td><?= h($d['title']) ?></td><td><?= h($d['document_type']) ?></td><td><?= h($d['related_indicator']) ?></td>
        <td><a target="_blank" href="<?= h($d['file_path']) ?>">مشاهده</a></td>
        <td><?= h($d['uploaded_at']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php render_footer(); ?>
