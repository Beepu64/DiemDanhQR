<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/student-layout.php';
$student = requireRole('student');
renderStudentPageStart($student, 'dashboard', 'Tổng quan');
?>
<section class="student-welcome">
    <p class="eyebrow">Đại học Hàng hải Việt Nam</p>
    <h1>Xin chào, <?= html($student['full_name']) ?></h1>
    <p>Theo dõi lịch học, điểm danh và kết quả học tập của bạn tại đây.</p>
</section>

<section class="student-dashboard-grid" aria-label="Chức năng sinh viên">
    <a class="student-dashboard-card student-card-courses" href="student-courses.php">
        <span class="student-card-icon" aria-hidden="true">▦</span>
        <span><strong>Lịch học</strong><small>Xem học phần và lịch các buổi học</small></span>
        <span class="student-card-arrow" aria-hidden="true">→</span>
    </a>
    <a class="student-dashboard-card student-card-attendance" href="student-attendance.php">
        <span class="student-card-icon" aria-hidden="true">◉</span>
        <span><strong>Điểm danh QR</strong><small>Quét mã hoặc nhập mã điểm danh</small></span>
        <span class="student-card-arrow" aria-hidden="true">→</span>
    </a>
    <a class="student-dashboard-card student-card-results" href="student-results.php">
        <span class="student-card-icon" aria-hidden="true">▤</span>
        <span><strong>Kết quả học tập</strong><small>Xem điểm thành phần theo học phần</small></span>
        <span class="student-card-arrow" aria-hidden="true">→</span>
    </a>
</section>

<section class="student-dashboard-note">
    <div class="student-dashboard-note-icon" aria-hidden="true">i</div>
    <div><h2>Thông tin tài khoản</h2><p>Mã sinh viên <strong><?= html($student['username']) ?></strong>. Bạn có thể đổi mật khẩu trong phần thông tin tài khoản ở thanh điều hướng.</p></div>
    <a class="button button-secondary" href="student-change-password.php">Đổi mật khẩu</a>
</section>
<?php renderStudentPageEnd(); ?>
