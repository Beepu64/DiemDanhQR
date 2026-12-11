<?php

declare(strict_types=1);

function renderStudentPageStart(array $student, string $activePage, string $title): void
{
    $navigation = [
        ['id' => 'dashboard', 'href' => 'student.php', 'icon' => '◆', 'label' => 'Tổng quan'],
        ['id' => 'courses', 'href' => 'student-courses.php', 'icon' => '▦', 'label' => 'Lịch học'],
        ['id' => 'attendance', 'href' => 'student-attendance.php', 'icon' => '◉', 'label' => 'Điểm danh QR'],
        ['id' => 'results', 'href' => 'student-results.php', 'icon' => '▤', 'label' => 'Kết quả học tập'],
    ];
    ?>
    <!doctype html>
    <html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="app-auth-context" content="<?= html(authContextId() ?? '') ?>">
        <title><?= html($title) ?> | Cổng sinh viên</title>
        <link rel="stylesheet" href="assets/css/styles.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/styles.css') ?>">
        <script src="assets/js/session-context.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/session-context.js') ?>"></script>
    </head>
    <body class="portal-page student-app-page">
        <div class="student-app">
            <button class="student-sidebar-overlay" type="button" aria-label="Đóng thanh điều hướng" data-sidebar-close></button>
            <aside class="student-sidebar" id="student-sidebar" aria-label="Điều hướng sinh viên">
                <a class="student-brand" href="student.php">
                    <span class="student-brand-mark" aria-hidden="true">VMU</span>
                    <span><strong>ĐẠI HỌC HÀNG HẢI</strong><small>VIỆT NAM · CỔNG SINH VIÊN</small></span>
                </a>
                <nav class="student-navigation">
                    <?php foreach ($navigation as $item): ?>
                        <a class="student-navigation-link<?= $activePage === $item['id'] ? ' is-active' : '' ?>" href="<?= html($item['href']) ?>"<?= $activePage === $item['id'] ? ' aria-current="page"' : '' ?>>
                            <span class="student-navigation-icon" aria-hidden="true"><?= html($item['icon']) ?></span>
                            <span><?= html($item['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <div class="student-sidebar-footer">
                    <a class="student-profile-link<?= $activePage === 'profile' ? ' is-active' : '' ?>" href="student-change-password.php">
                        <span class="student-profile-avatar" aria-hidden="true"><?= html(mb_strtoupper(mb_substr((string) $student['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                        <span class="student-profile-copy"><strong><?= html($student['full_name']) ?></strong><small>Mã SV <?= html($student['username']) ?></small></span>
                    </a>
                    <form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><button class="student-logout-link" type="submit">Đăng xuất</button></form>
                </div>
            </aside>
            <main class="student-main">
                <header class="student-topbar">
                    <button class="student-menu-toggle" type="button" aria-label="Mở thanh điều hướng" aria-controls="student-sidebar" aria-expanded="false" data-sidebar-open>
                        <span></span><span></span><span></span>
                    </button>
                    <div class="student-topbar-title"><span>Cổng sinh viên</span><strong><?= html($title) ?></strong></div>
                    <a class="student-topbar-account" href="student-change-password.php"><?= html($student['full_name']) ?><span>Mã SV <?= html($student['username']) ?></span></a>
                </header>
                <div class="student-page-content">
                    <?php if (!empty($student['must_change_password']) && $activePage !== 'profile'): ?>
                        <aside class="password-reminder" role="status">
                            <p>Mật khẩu hiện tại vẫn là mã sinh viên ban đầu. Hãy đổi mật khẩu để bảo vệ tài khoản.</p>
                            <a class="button button-secondary" href="student-change-password.php">Đổi mật khẩu</a>
                        </aside>
                    <?php endif; ?>
    <?php
}

function renderStudentPageEnd(): void
{
    ?>
                </div>
            </main>
        </div>
        <script src="assets/js/student-nav.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/student-nav.js') ?>"></script>
    </body>
    </html>
    <?php
}
