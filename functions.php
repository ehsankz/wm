<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$config = require __DIR__ . '/config.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            die('درخواست نامعتبر است.');
        }
    }
}

function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!auth_user()) {
        header('Location: index.php');
        exit;
    }
}

function require_role(array $roles): void
{
    require_login();
    $user = auth_user();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        die('شما دسترسی لازم را ندارید.');
    }
}

function render_header(string $title): void
{
    global $config;
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($title) . '</title>';
    echo '<style>
        body{font-family:tahoma,Arial;background:#f4f6f8;margin:0;color:#1f2937}
        .container{max-width:1100px;margin:24px auto;background:#fff;padding:20px;border-radius:10px;box-shadow:0 3px 20px rgba(0,0,0,.08)}
        input,select,textarea,button{font-family:inherit;padding:8px;border:1px solid #d1d5db;border-radius:6px;width:100%;margin-top:4px}
        label{display:block;margin:10px 0 6px;font-weight:bold}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px}
        .btn{background:#0f766e;color:#fff;border:none;cursor:pointer}
        .btn-secondary{background:#1d4ed8;color:#fff}
        .btn-danger{background:#b91c1c;color:#fff}
        .nav a{margin-left:12px;text-decoration:none;color:#0f172a}
        table{width:100%;border-collapse:collapse;margin-top:16px}
        th,td{border:1px solid #e5e7eb;padding:8px;text-align:right}
        .muted{color:#6b7280;font-size:13px}
        .alert{padding:10px;border-radius:6px;background:#ecfeff;border:1px solid #a5f3fc;margin:8px 0}
    </style>';
    echo '</head><body><div class="container">';
    echo '<h2>' . h($config['app_name']) . '</h2>';
    if (auth_user()) {
        $user = auth_user();
        echo '<div class="nav"><span>کاربر: ' . h($user['full_name']) . ' (' . h($user['role']) . ')</span> | ';
        echo '<a href="dashboard.php">داشبورد</a>';
        echo '<a href="profile.php">اطلاعات فردی</a>';
        echo '<a href="indicators.php">شاخص‌ها</a>';
        echo '<a href="documents.php">مدارک</a>';
        if ($user['role'] === 'admin') {
            echo '<a href="admin.php">مدیریت</a>';
        }
        if ($user['role'] === 'reviewer' || $user['role'] === 'admin') {
            echo '<a href="reviewer.php">داوری</a>';
        }
        echo '<a href="reset_password.php">تغییر رمز</a>';
        echo '<a href="logout.php">خروج</a></div><hr>';
    }
}

function render_footer(): void
{
    echo '</div></body></html>';
}

function indicator_score_map(): array
{
    return [
        'isi_article' => 7,
        'isc_article' => 6,
        'intl_conf' => 3,
        'book' => 5,
        'book_chapter' => 2,
        'research_grant_national' => 4,
        'research_grant_intl' => 8,
        'editorial_member' => 3,
        'patent_national' => 12,
        'patent_intl' => 20,
        'knowledge_based_company' => 10,
        'tech_product' => 8,
        'tech_standard' => 5,
        'industrial_project' => 7,
        'research_center_management' => 6,
        'team_leadership' => 5,
        'scientific_council' => 4,
        'mentorship' => 3,
        'large_project_management' => 7,
        'university_teaching' => 4,
        'course_design' => 3,
        'thesis_supervision' => 4,
        'educational_content' => 2,
        'intl_collaboration' => 6,
        'foreign_scholarship' => 5,
        'intl_association' => 3,
        'exchange_program' => 4,
        'national_problem_solving' => 8,
        'applied_project' => 7,
        'strategic_technology' => 9,
        'science_policy_participation' => 5,
    ];
}

function tech_indicator_types(): array
{
    return ['patent_national','patent_intl','knowledge_based_company','tech_product','tech_standard','industrial_project'];
}

function log_action(PDO $pdo, int $actorUserId, int $targetUserId, string $actionType, ?string $oldValue, ?string $newValue): void
{
    $stmt = $pdo->prepare('INSERT INTO logs (actor_user_id, target_user_id, action_type, old_value, new_value, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
    $stmt->execute([$actorUserId, $targetUserId, $actionType, $oldValue, $newValue, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
}
