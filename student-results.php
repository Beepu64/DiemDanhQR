<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/student-layout.php';
$student = requireRole('student');
renderStudentPageStart($student, 'results', 'Kết quả học tập');
?>
<section class="student-content-section">
    <div class="student-section-heading">
        <div><p class="eyebrow">Đào tạo</p><h1>Kết quả học tập</h1><p class="muted">Điểm thành phần được cập nhật theo dữ liệu học phần.</p></div>
    </div>
    <div id="student-results-list" class="student-results-list" aria-live="polite">
        <p class="empty-state">Đang tải kết quả học tập...</p>
    </div>
</section>
<script src="assets/js/student-results.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/student-results.js') ?>"></script>
<?php renderStudentPageEnd(); ?>
