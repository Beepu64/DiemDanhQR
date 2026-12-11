<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

startAppSession();
if (!hasExplicitAuthContext()) {
    createAuthContext();
}
$connection = db();
$hasUsers = (int) $connection->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $staffStatement = $connection->prepare('SELECT id, username, password_hash, full_name, role FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
    $staffStatement->execute([$username]);
    $staff = $staffStatement->fetch();
    $user = $staff && password_verify($password, $staff['password_hash']) ? $staff : false;
    if ($user) {
        unset($user['password_hash']);
    } else {
        $studentStatement = $connection->prepare('SELECT id, student_number AS username, full_name, password_hash, must_change_password FROM students WHERE student_number = ? AND is_active = 1 LIMIT 1');
        $studentStatement->execute([$username]);
        $student = $studentStatement->fetch();
        $validStudentPassword = $student && ($student['password_hash'] !== null
            ? password_verify($password, $student['password_hash'])
            : hash_equals((string) $student['username'], $password));
        $user = $validStudentPassword ? [
            'id' => $student['id'],
            'username' => $student['username'],
            'full_name' => $student['full_name'],
            'role' => 'student',
            'must_change_password' => (int) $student['must_change_password'] === 1 || $student['password_hash'] === null,
        ] : false;
    }
    if ($user) {
        session_regenerate_id(true);
        updateCurrentUser($user);
        header('Location: ' . authContextUrl(roleHome($user['role'])));
        exit;
    }
    $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-auth-context" content="<?= html(authContextId() ?? '') ?>">
    <title>Đăng nhập | Hệ thống điểm danh học phần</title>
    <link rel="stylesheet" href="assets/css/styles.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/styles.css') ?>">
</head>
<body class="auth-page">
    <main class="auth-panel">
        <p class="eyebrow">Đại học Hàng hải Việt Nam</p>
        <h1>Đăng nhập</h1>
        <p class="muted">Hệ thống điểm danh học phần</p>
        <?php if ($error !== ''): ?><p class="form-error"><?= html($error) ?></p><?php endif; ?>
        <?php if (!$hasUsers): ?>
            <p>Chưa có tài khoản quản trị. Hãy tạo tài khoản quản trị đầu tiên.</p>
            <a class="button button-primary" href="setup.php">Thiết lập quản trị viên</a>
        <?php else: ?>
            <form method="post" class="stack-form">
                <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>">
                <?= authContextField() ?>
                <label>Tên đăng nhập<input name="username" autocomplete="username" required autofocus></label>
                <label>Mật khẩu<input type="password" name="password" autocomplete="current-password" required></label>
                <button class="button button-primary" type="submit">Đăng nhập</button>
            </form>
        <?php endif; ?>
    </main>
    <script src="assets/js/session-context.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/session-context.js') ?>"></script>
</body>
</html>