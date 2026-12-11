<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/student-layout.php';
$student = requireRole('student');
renderStudentPageStart($student, 'attendance', 'Điểm danh QR');
?>
<section class="student-content-section student-checkin-page">
    <div class="student-section-heading">
        <div><p class="eyebrow">Điểm danh</p><h1>Quét mã QR của giảng viên</h1><p class="muted">Mã QR chỉ có hiệu lực trong thời gian ngắn. Hãy quét mã do giảng viên hiển thị trong buổi học.</p></div>
    </div>
    <div class="panel checkin-panel">
        <div class="checkin-controls">
            <button id="start-scanner" class="button button-primary" type="button">Mở camera</button>
            <div id="qr-reader" aria-label="Camera quét mã QR"></div>
            <form id="token-form" class="token-form" data-csrf="<?= html(csrfToken()) ?>">
                <label>Mã điểm danh<input id="attendance-token" autocomplete="off" maxlength="48" placeholder="Nhập mã nếu không dùng được camera"></label>
                <button class="button button-secondary" type="submit">Gửi mã</button>
            </form>
        </div>
        <p id="student-message" class="portal-message" role="status"></p>
    </div>
    <p class="student-camera-note">Camera yêu cầu quyền truy cập và kết nối HTTPS hoặc localhost. Nếu không dùng được camera, bạn có thể nhập mã điểm danh thủ công.</p>
</section>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script src="assets/js/student.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/student.js') ?>"></script>
<?php renderStudentPageEnd(); ?>
