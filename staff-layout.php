<?php

declare(strict_types=1);

function renderStaffPageStart(array $user, string $role, string $activePage, string $title): void
{
    $isAdmin = $role === 'admin';
    $portalTitle = $isAdmin ? 'Quản trị hệ thống' : 'Cổng giảng viên';
    $portalLabel = $isAdmin ? 'Quản trị' : 'Cổng giảng viên';
    $sidebarId = $isAdmin ? 'staff-sidebar' : 'teacher-sidebar';
    $sidebarClass = $isAdmin ? 'staff-sidebar' : 'staff-sidebar teacher-sidebar';
    $overlayClass = $isAdmin ? 'staff-sidebar-overlay' : 'teacher-sidebar-overlay';
    $brandLabel = $isAdmin ? 'TRANG QUẢN TRỊ' : 'CỔNG GIẢNG VIÊN';
    $roleLabel = $isAdmin ? 'Quản trị viên' : 'Giảng viên · ' . $user['username'];
    $navigation = $isAdmin
        ? [
            ['id' => 'dashboard', 'href' => 'admin.php', 'icon' => '◆', 'label' => 'Tổng quan'],
            ['id' => 'sections', 'href' => 'admin-sections.php', 'icon' => '▦', 'label' => 'Học phần và lớp'],
            ['id' => 'teachers', 'href' => 'admin-teachers.php', 'icon' => '♙', 'label' => 'Tài khoản giảng viên'],
            ['id' => 'students', 'href' => 'admin-students.php', 'icon' => '♧', 'label' => 'Tài khoản sinh viên'],
        ]
        : [
            ['id' => 'dashboard', 'href' => 'teacher.php', 'icon' => '◆', 'label' => 'Tổng quan'],
            ['id' => 'workbench', 'href' => 'teacher-workbench.php', 'icon' => '▦', 'label' => 'Sổ lớp học phần'],
            ['id' => 'profile', 'href' => 'teacher-change-password.php', 'icon' => '⚙', 'label' => 'Đổi mật khẩu'],
        ];
    $home = $isAdmin ? 'admin.php' : 'teacher.php';
    ?>
    <!doctype html>
    <html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="app-auth-context" content="<?= html(authContextId() ?? '') ?>">
        <title><?= html($title) ?> | <?= html($portalLabel) ?></title>
        <link rel="stylesheet" href="assets/css/styles.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/styles.css') ?>">
        <script src="assets/js/session-context.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/session-context.js') ?>"></script>
    </head>
    <body class="portal-page staff-app-page">
        <div class="staff-app">
            <button class="<?= html($overlayClass) ?>" type="button" aria-label="Đóng thanh điều hướng" data-sidebar-close></button>
            <aside class="<?= html($sidebarClass) ?>" id="<?= html($sidebarId) ?>" aria-label="Điều hướng <?= $isAdmin ? 'quản trị' : 'giảng viên' ?>">
                <a class="staff-brand" href="<?= html($home) ?>"><span class="staff-brand-mark">VMU</span><span><strong>ĐẠI HỌC HÀNG HẢI</strong><small><?= html($brandLabel) ?></small></span></a>
                <nav class="staff-navigation">
                    <?php foreach ($navigation as $item): ?>
                        <a class="staff-navigation-link<?= $activePage === $item['id'] ? ' is-active' : '' ?>" href="<?= html($item['href']) ?>"<?= $activePage === $item['id'] ? ' aria-current="page"' : '' ?>>
                            <span class="staff-navigation-icon" aria-hidden="true"><?= html($item['icon']) ?></span><span><?= html($item['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
                <div class="staff-sidebar-footer"><strong><?= html($user['full_name']) ?></strong><span><?= html($roleLabel) ?></span></div>
            </aside>
            <main class="staff-main">
                <header class="staff-topbar">
                    <button class="staff-menu-toggle" type="button" aria-label="Mở thanh điều hướng" aria-controls="<?= html($sidebarId) ?>" aria-expanded="false" data-sidebar-open><span></span><span></span><span></span></button>
                    <div class="staff-topbar-title"><span><?= html($portalTitle) ?></span><strong><?= html($title) ?></strong></div>
                    <form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?= html(csrfToken()) ?>"><?= authContextField() ?><button class="button button-secondary" type="submit">Đăng xuất</button></form>
                </header>
                <div class="staff-page-content">
    <?php
}

function renderStaffPageEnd(): void
{
    ?>
                </div>
            </main>
        </div>
        <script src="assets/js/staff-nav.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/staff-nav.js') ?>"></script>
    </body>
    </html>
    <?php
}
