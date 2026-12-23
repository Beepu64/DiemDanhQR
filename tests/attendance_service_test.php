<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/attendance_service.php';

$failures = 0;

function assertAttendanceTest(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "[PASS] {$message}\n";
        return;
    }
    echo "[FAIL] {$message}\n";
    $failures++;
}

$connection = new PDO('sqlite::memory:');
$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$connection->exec('PRAGMA foreign_keys = ON');
$connection->exec(
    'CREATE TABLE course_sessions (
        section_id INTEGER NOT NULL,
        session_number INTEGER NOT NULL,
        PRIMARY KEY(section_id, session_number)
    )'
);
$connection->exec(
    'CREATE TABLE enrollments (
        section_id INTEGER NOT NULL,
        student_id INTEGER NOT NULL,
        PRIMARY KEY(section_id, student_id)
    )'
);
$connection->exec(
    'CREATE TABLE attendance_records (
        section_id INTEGER NOT NULL,
        student_id INTEGER NOT NULL,
        session_number INTEGER NOT NULL,
        status TEXT NOT NULL,
        UNIQUE(section_id, session_number, student_id)
    )'
);
$connection->exec(
    'CREATE TABLE attendance_qr_tokens (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        token_hash TEXT NOT NULL UNIQUE,
        section_id INTEGER NOT NULL,
        session_number INTEGER NOT NULL,
        is_active INTEGER NOT NULL DEFAULT 1,
        created_by INTEGER
    )'
);
$connection->exec('INSERT INTO course_sessions VALUES (1, 1), (1, 2), (2, 1)');
$connection->exec('INSERT INTO enrollments VALUES (1, 10), (2, 20)');

$validToken = str_repeat('a', 48);
$expiredToken = str_repeat('b', 48);
$replacementToken = str_repeat('c', 48);
$wrongToken = str_repeat('d', 48);

createAttendanceQrToken($connection, 1, 1, 1, $validToken);
submitAttendanceQrToken($connection, $validToken, 10);
assertAttendanceTest(
    (string) $connection->query(
        "SELECT token_hash FROM attendance_qr_tokens
         WHERE section_id = 1 AND session_number = 1 AND is_active = 1"
    )->fetchColumn() === hash('sha256', $validToken),
    'CSDL chỉ lưu hash SHA-256 của mã QR'
);
assertAttendanceTest(
    (int) $connection->query(
        'SELECT COUNT(*) FROM attendance_records
         WHERE section_id = 1 AND session_number = 1 AND student_id = 10'
    )->fetchColumn() === 1,
    'Mã hợp lệ được điểm danh cho sinh viên đã ghi danh'
);

$duplicateCaught = false;
try {
    submitAttendanceQrToken($connection, $validToken, 10);
} catch (AttendanceServiceException $exception) {
    $duplicateCaught = $exception->statusCode === 409;
}
assertAttendanceTest($duplicateCaught, 'Mã trùng bị từ chối với mã lỗi 409');

$wrongCaught = false;
try {
    submitAttendanceQrToken($connection, $wrongToken, 10);
} catch (AttendanceServiceException $exception) {
    $wrongCaught = $exception->statusCode === 422;
}
assertAttendanceTest($wrongCaught, 'Mã sai bị từ chối với mã lỗi 422');

createAttendanceQrToken($connection, 1, 2, 1, $expiredToken);
createAttendanceQrToken($connection, 1, 2, 1, $replacementToken);
$expiredCaught = false;
try {
    submitAttendanceQrToken($connection, $expiredToken, 10);
} catch (AttendanceServiceException $exception) {
    $expiredCaught = $exception->statusCode === 422
        && str_contains($exception->getMessage(), 'hết hạn');
}
assertAttendanceTest($expiredCaught, 'Mã cũ sau khi xoay bị từ chối như mã hết hạn');

$notEnrolledCaught = false;
try {
    submitAttendanceQrToken($connection, $replacementToken, 20);
} catch (AttendanceServiceException $exception) {
    $notEnrolledCaught = $exception->statusCode === 403;
}
assertAttendanceTest($notEnrolledCaught, 'Sinh viên không ghi danh lớp bị từ chối');

$invalidSessionCaught = false;
try {
    createAttendanceQrToken($connection, 1, 99, 1, str_repeat('e', 48));
} catch (AttendanceServiceException $exception) {
    $invalidSessionCaught = $exception->statusCode === 422;
}
assertAttendanceTest($invalidSessionCaught, 'Mã không thuộc buổi học hợp lệ bị từ chối');

if ($failures > 0) {
    fwrite(STDERR, "{$failures} unit test mã điểm danh thất bại.\n");
    exit(1);
}

echo "Tất cả unit test mã điểm danh đã pass.\n";
