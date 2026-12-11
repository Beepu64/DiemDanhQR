<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin-layout.php';
$admin = requireRole('admin');
$connection = db();
$sectionSummary = $connection->query('SELECT COUNT(*) AS section_count, COUNT(DISTINCT course_code) AS course_count,
    COALESCE(SUM((SELECT COUNT(*) FROM enrollments e WHERE e.section_id = cs.id)), 0) AS enrollment_count
    FROM course_sections cs')->fetch();
$teacherCount = (int) $connection->query('SELECT COUNT(*) FROM users WHERE role = "teacher"')->fetchColumn();
$studentCount = (int) $connection->query('SELECT COUNT(*) FROM students')->fetchColumn();
$recentSections = $connection->query('SELECT course_code, course_name, group_code, academic_year, semester
    FROM course_sections ORDER BY created_at DESC, id DESC LIMIT 6')->fetchAll();
renderAdminPageStart($admin, 'dashboard', 'Tổng quan');
?>
<section class="staff-welcome">
    <p class="eyebrow">Đại học Hàng hải Việt Nam</p>
    <h1>Xin chào, <?= html($admin['full_name']) ?></h1>
    <p>Quản lý học phần, lớp học và tài khoản tập trung.</p>
</section>

<section class="staff-stat-grid" aria-label="Thống kê hệ thống">
    <article class="staff-stat-card"><span class="staff-stat-icon">▦</span><div><span>Môn học</span><strong><?= (int) $sectionSummary['course_count'] ?></strong></div></article>
    <article class="staff-stat-card"><span class="staff-stat-icon">▤</span><div><span>Lớp học phần</span><strong><?= (int) $sectionSummary['section_count'] ?></strong></div></article>
    <article class="staff-stat-card"><span class="staff-stat-icon">♙</span><div><span>Giảng viên</span><strong><?= $teacherCount ?></strong></div></article>
    <article class="staff-stat-card"><span class="staff-stat-icon">♧</span><div><span>Sinh viên</span><strong><?= $studentCount ?></strong></div></article>
</section>

<section class="staff-dashboard-grid">
    <a class="staff-dashboard-card" href="admin-sections.php"><span class="staff-dashboard-icon">▦</span><span><strong>Học phần và lớp</strong><small>Tạo môn học, mở nhiều nhóm lớp và phân công giảng viên</small></span><span class="staff-card-arrow">→</span></a>
    <a class="staff-dashboard-card" href="admin-teachers.php"><span class="staff-dashboard-icon">♙</span><span><strong>Tài khoản giảng viên</strong><small>Tạo, cập nhật, đặt lại mật khẩu và khóa tài khoản</small></span><span class="staff-card-arrow">→</span></a>
    <a class="staff-dashboard-card" href="admin-students.php"><span class="staff-dashboard-icon">♧</span><span><strong>Tài khoản sinh viên</strong><small>Quản lý tài khoản và ghi danh vào lớp học phần</small></span><span class="staff-card-arrow">→</span></a>
</section>

<section class="panel staff-recent-panel">
    <div class="panel-heading"><div><p class="eyebrow">Mới cập nhật</p><h2>Lớp học phần gần đây</h2></div><a class="button button-secondary" href="admin-sections.php">Quản lý lớp</a></div>
    <div class="table-scroll"><table class="data-table staff-table"><thead><tr><th>Mã HP</th><th>Tên học phần</th><th>Lớp/nhóm</th><th>Học kỳ</th><th>Năm học</th></tr></thead><tbody>
        <?php foreach ($recentSections as $section): ?><tr><td><strong><?= html($section['course_code']) ?></strong></td><td><?= html($section['course_name']) ?></td><td><?= html($section['group_code']) ?></td><td><?= html($section['semester']) ?></td><td><?= html($section['academic_year']) ?></td></tr><?php endforeach; ?>
        <?php if (!$recentSections): ?><tr><td colspan="5" class="empty-state">Chưa có lớp học phần.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
<?php renderAdminPageEnd(); ?>
