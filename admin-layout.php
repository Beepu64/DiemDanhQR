<?php

declare(strict_types=1);

require_once __DIR__ . '/staff-layout.php';

function renderAdminPageStart(array $admin, string $activePage, string $title): void
{
    renderStaffPageStart($admin, 'admin', $activePage, $title);
}

function renderAdminPageEnd(): void
{
    renderStaffPageEnd();
}
