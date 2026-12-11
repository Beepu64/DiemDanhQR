<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/teacher-layout.php';
$teacher = requireRole('teacher');
$connection = db();
$sectionQuery = $connection->prepare('SELECT cs.id, cs.course_code, cs.course_name, cs.group_code,
    cs.academic_year, cs.semester,
    (SELECT COUNT(*) FROM enrollments e WHERE e.section_id = cs.id) AS student_count
    FROM course_sections cs WHERE cs.teacher_id = ?
    ORDER BY cs.academic_year DESC, cs.semester DESC, cs.course_name, cs.group_code');
$sectionQuery->execute([$teacher['id']]);
$sections = $sectionQuery->fetchAll();
$studentCount = array_sum(array_map(static fn (array $section): int => (int) $section['student_count'], $sections));
renderTeacherPageStart($teacher, 'dashboard', 'Tổng quan');
?>
<section class="staff-welcome">
    <p class="eyebrow">Đại học Hàng hải Việt Nam</p>
    <h1>Xin chào, <?= html($teacher['full_name']) ?></h1>
    <p>Quản lý các lớp được phân công, điểm danh và kết quả học tập.</p>
</section>

<section class="staff-stat-grid teacher-stat-grid" aria-label="Thống kê giảng dạy">
    <article class="staff-stat-card"><span class="staff-stat-icon">▦</span><div><span>Lớp học phần</span><strong><?= count($sections) ?></strong></div></article>
    <article class="staff-stat-card"><span class="staff-stat-icon">♧</span><div><span>Lượt ghi danh</span><strong><?= $studentCount ?></strong></div></article>
</section>

<section class="staff-content-section">
    <div class="panel-heading"><div><p class="eyebrow">Giảng dạy</p><h2>Lớp học phần được phân công</h2></div><a class="button button-primary" href="teacher-workbench.php">Mở sổ điểm danh</a></div>
    <div class="teacher-section-grid">
        <?php foreach ($sections as $section): ?>
            <article class="teacher-section-card">
                <p class="eyebrow"><?= html($section['course_code']) ?> · <?= html($section['group_code']) ?></p>
                <h3><?= html($section['course_name']) ?></h3>
                <p>Học kỳ <?= html($section['semester']) ?> · <?= html($section['academic_year']) ?></p>
                <span><?= (int) $section['student_count'] ?> sinh viên</span>
                <a class="button button-secondary" href="teacher-workbench.php?section_id=<?= (int) $section['id'] ?>">Mở lớp học phần</a>
            </article>
        <?php endforeach; ?>
        <?php if (!$sections): ?><p class="empty-state">Bạn chưa được phân công lớp học phần. Vui lòng liên hệ quản trị viên.</p><?php endif; ?>
    </div>
</section>
<?php renderTeacherPageEnd(); ?>
