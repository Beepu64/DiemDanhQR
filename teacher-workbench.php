<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/teacher-layout.php';
$teacher = requireRole('teacher');
$connection = db();
$statement = $connection->prepare('SELECT * FROM course_sections WHERE teacher_id = ? ORDER BY academic_year DESC, semester DESC, course_name, group_code');
$statement->execute([$teacher['id']]);
$sections = $statement->fetchAll();
$selectedId = filter_input(INPUT_GET, 'section_id', FILTER_VALIDATE_INT) ?: (int) ($sections[0]['id'] ?? 0);
$selected = null;
foreach ($sections as $section) {
    if ((int) $section['id'] === $selectedId) {
        $selected = $section;
        break;
    }
}
if ($selected === null && $sections) {
    $selected = $sections[0];
}
?>
<?php renderTeacherPageStart($teacher, 'workbench', 'Sổ lớp học phần'); ?>
        <?php if (!$sections): ?>
            <section class="panel empty-state">Tài khoản chưa được phân công học phần. Vui lòng liên hệ quản trị viên.</section>
        <?php else: ?>
            <section class="panel course-toolbar">
                <label>Học phần<select id="section-select"><?php foreach ($sections as $section): ?><option value="<?= (int) $section['id'] ?>" <?= (int) $section['id'] === (int) ($selected['id'] ?? 0) ? 'selected' : '' ?>><?= html($section['course_code']) ?> · <?= html($section['course_name']) ?> · Nhóm <?= html($section['group_code']) ?> · HK<?= html($section['semester']) ?> <?= html($section['academic_year']) ?></option><?php endforeach; ?></select></label>
                <div id="section-meta" class="section-meta" data-csrf="<?= html(csrfToken()) ?>" data-section-id="<?= (int) ($selected['id'] ?? 0) ?>">
                    <?php if ($selected): ?><span><b>Mã HP</b> <?= html($selected['course_code']) ?></span><span><b>Nhóm</b> <?= html($selected['group_code']) ?></span><span><b>Tín chỉ</b> <?= (int) $selected['credits'] ?></span><span><b>Học kỳ</b> <?= html($selected['semester']) ?> · <?= html($selected['academic_year']) ?></span><span><b>Số tiết</b> <?= (int) $selected['lecture_periods'] ?>/<?= (int) $selected['practice_periods'] ?>/<?= (int) $selected['project_periods'] ?>/<?= (int) $selected['total_periods'] ?></span><?php endif; ?>
                </div>
                <div class="excel-actions">
                    <form class="excel-import-form teacher-import-form" action="import_excel.php" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>">
                        <?= authContextField() ?>
                        <input type="file" name="excel_file" accept=".xlsx" required>
                        <button class="button button-secondary" type="submit">Nhập Excel</button>
                    </form>
                    <form class="excel-export-form teacher-export-form" action="export_excel.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>">
                        <?= authContextField() ?>
                        <input id="export-section-id" type="hidden" name="section_id" value="<?= (int) ($selected['id'] ?? 0) ?>">
                        <button class="button button-secondary" type="submit">Xuất Excel</button>
                    </form>
                </div>
                <div class="qr-controls">
                    <label>Buổi điểm danh<select id="qr-session" aria-label="Chọn buổi điểm danh"></select></label>
                    <button id="create-qr" class="button button-primary" type="button" disabled>Tạo mã QR</button>
                </div>
            </section>
            <dialog id="qr-dialog" class="qr-dialog" aria-labelledby="qr-dialog-title">
                <header class="qr-dialog-header">
                    <div><p class="eyebrow">Điểm danh trực tiếp</p><h2 id="qr-dialog-title">Mã QR buổi học</h2></div>
                    <button id="close-qr" class="button button-secondary" type="button">Đóng</button>
                </header>
                <p id="qr-feedback" class="qr-feedback" role="status">Đang tạo mã QR...</p>
                <div id="attendance-qr" aria-label="Mã QR điểm danh"></div>
                <p id="qr-countdown" class="muted qr-countdown"></p>
            </dialog>
            <p class="upload-message" role="status"></p>
            <section class="roster-panel">
                <div class="roster-heading"><div><p class="eyebrow">Danh sách lớp học phần</p><h2 id="roster-title">Đang tải danh sách...</h2></div><div class="attendance-legend"><span>Có mặt: X</span><span>Muộn: M</span><span>Vắng: V</span></div></div>
                <div class="table-scroll roster-scroll"><table class="roster-table"><thead id="roster-head"></thead><tbody id="roster-body"></tbody></table></div>
            </section>
            <p id="portal-message" class="portal-message" role="status"></p>
        <?php endif; ?>
        <script src="assets/js/portal.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/portal.js') ?>"></script>
        <script>window.__PORTAL_CSRF__ = <?= json_encode(csrfToken()) ?>;</script>
        <?php if ($selected): ?><script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script><script src="assets/js/teacher.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/teacher.js') ?>"></script><?php endif; ?>
        <?php renderTeacherPageEnd(); ?>