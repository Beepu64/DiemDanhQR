<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/course_service.php';
ob_start();
require_once dirname(__DIR__) . '/import_excel.php';
ob_end_clean();

$failures = 0;

function assertCourseTest(bool $condition, string $message): void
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
    'CREATE TABLE users (
        id INTEGER PRIMARY KEY,
        role TEXT NOT NULL,
        is_active INTEGER NOT NULL DEFAULT 1
    )'
);
$connection->exec(
    'CREATE TABLE course_sections (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        course_code TEXT NOT NULL,
        course_name TEXT NOT NULL,
        group_code TEXT NOT NULL,
        credits INTEGER NOT NULL DEFAULT 0,
        course_type TEXT,
        program_name TEXT,
        academic_year TEXT NOT NULL,
        semester INTEGER NOT NULL,
        lecture_periods INTEGER NOT NULL DEFAULT 0,
        practice_periods INTEGER NOT NULL DEFAULT 0,
        project_periods INTEGER NOT NULL DEFAULT 0,
        total_periods INTEGER NOT NULL DEFAULT 0,
        teacher_id INTEGER,
        UNIQUE(course_code, group_code, academic_year, semester)
    )'
);
$connection->exec(
    'CREATE TABLE students (
        id INTEGER PRIMARY KEY,
        student_number TEXT NOT NULL UNIQUE,
        full_name TEXT NOT NULL,
        administrative_class TEXT,
        password_hash TEXT NOT NULL,
        must_change_password INTEGER NOT NULL DEFAULT 1
    )'
);
$connection->exec(
    'CREATE TABLE course_sessions (
        section_id INTEGER NOT NULL,
        session_number INTEGER NOT NULL,
        PRIMARY KEY(section_id, session_number),
        FOREIGN KEY(section_id) REFERENCES course_sections(id) ON DELETE CASCADE
    )'
);
$connection->exec(
    'CREATE TABLE enrollments (
        section_id INTEGER NOT NULL,
        student_id INTEGER NOT NULL,
        PRIMARY KEY(section_id, student_id),
        FOREIGN KEY(section_id) REFERENCES course_sections(id) ON DELETE CASCADE,
        FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE CASCADE
    )'
);
$connection->exec(
    'CREATE TABLE attendance_records (
        section_id INTEGER NOT NULL,
        student_id INTEGER NOT NULL,
        session_number INTEGER NOT NULL,
        FOREIGN KEY(section_id, student_id)
            REFERENCES enrollments(section_id, student_id) ON DELETE CASCADE
    )'
);
$connection->exec(
    'CREATE TABLE grade_records (
        section_id INTEGER NOT NULL,
        student_id INTEGER NOT NULL,
        FOREIGN KEY(section_id, student_id)
            REFERENCES enrollments(section_id, student_id) ON DELETE CASCADE
    )'
);
$connection->exec(
    'CREATE TABLE attendance_qr_tokens (
        section_id INTEGER NOT NULL,
        session_number INTEGER NOT NULL,
        FOREIGN KEY(section_id, session_number)
            REFERENCES course_sessions(section_id, session_number) ON DELETE CASCADE
    )'
);

$connection->exec("INSERT INTO users (id, role, is_active) VALUES (1, 'teacher', 1)");
$connection->exec("INSERT INTO users (id, role, is_active) VALUES (2, 'teacher', 0)");
$connection->exec("INSERT INTO users (id, role, is_active) VALUES (3, 'admin', 1)");
$connection->exec(
    "INSERT INTO students (id, student_number, full_name, password_hash)
     VALUES (10, 'SV001', 'Existing Student', 'hash')"
);

$sectionId = createCourseSection($connection, [
    'course_code' => 'HP001',
    'course_name' => 'Test course',
    'group_code' => 'N01',
    'academic_year' => '2026-2027',
    'semester' => 1,
    'teacher_id' => 1,
]);
assertCourseTest($sectionId > 0, 'Tạo lớp học phần thành công');

$sessionCount = (int) $connection->query(
    'SELECT COUNT(*) FROM course_sessions WHERE section_id = ' . $sectionId
)->fetchColumn();
assertCourseTest($sessionCount === 15, 'Tạo lớp tự động tạo đủ 15 buổi');

assertCourseTest(
    assignCourseTeacher($connection, $sectionId, 1),
    'Phân công giảng viên đang hoạt động thành công'
);
assertCourseTest(
    !validateTeacherAssignment($connection, 2),
    'Không phân công giảng viên bị khóa'
);
assertCourseTest(
    !validateTeacherAssignment($connection, 3),
    'Không phân công tài khoản có vai trò admin'
);

$invalidTeacherCaught = false;
try {
    createCourseSection($connection, [
        'course_code' => 'HP002',
        'course_name' => 'Invalid teacher course',
        'group_code' => 'N01',
        'academic_year' => '2026-2027',
        'semester' => 1,
        'teacher_id' => 2,
    ]);
} catch (RuntimeException) {
    $invalidTeacherCaught = true;
}
assertCourseTest($invalidTeacherCaught, 'Tạo lớp với giảng viên bị khóa trả lỗi');

$createdStudentId = createStudent($connection, [
    'student_number' => 'SV002',
    'full_name' => 'New Student',
    'administrative_class' => 'CTK42',
    'section_id' => $sectionId,
]);
assertCourseTest($createdStudentId > 0, 'Tạo tài khoản sinh viên thành công');
assertCourseTest(
    (int) $connection->query(
        'SELECT COUNT(*) FROM enrollments
         WHERE section_id = ' . $sectionId . ' AND student_id = ' . $createdStudentId
    )->fetchColumn() === 1,
    'Tạo sinh viên kèm lớp tự động ghi danh'
);

assertCourseTest(
    enrollStudent($connection, $sectionId, 10),
    'Ghi danh sinh viên vào lớp thành công'
);
assertCourseTest(
    !enrollStudent($connection, $sectionId, 10),
    'Ghi danh trùng không tạo bản ghi mới'
);

$invalidSectionCaught = false;
try {
    enrollStudent($connection, 999, 10);
} catch (RuntimeException) {
    $invalidSectionCaught = true;
}
assertCourseTest($invalidSectionCaught, 'Ghi danh lớp không tồn tại trả lỗi rõ ràng');

$validExcelRows = [
    [0 => 'Mã SV', 1 => 'Họ và Tên', 2 => 'L1'],
    [0 => 'SV001', 1 => 'Test Student', 2 => '10'],
];
$validImport = mapExcelRows($validExcelRows);
assertCourseTest(
    (float) $validImport['records'][0]['grades']['l1'] === 10.0,
    'Import Excel nhận điểm hợp lệ trong khoảng 0-10'
);

$invalidExcelRows = [
    [0 => 'Mã SV', 1 => 'Họ và Tên', 2 => 'L1'],
    [0 => 'SV001', 1 => 'Test Student', 2 => '11'],
];
$invalidGradeCaught = false;
try {
    mapExcelRows($invalidExcelRows);
} catch (RuntimeException) {
    $invalidGradeCaught = true;
}
assertCourseTest($invalidGradeCaught, 'Import Excel từ chối điểm ngoài khoảng 0-10');

$connection->exec(
    'INSERT INTO attendance_records (section_id, student_id, session_number)
     VALUES (' . $sectionId . ', 10, 1)'
);
$connection->exec(
    'INSERT INTO grade_records (section_id, student_id)
     VALUES (' . $sectionId . ', 10)'
);
$connection->exec(
    'INSERT INTO attendance_qr_tokens (section_id, session_number)
     VALUES (' . $sectionId . ', 1)'
);

assertCourseTest(
    deleteCourseSection($connection, $sectionId),
    'Xóa lớp học phần thành công'
);

foreach (
    [
        'course_sections',
        'course_sessions',
        'enrollments',
        'attendance_records',
        'grade_records',
        'attendance_qr_tokens',
    ] as $table
) {
    $count = (int) $connection->query(
        'SELECT COUNT(*) FROM ' . $table
    )->fetchColumn();
    assertCourseTest($count === 0, "Xóa lớp không để lại dữ liệu ở {$table}");
}

if ($failures > 0) {
    fwrite(STDERR, "{$failures} unit test nghiệp vụ thất bại.\n");
    exit(1);
}

echo "Tất cả unit test nghiệp vụ học phần và ghi danh đã pass.\n";
