<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/student-layout.php';
$student = requireRole('student');
renderStudentPageStart($student, 'courses', 'Lịch học');
?>
<section class="student-content-section">
    <div class="student-section-heading">
        <div><p class="eyebrow">Thời khóa biểu</p><h1>Học phần của tôi</h1><p class="muted">Lịch học và trạng thái điểm danh theo từng buổi.</p></div>
    </div>
    <div id="student-course-list" class="student-course-list" data-csrf="<?= html(csrfToken()) ?>">
        <p class="empty-state">Đang tải học phần...</p>
    </div>
</section>
<script src="assets/js/student.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/student.js') ?>"></script>
<?php renderStudentPageEnd(); ?>
