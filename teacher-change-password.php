<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/teacher-layout.php';
$teacher = requireRole('teacher');
$connection = db();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $passwordQuery = $connection->prepare('SELECT password_hash FROM users WHERE id = ? AND role = "teacher"');
    $passwordQuery->execute([$teacher['id']]);
    $passwordHash = $passwordQuery->fetchColumn();

    if ($passwordHash === false || !password_verify($currentPassword, (string) $passwordHash)) {
        $error = 'Mật khẩu hiện tại không đúng.';
    } elseif (strlen($newPassword) < 10) {
        $error = 'Mật khẩu mới cần có ít nhất 10 ký tự.';
    } elseif ($newPassword === $currentPassword) {
        $error = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $update = $connection->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND role = "teacher"');
        $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), $teacher['id']]);
        $success = 'Đã đổi mật khẩu giảng viên.';
    }
}

renderTeacherPageStart($teacher, 'profile', 'Đổi mật khẩu');
?>
<section class="panel staff-password-panel">
    <p class="eyebrow">Tài khoản giảng viên</p>
    <h1>Đổi mật khẩu</h1>
    <p class="muted">Mật khẩu mới cần có ít nhất 10 ký tự.</p>
    <?php if ($error !== ''): ?><p class="form-error" role="alert"><?= html($error) ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p class="notice notice-success" role="status"><?= html($success) ?></p><?php endif; ?>
    <form method="post" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?>
        <label>Mật khẩu hiện tại<input type="password" name="current_password" autocomplete="current-password" required autofocus></label>
        <label>Mật khẩu mới<input type="password" name="new_password" autocomplete="new-password" minlength="10" required></label>
        <label>Nhập lại mật khẩu mới<input type="password" name="confirm_password" autocomplete="new-password" minlength="10" required></label>
        <button class="button button-primary" type="submit">Cập nhật mật khẩu</button>
    </form>
</section>
<?php renderTeacherPageEnd(); ?>
