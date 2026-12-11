<?php

declare(strict_types=1);

require_once __DIR__ . '/staff-layout.php';

function renderTeacherPageStart(array $teacher, string $activePage, string $title): void
{
    renderStaffPageStart($teacher, 'teacher', $activePage, $title);
}

function renderTeacherPageEnd(): void
{
    renderStaffPageEnd();
}
