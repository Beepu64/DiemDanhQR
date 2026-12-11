<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin-layout.php';
$admin = requireRole('admin');
$connection = db();
$error = '';
$noticeKey = 'admin_teachers_notice_' . (authContextId() ?? '');
$success = (string) ($_SESSION[$noticeKey] ?? '');
unset($_SESSION[$noticeKey]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    try {
        $action = (string) ($_POST['action'] ?? '');
        $teacherId = filter_var($_POST['teacher_id'] ?? null, FILTER_VALIDATE_INT);
        if ($action === 'create_teacher') {
            $username = trim((string) ($_POST['username'] ?? ''));
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            if ($username === '' || $fullName === '' || strlen($password) < 10) {
                throw new RuntimeException('Nhập tên đăng nhập, họ tên và mật khẩu ít nhất 10 ký tự.');
            }
            $create = $connection->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)');
            $create->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, 'teacher']);
            $_SESSION[$noticeKey] = 'Đã tạo tài khoản giảng viên.';
            header('Location: ' . authContextUrl('admin-teachers.php'));
            exit;
        } elseif ($action === 'update_teacher') {
            if (!$teacherId || $teacherId < 1) {
                throw new RuntimeException('Tài khoản giảng viên không hợp lệ.');
            }
            $username = trim((string) ($_POST['username'] ?? ''));
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            if ($username === '' || $fullName === '') {
                throw new RuntimeException('Tên đăng nhập và họ tên không được để trống.');
            }
            $update = $connection->prepare('UPDATE users SET username = ?, full_name = ? WHERE id = ? AND role = "teacher"');
            $update->execute([$username, $fullName, $teacherId]);
            if ($update->rowCount() === 0) {
                $check = $connection->prepare('SELECT 1 FROM users WHERE id = ? AND role = "teacher"');
                $check->execute([$teacherId]);
                if (!$check->fetchColumn()) {
                    throw new RuntimeException('Không tìm thấy tài khoản giảng viên.');
                }
            }
            $success = 'Đã cập nhật tài khoản giảng viên.';
        } elseif ($action === 'reset_teacher_password') {
            if (!$teacherId || $teacherId < 1) {
                throw new RuntimeException('Tài khoản giảng viên không hợp lệ.');
            }
            $password = (string) ($_POST['password'] ?? '');
            if (strlen($password) < 10) {
                throw new RuntimeException('Mật khẩu mới cần có ít nhất 10 ký tự.');
            }
            $reset = $connection->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND role = "teacher"');
            $reset->execute([password_hash($password, PASSWORD_DEFAULT), $teacherId]);
            if ($reset->rowCount() !== 1) {
                throw new RuntimeException('Không tìm thấy tài khoản giảng viên.');
            }
            $success = 'Đã đặt lại mật khẩu giảng viên.';
        } elseif ($action === 'toggle_teacher') {
            if (!$teacherId || $teacherId < 1) {
                throw new RuntimeException('Tài khoản giảng viên không hợp lệ.');
            }
            $active = (int) ($_POST['is_active'] ?? 0) === 1 ? 0 : 1;
            $toggle = $connection->prepare('UPDATE users SET is_active = ? WHERE id = ? AND role = "teacher"');
            $toggle->execute([$active, $teacherId]);
            if ($toggle->rowCount() !== 1) {
                throw new RuntimeException('Không tìm thấy tài khoản giảng viên.');
            }
            $success = $active ? 'Đã mở khóa tài khoản giảng viên.' : 'Đã khóa tài khoản giảng viên.';
        } elseif ($action === 'delete_teacher') {
            if (!$teacherId || $teacherId < 1) {
                throw new RuntimeException('Tài khoản giảng viên không hợp lệ.');
            }
            $delete = $connection->prepare('DELETE FROM users WHERE id = ? AND role = "teacher"');
            $delete->execute([$teacherId]);
            if ($delete->rowCount() !== 1) {
                throw new RuntimeException('Không tìm thấy tài khoản giảng viên.');
            }
            $_SESSION[$noticeKey] = 'Đã xóa tài khoản giảng viên. Các lớp học phần liên quan đã được bỏ phân công.';
            header('Location: ' . authContextUrl('admin-teachers.php'));
            exit;
        } else {
            throw new RuntimeException('Không nhận được thao tác hợp lệ. Hãy tải lại trang rồi thử lại.');
        }
    } catch (Throwable $exception) {
        $isDuplicate = $exception instanceof PDOException
            && (int) ($exception->errorInfo[1] ?? 0) === 1062;
        $error = $isDuplicate
            ? 'Tên đăng nhập đã được sử dụng.'
            : $exception->getMessage();
    }
}

$teachers = $connection->query('SELECT u.id, u.username, u.full_name, u.is_active,
    COUNT(cs.id) AS section_count
    FROM users u LEFT JOIN course_sections cs ON cs.teacher_id = u.id
    WHERE u.role = "teacher"
    GROUP BY u.id, u.username, u.full_name, u.is_active
    ORDER BY u.full_name, u.username')->fetchAll();
renderAdminPageStart($admin, 'teachers', 'Tài khoản giảng viên');
?>
<?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?= html($error) ?></p><?php endif; ?>
<?php if ($success !== ''): ?><p class="notice notice-success" role="status"><?= html($success) ?></p><?php endif; ?>

<section class="panel staff-form-panel">
    <div class="panel-heading"><div><p class="eyebrow">Tài khoản</p><h2>Tạo giảng viên</h2></div></div>
    <form method="post" action="admin-teachers.php" class="form-grid staff-create-form">
        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="create_teacher">
        <label>Họ và tên<input name="full_name" required></label>
        <label>Tên đăng nhập<input name="username" required></label>
        <label>Mật khẩu tạm (ít nhất 10 ký tự)<input type="password" name="password" minlength="10" required></label>
        <button class="button button-primary" type="submit">Tạo tài khoản</button>
    </form>
</section>

<section class="panel data-panel staff-list-panel">
    <div class="panel-heading staff-list-heading">
        <div><p class="eyebrow">Phân quyền</p><h2>Danh sách giảng viên</h2></div>
        <label class="staff-account-search">Tìm giảng viên<input type="search" data-account-search placeholder="Họ tên hoặc tên đăng nhập" autocomplete="off"></label>
        <span class="count-label" data-account-count>Hiển thị <?= count($teachers) ?>/<?= count($teachers) ?> tài khoản</span>
    </div>
    <div class="staff-account-list">
        <?php foreach ($teachers as $teacher): ?>
            <article class="staff-account-card" data-account-card data-search="<?= html($teacher['full_name'] . ' ' . $teacher['username']) ?>">
                <form method="post" class="staff-account-edit">
                    <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="update_teacher"><input type="hidden" name="teacher_id" value="<?= (int) $teacher['id'] ?>">
                    <label>Họ và tên<input name="full_name" value="<?= html($teacher['full_name']) ?>" required></label>
                    <label>Tên đăng nhập<input name="username" value="<?= html($teacher['username']) ?>" required></label>
                    <span class="staff-account-meta"><?= (int) $teacher['section_count'] ?> lớp được phân công · <?= (int) $teacher['is_active'] === 1 ? 'Đang hoạt động' : 'Đã khóa' ?></span>
                    <button class="button button-secondary" type="submit">Lưu thông tin</button>
                </form>
                <div class="staff-account-actions">
                    <form method="post" class="staff-inline-action">
                        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="reset_teacher_password"><input type="hidden" name="teacher_id" value="<?= (int) $teacher['id'] ?>">
                        <label>Mật khẩu mới<input type="password" name="password" minlength="10" placeholder="Tối thiểu 10 ký tự" required></label>
                        <button class="button button-secondary" type="submit">Đặt lại mật khẩu</button>
                    </form>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="toggle_teacher"><input type="hidden" name="teacher_id" value="<?= (int) $teacher['id'] ?>"><input type="hidden" name="is_active" value="<?= (int) $teacher['is_active'] ?>">
                        <button class="button <?= (int) $teacher['is_active'] === 1 ? 'button-danger' : 'button-secondary' ?>" type="submit"><?= (int) $teacher['is_active'] === 1 ? 'Khóa tài khoản' : 'Mở khóa' ?></button>
                    </form>
                    <form method="post" onsubmit="return confirm('Xóa tài khoản giảng viên này? Các lớp học phần đang phân công sẽ chuyển thành chưa phân công. Không thể hoàn tác.')">
                        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="delete_teacher"><input type="hidden" name="teacher_id" value="<?= (int) $teacher['id'] ?>">
                        <button class="button button-danger" type="submit">Xóa tài khoản</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$teachers): ?><p class="empty-state">Chưa có tài khoản giảng viên.</p><?php endif; ?>
        <p class="empty-state" data-account-no-results hidden>Không tìm thấy giảng viên phù hợp.</p>
    </div>
</section>
<script src="assets/js/staff-account-search.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/staff-account-search.js') ?>"></script>
<?php renderAdminPageEnd(); ?>
