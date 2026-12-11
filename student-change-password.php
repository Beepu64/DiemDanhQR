<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/student-layout.php';
$user = requireRole('student');

$connection = db();
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $statement = $connection->prepare('SELECT student_number, password_hash FROM students WHERE id = ?');
    $statement->execute([$user['id']]);
    $student = $statement->fetch();

    if (!$student || ($student['password_hash'] !== null
        ? !password_verify($currentPassword, $student['password_hash'])
        : !hash_equals((string) $student['student_number'], $currentPassword))) {
        $error = 'Mật khẩu hiện tại không đúng.';
    } elseif (strlen($newPassword) < 10) {
        $error = 'Mật khẩu mới cần có ít nhất 10 ký tự.';
    } elseif (hash_equals((string) $student['student_number'], $newPassword)) {
        $error = 'Mật khẩu mới không được trùng mã sinh viên.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $update = $connection->prepare('UPDATE students SET password_hash = ?, must_change_password = 0 WHERE id = ?');
        $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), $user['id']]);
        startAppSession();
        updateCurrentUser(['must_change_password' => false]);
        $success = 'Đã đổi mật khẩu. Mật khẩu mới sẽ được dùng từ lần đăng nhập tiếp theo.';
    }
}
?>
<?php renderStudentPageStart($user, 'profile', 'Tài khoản'); ?>
    <section class="student-content-section student-password-page">
        <p class="eyebrow">Tài khoản sinh viên</p>
        <h1>Đổi mật khẩu</h1>
        <?php if (!empty($user['must_change_password'])): ?>
            <p class="password-warning">Mật khẩu hiện tại của bạn là mã sinh viên ban đầu. Bạn có thể đổi sang mật khẩu riêng tại đây.</p>
        <?php else: ?>
            <p class="muted">Sinh viên <?= html($user['username']) ?></p>
        <?php endif; ?>
        <?php if ($error !== ''): ?><p class="form-error" role="alert"><?= html($error) ?></p><?php endif; ?>
        <?php if ($success !== ''): ?><p class="notice notice-success" role="status"><?= html($success) ?></p><a class="button button-primary" href="student.php">Vào tổng quan</a><?php else: ?>
            <form method="post" class="stack-form">
                <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>">
                <?= authContextField() ?>
                <label>Mật khẩu hiện tại<input type="password" name="current_password" autocomplete="current-password" required autofocus></label>
                <label>Mật khẩu mới<input type="password" name="new_password" autocomplete="new-password" minlength="10" required></label>
                <label>Nhập lại mật khẩu mới<input type="password" name="confirm_password" autocomplete="new-password" minlength="10" required></label>
                <button class="button button-primary" type="submit">Cập nhật mật khẩu</button>
            </form>
        <?php endif; ?>
    </section>
<?php renderStudentPageEnd(); ?>