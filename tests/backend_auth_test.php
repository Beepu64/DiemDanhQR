<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/auth.php';

$failures = 0;

function assertTest(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "[PASS] {$message}\n";
        return;
    }
    echo "[FAIL] {$message}\n";
    $failures++;
}

assertTest(accountIsActive([
    'role' => 'admin',
    'is_active' => 1,
]), 'Tài khoản admin đang hoạt động được chấp nhận');

assertTest(!accountIsActive([
    'role' => 'teacher',
    'is_active' => 0,
]), 'Tài khoản giảng viên bị khóa bị từ chối');

assertTest(!accountIsActive([
    'role' => 'unknown',
    'is_active' => 1,
]), 'Vai trò không được phép bị từ chối');

assertTest(userHasRole([
    'role' => 'teacher',
    'is_active' => 1,
], 'teacher'), 'Giảng viên được phép truy cập tài nguyên của giảng viên');

assertTest(!userHasRole([
    'role' => 'student',
    'is_active' => 1,
], 'teacher'), 'Sinh viên không thể truy cập tài nguyên của giảng viên');

assertTest(!userHasRole([
    'role' => 'teacher',
    'is_active' => 0,
], 'teacher'), 'Giảng viên đã khóa không thể truy cập tài nguyên');

assertTest(roleHome('admin') === 'admin.php', 'Vai trò admin được chuyển về trang admin');
assertTest(roleHome('teacher') === 'teacher.php', 'Vai trò teacher được chuyển về trang giảng viên');
assertTest(roleHome('student') === 'student.php', 'Vai trò student được chuyển về trang sinh viên');

if ($failures > 0) {
    fwrite(STDERR, "{$failures} unit test thất bại.\n");
    exit(1);
}

echo "Tất cả unit test xác thực và phân quyền đã pass.\n";
