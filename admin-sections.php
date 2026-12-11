<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin-layout.php';
$admin = requireRole('admin');
$connection = db();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf($_POST['csrf_token'] ?? null);
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'create_section') {
            $courseCode = trim((string) ($_POST['course_code'] ?? ''));
            $courseName = trim((string) ($_POST['course_name'] ?? ''));
            $groupCode = trim((string) ($_POST['group_code'] ?? ''));
            $academicYear = trim((string) ($_POST['academic_year'] ?? ''));
            $semester = filter_var($_POST['semester'] ?? null, FILTER_VALIDATE_INT);
            $teacherId = filter_var($_POST['teacher_id'] ?? null, FILTER_VALIDATE_INT);
            if ($courseCode === '' || $courseName === '' || $groupCode === '' || $academicYear === '' || !$semester || $semester < 1 || $semester > 3) {
                throw new RuntimeException('Kiểm tra lại mã học phần, tên học phần, nhóm, năm học và học kỳ.');
            }
            $connection->beginTransaction();
            $statement = $connection->prepare('INSERT INTO course_sections
                (course_code, course_name, group_code, credits, course_type, program_name, academic_year, semester,
                 lecture_periods, practice_periods, project_periods, total_periods, teacher_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $lecture = max(0, (int) ($_POST['lecture_periods'] ?? 0));
            $practice = max(0, (int) ($_POST['practice_periods'] ?? 0));
            $project = max(0, (int) ($_POST['project_periods'] ?? 0));
            $statement->execute([
                $courseCode,
                $courseName,
                $groupCode,
                max(0, (int) ($_POST['credits'] ?? 0)),
                trim((string) ($_POST['course_type'] ?? '')) ?: null,
                trim((string) ($_POST['program_name'] ?? '')) ?: null,
                $academicYear,
                $semester,
                $lecture,
                $practice,
                $project,
                $lecture + $practice + $project,
                $teacherId ?: null,
            ]);
            $sectionId = (int) $connection->lastInsertId();
            $sessionInsert = $connection->prepare('INSERT INTO course_sessions (section_id, session_number) VALUES (?, ?)');
            for ($sessionNumber = 1; $sessionNumber <= 15; $sessionNumber++) {
                $sessionInsert->execute([$sectionId, $sessionNumber]);
            }
            $connection->commit();
            $success = 'Đã tạo lớp học phần và 15 buổi học. Có thể dùng lại mã HP để mở lớp/nhóm khác.';
        } elseif ($action === 'assign_teacher') {
            $sectionId = (int) ($_POST['section_id'] ?? 0);
            $teacherId = filter_var($_POST['teacher_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$sectionId) {
                throw new RuntimeException('Học phần không hợp lệ.');
            }
            if ($teacherId) {
                $teacherCheck = $connection->prepare('SELECT 1 FROM users WHERE id = ? AND role = "teacher" AND is_active = 1');
                $teacherCheck->execute([$teacherId]);
                if (!$teacherCheck->fetchColumn()) {
                    throw new RuntimeException('Giảng viên được chọn không hợp lệ.');
                }
            }
            $assign = $connection->prepare('UPDATE course_sections SET teacher_id = ? WHERE id = ?');
            $assign->execute([$teacherId ?: null, $sectionId]);
            $success = 'Đã cập nhật phân công giảng viên.';
        } elseif ($action === 'delete_section') {
            $sectionId = filter_var($_POST['section_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$sectionId || $sectionId < 1) {
                throw new RuntimeException('Học phần không hợp lệ.');
            }
            $connection->beginTransaction();
            foreach ([
                'DELETE FROM attendance_records WHERE section_id = ?',
                'DELETE FROM grade_records WHERE section_id = ?',
                'DELETE FROM attendance_qr_tokens WHERE section_id = ?',
                'DELETE FROM course_sessions WHERE section_id = ?',
                'DELETE FROM enrollments WHERE section_id = ?',
            ] as $query) {
                $deleteRelated = $connection->prepare($query);
                $deleteRelated->execute([$sectionId]);
            }
            $delete = $connection->prepare('DELETE FROM course_sections WHERE id = ?');
            $delete->execute([$sectionId]);
            if ($delete->rowCount() !== 1) {
                throw new RuntimeException('Học phần không tồn tại hoặc đã được xóa.');
            }
            $connection->commit();
            $success = 'Đã xóa học phần và toàn bộ dữ liệu liên quan.';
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
            ? 'Mã học phần/nhóm/năm học/học kỳ đã tồn tại.'
            : $exception->getMessage();
    }
}

$teachers = $connection->query('SELECT id, full_name, username FROM users WHERE role = "teacher" AND is_active = 1 ORDER BY full_name')->fetchAll();
$sections = $connection->query('SELECT cs.*, u.full_name AS teacher_name,
    (SELECT COUNT(*) FROM enrollments e WHERE e.section_id = cs.id) AS student_count
    FROM course_sections cs LEFT JOIN users u ON u.id = cs.teacher_id
    ORDER BY cs.academic_year DESC, cs.semester DESC, cs.course_name, cs.group_code')->fetchAll();
$rosterSectionId = filter_input(INPUT_GET, 'roster_section_id', FILTER_VALIDATE_INT) ?: 0;
$rosterSection = null;
$rosterStudents = [];
foreach ($sections as $section) {
    if ((int) $section['id'] === $rosterSectionId) {
        $rosterSection = $section;
        break;
    }
}
if ($rosterSection) {
    $rosterQuery = $connection->prepare('SELECT s.student_number, s.full_name, s.administrative_class
        FROM enrollments e JOIN students s ON s.id = e.student_id
        WHERE e.section_id = ? ORDER BY s.student_number');
    $rosterQuery->execute([$rosterSectionId]);
    $rosterStudents = $rosterQuery->fetchAll();
}
?>
<?php renderAdminPageStart($admin, 'sections', 'Học phần và lớp'); ?>
        <?php if ($error !== ''): ?><p class="notice notice-error"><?= html($error) ?></p><?php endif; ?>
        <?php if ($success !== ''): ?><p class="notice notice-success"><?= html($success) ?></p><?php endif; ?>

        <section class="staff-content-grid">
            <section class="panel staff-form-panel">
                <div class="panel-heading"><div><p class="eyebrow">Học phần</p><h2>Tạo lớp học phần</h2></div></div>
                <p class="muted">Mỗi nhóm (ví dụ N01, N02) là một lớp riêng. Dùng cùng mã HP để tạo thêm lớp thuộc cùng môn.</p>
                <form method="post" class="form-grid">
                    <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="create_section">
                    <label>Mã HP / mã môn<input name="course_code" placeholder="17509H" required></label>
                    <label>Tên học phần<input name="course_name" placeholder="Thiết kế và quản trị mạng" required></label>
                    <label>Lớp / nhóm<input name="group_code" placeholder="N01" required></label>
                    <label>Giảng viên<select name="teacher_id"><option value="">Chưa phân công</option><?php foreach ($teachers as $teacher): ?><option value="<?= (int) $teacher['id'] ?>"><?= html($teacher['full_name']) ?> (<?= html($teacher['username']) ?>)</option><?php endforeach; ?></select></label>
                    <label>Năm học<input name="academic_year" value="2026-2027" required></label>
                    <label>Học kỳ<select name="semester"><option value="1">I</option><option value="2">II</option><option value="3">Hè</option></select></label>
                    <label>Số tín chỉ<input type="number" name="credits" min="0" max="30" value="3"></label>
                    <label>Loại HP<input name="course_type" placeholder="Bắt buộc/Tự chọn"></label>
                    <label>LT<input type="number" name="lecture_periods" min="0" value="0"></label>
                    <label>TH<input type="number" name="practice_periods" min="0" value="0"></label>
                    <label>BTL/TKMH<input type="number" name="project_periods" min="0" value="0"></label>
                    <label>Hệ đào tạo<input name="program_name" placeholder="Đại học"></label>
                    <button class="button button-primary span-two" type="submit">Tạo lớp học phần</button>
                </form>
            </section>
        </section>

        <section class="panel import-panel">
            <div><p class="eyebrow">Danh sách sinh viên</p><h2>Nhập sổ học phần Excel</h2><p class="muted">Nhận mẫu có metadata ở đầu trang và danh sách sinh viên từ hàng tiêu đề.</p></div>
            <form class="excel-import-form" action="import_excel.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?>
                <label>Giảng viên<select name="teacher_id"><option value="">Chưa phân công</option><?php foreach ($teachers as $teacher): ?><option value="<?= (int) $teacher['id'] ?>"><?= html($teacher['full_name']) ?></option><?php endforeach; ?></select></label>
                <input type="file" name="excel_file" accept=".xlsx" required>
                <button class="button button-secondary" type="submit">Nhập Excel</button>
            </form>
            <p class="upload-message" role="status"></p>
        </section>

        <section class="panel data-panel">
            <div class="panel-heading"><div><p class="eyebrow">Phân công và sĩ số</p><h2>Danh sách lớp học phần</h2></div><span class="count-label"><?= count($sections) ?> lớp · <?= count(array_unique(array_column($sections, 'course_code'))) ?> môn</span></div>
            <div class="table-scroll"><table class="data-table"><thead><tr><th>Mã HP</th><th>Tên học phần</th><th>Lớp/nhóm</th><th>Học kỳ</th><th>Năm học</th><th>Giảng viên</th><th>Sĩ số</th><th>Số tiết LT/TH/BTL</th><th>Sinh viên</th><th>Thao tác</th></tr></thead><tbody>
                <?php foreach ($sections as $section): ?><tr><td><strong><?= html($section['course_code']) ?></strong></td><td><?= html($section['course_name']) ?></td><td><?= html($section['group_code']) ?></td><td><?= html($section['semester']) ?></td><td><?= html($section['academic_year']) ?></td><td><?= html($section['teacher_name'] ?: 'Chưa phân công') ?></td><td><?= (int) $section['student_count'] ?></td><td><?= (int) $section['lecture_periods'] ?>/<?= (int) $section['practice_periods'] ?>/<?= (int) $section['project_periods'] ?></td><td class="roster-action"><a class="button button-secondary roster-action-link" href="<?= (int) $section['id'] === $rosterSectionId ? 'admin-sections.php' : 'admin-sections.php?roster_section_id=' . (int) $section['id'] ?>"><?= (int) $section['id'] === $rosterSectionId ? 'Thu danh sách' : 'Xem danh sách' ?></a></td><td><div class="course-actions"><form method="post" class="inline-form assign-teacher-form"><input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="assign_teacher"><input type="hidden" name="section_id" value="<?= (int) $section['id'] ?>"><select name="teacher_id"><option value="">Chưa phân công</option><?php foreach ($teachers as $teacher): ?><option value="<?= (int) $teacher['id'] ?>" <?= (int) $section['teacher_id'] === (int) $teacher['id'] ? 'selected' : '' ?>><?= html($teacher['full_name']) ?> (<?= html($teacher['username']) ?>)</option><?php endforeach; ?></select><button class="button button-secondary" type="submit">Lưu</button></form><form method="post" action="admin-sections.php" class="delete-section-form" onsubmit="return confirm('Bạn có chắc muốn xóa lớp học phần này? Danh sách sinh viên, điểm, điểm danh và lịch học liên quan cũng sẽ bị xóa.')"><input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><input type="hidden" name="action" value="delete_section"><input type="hidden" name="section_id" value="<?= (int) $section['id'] ?>"><button class="button button-danger" type="submit">Xóa</button></form></div></td></tr><?php endforeach; ?>
                <?php if (!$sections): ?><tr><td colspan="10" class="empty-state">Chưa có học phần.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>

        <?php if ($rosterSection): ?>
        <section class="panel data-panel">
            <div class="panel-heading"><div><p class="eyebrow">Danh sách sinh viên · <?= html($rosterSection['course_code']) ?> · Nhóm <?= html($rosterSection['group_code']) ?></p><h2><?= html($rosterSection['course_name']) ?></h2></div><span class="count-label"><?= count($rosterStudents) ?> sinh viên</span></div>
            <div class="table-scroll"><table class="data-table"><thead><tr><th>Mã sinh viên</th><th>Họ và tên</th><th>Lớp hành chính</th></tr></thead><tbody>
                <?php foreach ($rosterStudents as $rosterStudent): ?><tr><td><strong><?= html($rosterStudent['student_number']) ?></strong></td><td><?= html($rosterStudent['full_name']) ?></td><td><?= html($rosterStudent['administrative_class'] ?: '—') ?></td></tr><?php endforeach; ?>
                <?php if (!$rosterStudents): ?><tr><td colspan="3" class="empty-state">Học phần chưa có sinh viên ghi danh.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>
        <?php endif; ?>

        <script src="assets/js/portal.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/portal.js') ?>"></script>
        <?php renderAdminPageEnd(); ?>