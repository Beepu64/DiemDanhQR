<?php

declare(strict_types=1);

function validateTeacherAssignment(PDO $connection, int $teacherId): bool
{
    $statement = $connection->prepare(
        'SELECT 1 FROM users WHERE id = ? AND role = "teacher" AND is_active = 1'
    );
    $statement->execute([$teacherId]);
    return (bool) $statement->fetchColumn();
}

function createCourseSection(PDO $connection, array $data): int
{
    $courseCode = trim((string) ($data['course_code'] ?? ''));
    $courseName = trim((string) ($data['course_name'] ?? ''));
    $groupCode = trim((string) ($data['group_code'] ?? ''));
    $academicYear = trim((string) ($data['academic_year'] ?? ''));
    $semester = (int) ($data['semester'] ?? 0);
    $teacherId = (int) ($data['teacher_id'] ?? 0);

    if ($courseCode === '' || $courseName === '' || $groupCode === '' || $academicYear === ''
        || $semester < 1 || $semester > 3) {
        throw new RuntimeException('Kiểm tra lại mã học phần, tên học phần, nhóm, năm học và học kỳ.');
    }
    if ($teacherId < 0 || ($teacherId > 0 && !validateTeacherAssignment($connection, $teacherId))) {
        throw new RuntimeException('Giảng viên được chọn không hợp lệ.');
    }

    $connection->beginTransaction();
    try {
        $statement = $connection->prepare(
            'INSERT INTO course_sections
             (course_code, course_name, group_code, credits, course_type, program_name,
              academic_year, semester, lecture_periods, practice_periods, project_periods,
              total_periods, teacher_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $lecture = max(0, (int) ($data['lecture_periods'] ?? 0));
        $practice = max(0, (int) ($data['practice_periods'] ?? 0));
        $project = max(0, (int) ($data['project_periods'] ?? 0));
        $statement->execute([
            $courseCode,
            $courseName,
            $groupCode,
            max(0, (int) ($data['credits'] ?? 0)),
            trim((string) ($data['course_type'] ?? '')) ?: null,
            trim((string) ($data['program_name'] ?? '')) ?: null,
            $academicYear,
            $semester,
            $lecture,
            $practice,
            $project,
            $lecture + $practice + $project,
            $teacherId ?: null,
        ]);
        $sectionId = (int) $connection->lastInsertId();

        $sessionInsert = $connection->prepare(
            'INSERT INTO course_sessions (section_id, session_number) VALUES (?, ?)'
        );
        for ($sessionNumber = 1; $sessionNumber <= 15; $sessionNumber++) {
            $sessionInsert->execute([$sectionId, $sessionNumber]);
        }
        $connection->commit();
        return $sectionId;
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

function assignCourseTeacher(PDO $connection, int $sectionId, ?int $teacherId): bool
{
    if ($teacherId !== null && ($teacherId < 1
        || !validateTeacherAssignment($connection, $teacherId))) {
        throw new RuntimeException('Giảng viên được chọn không hợp lệ.');
    }

    $statement = $connection->prepare(
        'UPDATE course_sections SET teacher_id = ? WHERE id = ?'
    );
    $statement->execute([$teacherId ?: null, $sectionId]);
    if ($statement->rowCount() === 1) {
        return true;
    }

    $exists = $connection->prepare('SELECT 1 FROM course_sections WHERE id = ?');
    $exists->execute([$sectionId]);
    return (bool) $exists->fetchColumn();
}

function createStudent(PDO $connection, array $data): int
{
    $studentNumber = trim((string) ($data['student_number'] ?? ''));
    $fullName = trim((string) ($data['full_name'] ?? ''));
    $administrativeClass = trim((string) ($data['administrative_class'] ?? ''));
    $sectionId = (int) ($data['section_id'] ?? 0);

    if ($studentNumber === '' || $fullName === '') {
        throw new RuntimeException('Mã sinh viên và họ tên không được để trống.');
    }

    $connection->beginTransaction();
    try {
        $statement = $connection->prepare(
            'INSERT INTO students
             (student_number, full_name, administrative_class, password_hash, must_change_password)
             VALUES (?, ?, ?, ?, 1)'
        );
        $statement->execute([
            $studentNumber,
            $fullName,
            $administrativeClass ?: null,
            password_hash($studentNumber, PASSWORD_DEFAULT),
        ]);
        $studentId = (int) $connection->lastInsertId();
        if ($sectionId > 0) {
            enrollStudent($connection, $sectionId, $studentId);
        }
        $connection->commit();
        return $studentId;
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

function enrollStudent(PDO $connection, int $sectionId, int $studentId): bool
{
    $sectionExists = $connection->prepare('SELECT 1 FROM course_sections WHERE id = ?');
    $sectionExists->execute([$sectionId]);
    if (!$sectionExists->fetchColumn()) {
        throw new RuntimeException('Lớp học phần không tồn tại.');
    }

    $studentExists = $connection->prepare('SELECT 1 FROM students WHERE id = ?');
    $studentExists->execute([$studentId]);
    if (!$studentExists->fetchColumn()) {
        throw new RuntimeException('Tài khoản sinh viên không tồn tại.');
    }

    $driver = $connection->getAttribute(PDO::ATTR_DRIVER_NAME);
    $sql = $driver === 'sqlite'
        ? 'INSERT OR IGNORE INTO enrollments (section_id, student_id) VALUES (?, ?)'
        : 'INSERT IGNORE INTO enrollments (section_id, student_id) VALUES (?, ?)';
    $statement = $connection->prepare($sql);
    $statement->execute([$sectionId, $studentId]);
    return $statement->rowCount() === 1;
}

function deleteCourseSection(PDO $connection, int $sectionId): bool
{
    $connection->beginTransaction();
    try {
        foreach (
            [
                'DELETE FROM attendance_records WHERE section_id = ?',
                'DELETE FROM grade_records WHERE section_id = ?',
                'DELETE FROM attendance_qr_tokens WHERE section_id = ?',
                'DELETE FROM course_sessions WHERE section_id = ?',
                'DELETE FROM enrollments WHERE section_id = ?',
            ] as $query
        ) {
            $statement = $connection->prepare($query);
            $statement->execute([$sectionId]);
        }

        $delete = $connection->prepare('DELETE FROM course_sections WHERE id = ?');
        $delete->execute([$sectionId]);
        if ($delete->rowCount() !== 1) {
            throw new RuntimeException('Học phần không tồn tại hoặc đã được xóa.');
        }
        $connection->commit();
        return true;
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}
