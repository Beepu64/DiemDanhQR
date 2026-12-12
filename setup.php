<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$config = appConfig();
$setupLockPath = __DIR__ . '/setup.lock';
if ($config['app_env'] === 'production' || is_file($setupLockPath)) {
    http_response_code(403);
    exit('Trang thiết lập đã bị khóa.');
}

$connection = db();
if ((int) $connection->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    header('Location: login.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $username = trim((string) ($_POST['username'] ?? ''));
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($username === '' || $fullName === '' || strlen($password) < 10) {
        $error = 'Nhập đầy đủ thông tin và mật khẩu tối thiểu 10 ký tự.';
    } else {
        $connection->beginTransaction();
        if ((int) $connection->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
            $connection->rollBack();
            header('Location: login.php');
            exit;
        }
        $statement = $connection->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, "admin")');
        $statement->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName]);
        $connection->commit();
        $lockContents = 'Setup completed at ' . gmdate('c') . PHP_EOL;
        if (file_put_contents($setupLockPath, $lockContents, LOCK_EX) === false) {
            throw new RuntimeException('Không thể tạo tệp khóa trang thiết lập.');
        }
        header('Location: login.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thiết lập quản trị viên</title>
    <link rel="stylesheet" href="assets/css/styles.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/styles.css') ?>">
</head>
<body class="auth-page">
    <main class="auth-panel">
        <p class="eyebrow">Khởi tạo hệ thống</p>
        <h1>Tạo quản trị viên</h1>
        <p class="muted">Biểu mẫu này chỉ hoạt động khi hệ thống chưa có tài khoản.</p>
        <?php if ($error !== ''): ?><p class="form-error"><?= html($error) ?></p><?php endif; ?>
        <form method="post" class="stack-form">
            <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>">
            <label>Họ và tên<input name="full_name" required></label>
            <label>Tên đăng nhập<input name="username" autocomplete="username" required></label>
            <label>Mật khẩu (ít nhất 10 ký tự)<input type="password" name="password" autocomplete="new-password" minlength="10" required></label>
            <button class="button button-primary" type="submit">Tạo tài khoản</button>
        </form>
    </main>
</body>
</html>