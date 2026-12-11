<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin-layout.php';
$admin = requireRole('admin');
$connection = db();
$error = '';
$noticeKey = 'admin_students_notice_' . (authContextId() ?? '');
$success = (string) ($_SESSION[$noticeKey] ?? '');
unset($_SESSION[$noticeKey]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    try {
        $action = (string) ($_POST['action'] ?? '');
        $studentId = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
        if ($action === 'create_student') {
            $studentNumber = trim((string) ($_POST['student_number'] ?? ''));
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $studentClass = trim((string) ($_POST['administrative_class'] ?? ''));
            if ($studentNumber === '' || $fullName === '') {
                throw new RuntimeException('Mã sinh viên và họ tên không được để trống.');
            }
            $connection->beginTransaction();
            $create = $connection->prepare('INSERT INTO students
                (student_number, full_name, administrative_class, password_hash, must_change_password)
                VALUES (?, ?, ?, ?, 1)');
            $create->execute([$studentNumber, $fullName, $studentClass ?: null, password_hash($studentNumber, PASSWORD_DEFAULT)]);
            $studentId = (int) $connection->lastInsertId();
            $sectionId = filter_var($_POST['section_id'] ?? null, FILTER_VALIDATE_INT);
            if ($sectionId) {
                $enroll = $connection->prepare('INSERT INTO enrollments (section_id, student_id) VALUES (?, ?)');
                $enroll->execute([$sectionId, $studentId]);
            }
            $connection->commit();
            $success = 'Đã tạo tài khoản sinh viên. Tên đăng nhập và mật khẩu ban đầu là mã sinh viên.';
        } elseif ($action === 'update_student') {
            if (!$studentId || $studentId < 1) {
                throw new RuntimeException('Tài khoản sinh viên không hợp lệ.');
            }
            $studentNumber = trim((string) ($_POST['student_number'] ?? ''));
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $studentClass = trim((string) ($_POST['administrative_class'] ?? ''));
            if ($studentNumber === '' || $fullName === '') {
                throw new RuntimeException('Mã sinh viên và họ tên không được để trống.');
            }
            $update = $connection->prepare('UPDATE students SET student_number = ?, full_name = ?, administrative_class = ? WHERE id = ?');
            $update->execute([$studentNumber, $fullName, $studentClass ?: null, $studentId]);
            if ($update->rowCount() === 0) {
                $check = $connection->prepare('SELECT 1 FROM students WHERE id = ?');
                $check->execute([$studentId]);
                if (!$check->fetchColumn()) {
                    throw new RuntimeException('Không tìm thấy tài khoản sinh viên.');
                }
            }
            $success = 'Đã cập nhật thông tin sinh viên. Mật khẩu hiện tại không bị thay đổi.';
        } elseif ($action === 'reset_student_password') {
            if (!$studentId || $studentId < 1) {
                throw new RuntimeException('Tài khoản sinh viên không hợp lệ.');
            }
            $reset = $connection->prepare('UPDATE students SET password_hash = ?, must_change_password = 1 WHERE id = ?');
            $studentNumberQuery = $connection->prepare('SELECT student_number FROM students WHERE id = ?');
            $studentNumberQuery->execute([$studentId]);
            $studentNumber = $studentNumberQuery->fetchColumn();
            if ($studentNumber === false) {
                throw new RuntimeException('Không tìm thấy tài khoản sinh viên.');
            }
            $reset->execute([password_hash((string) $studentNumber, PASSWORD_DEFAULT), $studentId]);
            $success = 'Đã đặt lại mật khẩu về mã sinh viên. Sinh viên cần đổi mật khẩu sau khi đăng nhập.';
        } elseif ($action === 'toggle_student') {
            if (!$studentId || $studentId < 1) {
                throw new RuntimeException('Tài khoản sinh viên không hợp lệ.');
            }
            $active = (int) ($_POST['is_active'] ?? 0) === 1 ? 0 : 1;
            $toggle = $connection->prepare('UPDATE students SET is_active = ? WHERE id = ?');
            $toggle->execute([$active, $studentId]);
            if ($toggle->rowCount() !== 1) {
                throw new RuntimeException('Không tìm thấy tài khoản sinh viên.');
            }
            $success = $active ? 'Đã mở khóa tài khoản sinh viên.' : 'Đã khóa tài khoản sinh viên.';
        } elseif ($action === 'delete_student') {
            if (!$studentId || $studentId < 1) {
                throw new RuntimeException('Tài khoản sinh viên không hợp lệ.');
            }
            $delete = $connection->prepare('DELETE FROM students WHERE id = ?');
            $delete->execute([$studentId]);
            if ($delete->rowCount() !== 1) {
                throw new RuntimeException('Không tìm thấy tài khoản sinh viên.');
            }
            $_SESSION[$noticeKey] = 'Đã xóa tài khoản sinh viên cùng dữ liệu ghi danh, điểm và điểm danh liên quan.';
            header('Location: ' . authContextUrl('admin-students.php'));
            exit;
        } elseif ($action === 'enroll_student') {
            if (!$studentId || $studentId < 1) {
                throw new RuntimeException('Tài khoản sinh viên không hợp lệ.');
            }
            $sectionId = filter_var($_POST['section_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$sectionId || $sectionId < 1) {
                throw new RuntimeException('Vui lòng chọn lớp học phần.');
            }
            $enroll = $connection->prepare('INSERT IGNORE INTO enrollments (section_id, student_id) VALUES (?, ?)');
            $enroll->execute([$sectionId, $studentId]);
            $success = $enroll->rowCount() ? 'Đã ghi danh sinh viên vào lớp học phần.' : 'Sinh viên đã có trong lớp học phần này.';
        } elseif ($action === 'unenroll_student') {
            if (!$studentId || $studentId < 1) {
                throw new RuntimeException('Tài khoản sinh viên không hợp lệ.');
            }
            $sectionId = filter_var($_POST['section_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$sectionId || $sectionId < 1) {
                throw new RuntimeException('Lớp học phần không hợp lệ.');
            }
            $unenroll = $connection->prepare('DELETE FROM enrollments WHERE section_id = ? AND student_id = ?');
            $unenroll->execute([$sectionId, $studentId]);
            $success = 'Đã gỡ sinh viên khỏi lớp học phần.';
        } else {
            throw new RuntimeException('Không nhận được thao tác hợp lệ. Hãy tải lại trang rồi thử lại.');
        }
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        $isDuplicate = $exception instanceof PDOException
            && (int) ($exception->errorInfo[1] ?? 0) === 1062;
        $error = $isDuplicate
            ? 'Mã sinh viên này đã tồn tại.'
            : $exception->getMessage();
    }
}

$sections = $connection->query('SELECT id, course_code, course_name, group_code, academic_year, semester
    FROM course_sections ORDER BY course_code, academic_year DESC, semester DESC, group_code')->fetchAll();
$sectionsById = [];
foreach ($sections as $section) {
    $sectionsById[(int) $section['id']] = $section;
}
$students = $connection->query('SELECT id, student_number, full_name, administrative_class, is_active
    FROM students ORDER BY student_number')->fetchAll();
$enrollmentsByStudent = [];
$enrollmentQuery = $connection->query('SELECT e.student_id, e.section_id FROM enrollments e');
foreach ($enrollmentQuery->fetchAll() as $enrollment) {
    $enrollmentsByStudent[(int) $enrollment['student_id']][] = (int) $enrollment['section_id'];
}
renderAdminPageStart($admin, 'students', 'Tài khoản sinh viên');
?>
<?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?= html($error) ?></p><?php endif; ?>
<?php if ($success !== ''): ?><p class="notice notice-success" role="status"><?= html($success) ?></p><?php endif; ?>

<section class="panel staff-form-panel">
    <div class="panel-heading"><div><p class="eyebrow">Tài khoản</p><h2>Tạo sinh viên</h2></div></div>
    <p class="muted">Tài khoản đăng nhập dùng mã sinh viên làm tên đăng nhập và mật khẩu ban đầu.</p>
    <form method="post" class="form-grid staff-create-form">
        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="create_student">
        <label>Mã sinh viên<input name="student_number" required></label>
        <label>Họ và tên<input name="full_name" required></label>
        <label>Lớp hành chính<input name="administrative_class"></label>
        <label>Ghi danh lớp học phần (không bắt buộc)<select name="section_id"><option value="">Chưa ghi danh</option><?php foreach ($sections as $section): ?><option value="<?= (int) $section['id'] ?>"><?= html($section['course_code'] . ' · ' . $section['course_name'] . ' · ' . $section['group_code'] . ' · HK' . $section['semester'] . ' ' . $section['academic_year']) ?></option><?php endforeach; ?></select></label>
        <button class="button button-primary span-two" type="submit">Tạo tài khoản sinh viên</button>
    </form>
</section>

<section class="panel data-panel staff-list-panel">
    <div class="panel-heading staff-list-heading">
        <div><p class="eyebrow">Tài khoản và ghi danh</p><h2>Danh sách sinh viên</h2></div>
        <label class="staff-account-search">Tìm sinh viên<input type="search" data-account-search placeholder="Mã SV, họ tên hoặc lớp" autocomplete="off"></label>
        <span class="count-label" data-account-count>Hiển thị <?= count($students) ?>/<?= count($students) ?> tài khoản</span>
    </div>
    <div class="staff-account-list">
        <?php foreach ($students as $student): ?>
            <article class="staff-account-card" data-account-card data-search="<?= html($student['student_number'] . ' ' . $student['full_name'] . ' ' . ($student['administrative_class'] ?? '')) ?>">
                <form method="post" class="staff-account-edit">
                    <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="update_student"><input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                    <label>Mã sinh viên<input name="student_number" value="<?= html($student['student_number']) ?>" required></label>
                    <label>Họ và tên<input name="full_name" value="<?= html($student['full_name']) ?>" required></label>
                    <label>Lớp hành chính<input name="administrative_class" value="<?= html($student['administrative_class']) ?>"></label>
                    <span class="staff-account-meta"><?= (int) $student['is_active'] === 1 ? 'Đang hoạt động' : 'Đã khóa' ?><br><?= count($enrollmentsByStudent[(int) $student['id']] ?? []) ?> lớp học phần</span>
                    <button class="button button-secondary" type="submit">Lưu thông tin</button>
                </form>
                <div class="staff-account-actions">
                    <form method="post" class="staff-reset-student-action">
                        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="reset_student_password"><input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                        <button class="button button-secondary" type="submit">Đặt lại mật khẩu về mã SV</button>
                    </form>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="toggle_student"><input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>"><input type="hidden" name="is_active" value="<?= (int) $student['is_active'] ?>">
                        <button class="button <?= (int) $student['is_active'] === 1 ? 'button-danger' : 'button-secondary' ?>" type="submit"><?= (int) $student['is_active'] === 1 ? 'Khóa tài khoản' : 'Mở khóa' ?></button>
                    </form>
                    <form method="post" onsubmit="return confirm('Xóa tài khoản sinh viên này? Sinh viên sẽ bị gỡ khỏi các lớp; điểm danh và điểm liên quan cũng sẽ bị xóa. Không thể hoàn tác.')">
                        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="delete_student"><input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                        <button class="button button-danger" type="submit">Xóa tài khoản</button>
                    </form>
                </div>
                <form method="post" class="staff-enrollment-form">
                    <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="enroll_student"><input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                    <label>Ghi danh thêm lớp
                        <select name="section_id" required><option value="">Chọn lớp học phần</option><?php foreach ($sections as $section): ?><?php if (!in_array((int) $section['id'], $enrollmentsByStudent[(int) $student['id']] ?? [], true)): ?><option value="<?= (int) $section['id'] ?>"><?= html($section['course_code'] . ' · ' . $section['group_code'] . ' · HK' . $section['semester'] . ' ' . $section['academic_year']) ?></option><?php endif; ?><?php endforeach; ?></select>
                    </label>
                    <button class="button button-tertiary" type="submit">Ghi danh</button>
                </form>
                <?php if (!empty($enrollmentsByStudent[(int) $student['id']])): ?>
                    <div class="staff-enrollment-list"><strong>Đang ghi danh:</strong>
                        <?php foreach ($enrollmentsByStudent[(int) $student['id']] as $enrolledSectionId): ?>
                            <?php $enrolledSection = $sectionsById[$enrolledSectionId] ?? null; if (!$enrolledSection) continue; ?>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="unenroll_student"><input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>"><input type="hidden" name="section_id" value="<?= $enrolledSectionId ?>">
                                <button class="button button-tertiary" type="submit">Gỡ <?= html($enrolledSection['course_code'] . ' ' . $enrolledSection['group_code']) ?></button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php if (!$students): ?><p class="empty-state">Chưa có tài khoản sinh viên.</p><?php endif; ?>
        <p class="empty-state" data-account-no-results hidden>Không tìm thấy sinh viên phù hợp.</p>
    </div>
</section>
<script src="assets/js/staff-account-search.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/staff-account-search.js') ?>"></script>
<?php renderAdminPageEnd(); ?>
