<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth.php';

function respond(bool $success, array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode(array_merge(['success' => $success], $data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function canAccessSection(PDO $connection, int $sectionId, array $user): bool
{
    $query = 'SELECT id FROM course_sections WHERE id = :section_id';
    if ($user['role'] === 'teacher') {
        $query .= ' AND teacher_id = :teacher_id';
    }
    $statement = $connection->prepare($query);
    $parameters = ['section_id' => $sectionId];
    if ($user['role'] === 'teacher') {
        $parameters['teacher_id'] = $user['id'];
    }
    $statement->execute($parameters);
    return (bool) $statement->fetchColumn();
}

try {
    $user = currentUser();
    if (!$user) {
        respond(false, ['message' => 'Vui lòng đăng nhập.'], 401);
    }
    $connection = db();
    $operation = $_SERVER['REQUEST_METHOD'] === 'GET'
        ? (string) ($_GET['operation'] ?? '')
        : (string) (json_decode(file_get_contents('php://input') ?: '{}', true)['operation'] ?? '');

    if ($operation === 'student-data' && $_SERVER['REQUEST_METHOD'] === 'GET' && $user['role'] === 'student') {
        $statement = $connection->prepare('SELECT cs.id AS section_id, cs.course_code, cs.course_name, cs.group_code,
            cs.academic_year, cs.semester, u.full_name AS teacher_name,
            g.l1, g.l2, g.l3, g.z1, g.z2, g.z3,
            c.session_number, c.session_date, c.period_count, c.topic,
            a.status AS attendance_status
            FROM enrollments e
            JOIN course_sections cs ON cs.id = e.section_id
            LEFT JOIN users u ON u.id = cs.teacher_id
            LEFT JOIN grade_records g ON g.section_id = e.section_id AND g.student_id = e.student_id
            LEFT JOIN course_sessions c ON c.section_id = cs.id
            LEFT JOIN attendance_records a ON a.section_id = c.section_id
                AND a.session_number = c.session_number AND a.student_id = e.student_id
            WHERE e.student_id = ?
            ORDER BY cs.academic_year DESC, cs.semester DESC, cs.course_name, c.session_number');
        $statement->execute([$user['id']]);
        $sections = [];
        foreach ($statement->fetchAll() as $row) {
            $sectionId = (int) $row['section_id'];
            if (!isset($sections[$sectionId])) {
                $sections[$sectionId] = [
                    'id' => $sectionId,
                    'course_code' => $row['course_code'],
                    'course_name' => $row['course_name'],
                    'group_code' => $row['group_code'],
                    'academic_year' => $row['academic_year'],
                    'semester' => $row['semester'],
                    'teacher_name' => $row['teacher_name'],
                    'grades' => [
                        'l1' => $row['l1'],
                        'l2' => $row['l2'],
                        'l3' => $row['l3'],
                        'z1' => $row['z1'],
                        'z2' => $row['z2'],
                        'z3' => $row['z3'],
                    ],
                    'sessions' => [],
                ];
            }
            if ($row['session_number'] !== null) {
                $sections[$sectionId]['sessions'][] = [
                    'number' => (int) $row['session_number'],
                    'date' => $row['session_date'],
                    'periods' => (int) $row['period_count'],
                    'topic' => $row['topic'],
                    'status' => $row['attendance_status'],
                ];
            }
        }
        respond(true, ['sections' => array_values($sections)]);
    }

    if (!in_array($user['role'], ['admin', 'teacher'], true)) {
        if ($user['role'] !== 'student' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond(false, ['message' => 'Bạn không có quyền thực hiện thao tác này.'], 403);
        }
    }

    if ($operation === 'roster' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $sectionId = filter_input(INPUT_GET, 'section_id', FILTER_VALIDATE_INT) ?: 0;
        if (!$sectionId || !canAccessSection($connection, $sectionId, $user)) {
            respond(false, ['message' => 'Bạn không có quyền xem học phần này.'], 403);
        }

        $sectionQuery = $connection->prepare('SELECT course_name, group_code FROM course_sections WHERE id = ?');
        $sectionQuery->execute([$sectionId]);
        $section = $sectionQuery->fetch();
        $sessionQuery = $connection->prepare('SELECT session_number, session_date, period_count FROM course_sessions WHERE section_id = ? ORDER BY session_number');
        $sessionQuery->execute([$sectionId]);
        $sessions = $sessionQuery->fetchAll();
        $studentQuery = $connection->prepare('SELECT s.id, s.student_number, s.full_name, s.administrative_class,
            g.l1, g.l2, g.l3, g.z1, g.z2, g.z3
            FROM enrollments e JOIN students s ON s.id = e.student_id
            LEFT JOIN grade_records g ON g.section_id = e.section_id AND g.student_id = e.student_id
            WHERE e.section_id = ? ORDER BY s.student_number');
        $studentQuery->execute([$sectionId]);
        $students = $studentQuery->fetchAll();
        $attendanceQuery = $connection->prepare('SELECT student_id, session_number, status FROM attendance_records WHERE section_id = ?');
        $attendanceQuery->execute([$sectionId]);
        $attendance = [];
        foreach ($attendanceQuery->fetchAll() as $record) {
            $attendance[(int) $record['student_id']][(int) $record['session_number']] = $record['status'];
        }
        foreach ($students as &$student) {
            $student['attendance'] = $attendance[(int) $student['id']] ?? [];
        }
        unset($student);
        respond(true, ['section' => $section, 'sessions' => $sessions, 'students' => $students]);
    }

    $request = json_decode(file_get_contents('php://input') ?: '{}', true);
    if (!is_array($request) || empty($request['csrf_token']) || !hash_equals(csrfToken(), (string) $request['csrf_token'])) {
        respond(false, ['message' => 'Phiên làm việc đã hết hạn. Hãy tải lại trang.'], 403);
    }
    if ($operation === 'create-attendance-qr') {
        if ($user['role'] !== 'teacher') {
            respond(false, ['message' => 'Chỉ giảng viên mới được tạo mã điểm danh.'], 403);
        }
        $sectionId = (int) ($request['section_id'] ?? 0);
        $sessionNumber = (int) ($request['session_number'] ?? 0);
        if (!$sectionId || !$sessionNumber || !canAccessSection($connection, $sectionId, $user)) {
            respond(false, ['message' => 'Bạn không có quyền tạo mã cho học phần này.'], 403);
        }
        $sessionCheck = $connection->prepare('SELECT 1 FROM course_sessions WHERE section_id = ? AND session_number = ?');
        $sessionCheck->execute([$sectionId, $sessionNumber]);
        if (!$sessionCheck->fetchColumn()) {
            respond(false, ['message' => 'Buổi học không hợp lệ.'], 422);
        }
        $token = bin2hex(random_bytes(24));
        $connection->prepare('DELETE FROM attendance_qr_tokens WHERE expires_at < NOW()')->execute();
        $insert = $connection->prepare('INSERT INTO attendance_qr_tokens (token_hash, section_id, session_number, expires_at, created_by) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 90 SECOND), ?)');
        $insert->execute([hash('sha256', $token), $sectionId, $sessionNumber, $user['id']]);
        respond(true, ['token' => $token, 'valid_for' => 90]);
    }

    if ($operation === 'save-session-date') {
        if ($user['role'] !== 'teacher') {
            respond(false, ['message' => 'Chỉ giảng viên mới được cập nhật lịch học.'], 403);
        }
        $sectionId = (int) ($request['section_id'] ?? 0);
        $sessionNumber = (int) ($request['session_number'] ?? 0);
        $date = (string) ($request['date'] ?? '');
        if (!$sectionId || !$sessionNumber || !canAccessSection($connection, $sectionId, $user)) {
            respond(false, ['message' => 'Bạn không có quyền cập nhật học phần này.'], 403);
        }
        if ($date !== '' && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts)
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]))) {
            respond(false, ['message' => 'Ngày học không hợp lệ.'], 422);
        }
        $updateDate = $connection->prepare('UPDATE course_sessions SET session_date = ? WHERE section_id = ? AND session_number = ?');
        $updateDate->execute([$date === '' ? null : $date, $sectionId, $sessionNumber]);
        if ($updateDate->rowCount() === 0) {
            $exists = $connection->prepare('SELECT 1 FROM course_sessions WHERE section_id = ? AND session_number = ?');
            $exists->execute([$sectionId, $sessionNumber]);
            if (!$exists->fetchColumn()) {
                respond(false, ['message' => 'Buổi học không tồn tại.'], 404);
            }
        }
        respond(true, ['message' => 'Đã cập nhật ngày học.']);
    }

    if ($operation === 'submit-attendance-qr') {
        if ($user['role'] !== 'student') {
            respond(false, ['message' => 'Chỉ tài khoản sinh viên mới được quét điểm danh.'], 403);
        }
        $token = (string) ($request['token'] ?? '');
        if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
            respond(false, ['message' => 'Mã QR không hợp lệ.'], 422);
        }
        $tokenQuery = $connection->prepare('SELECT section_id, session_number FROM attendance_qr_tokens WHERE token_hash = ? AND expires_at >= NOW()');
        $tokenQuery->execute([hash('sha256', $token)]);
        $qr = $tokenQuery->fetch();
        if (!$qr) {
            respond(false, ['message' => 'Mã QR đã hết hạn hoặc không hợp lệ.'], 422);
        }
        $enrollment = $connection->prepare('SELECT 1 FROM enrollments WHERE section_id = ? AND student_id = ?');
        $enrollment->execute([$qr['section_id'], $user['id']]);
        if (!$enrollment->fetchColumn()) {
            respond(false, ['message' => 'Bạn không nằm trong danh sách của học phần này.'], 403);
        }
        $existingAttendance = $connection->prepare(
            'SELECT 1 FROM attendance_records
             WHERE section_id = ? AND student_id = ? AND session_number = ?'
        );
        $existingAttendance->execute([$qr['section_id'], $user['id'], $qr['session_number']]);
        if ($existingAttendance->fetchColumn()) {
            respond(false, ['message' => 'Bạn đã điểm danh buổi học này rồi.'], 409);
        }
        $save = $connection->prepare('INSERT INTO attendance_records (section_id, student_id, session_number, status)
            VALUES (?, ?, ?, "present")');
        $save->execute([$qr['section_id'], $user['id'], $qr['session_number']]);
        respond(true, ['message' => 'Điểm danh thành công.']);
    }

    if (!in_array($user['role'], ['admin', 'teacher'], true)) {
        respond(false, ['message' => 'Bạn không có quyền lưu sổ học phần.'], 403);
    }
    if ($operation !== 'save-roster') {
        respond(false, ['message' => 'Thao tác không hợp lệ.'], 400);
    }
    $sectionId = (int) ($request['section_id'] ?? 0);
    if (!$sectionId || !canAccessSection($connection, $sectionId, $user)) {
        respond(false, ['message' => 'Bạn không có quyền sửa học phần này.'], 403);
    }
    $records = $request['records'] ?? [];
    if (!is_array($records)) {
        respond(false, ['message' => 'Danh sách dữ liệu không hợp lệ.'], 422);
    }

    $enrolled = $connection->prepare('SELECT 1 FROM enrollments WHERE section_id = ? AND student_id = ?');
    $validSession = $connection->prepare('SELECT 1 FROM course_sessions WHERE section_id = ? AND session_number = ?');
    $saveAttendance = $connection->prepare('INSERT INTO attendance_records
        (section_id, student_id, session_number, status, updated_by)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE status = VALUES(status), updated_by = VALUES(updated_by), updated_at = CURRENT_TIMESTAMP');
    $clearAttendance = $connection->prepare('DELETE FROM attendance_records WHERE section_id = ? AND student_id = ? AND session_number = ?');
    $saveGrades = $connection->prepare('INSERT INTO grade_records (section_id, student_id, l1, l2, l3, z1, z2, z3, updated_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE l1 = VALUES(l1), l2 = VALUES(l2), l3 = VALUES(l3), z1 = VALUES(z1), z2 = VALUES(z2), z3 = VALUES(z3), updated_by = VALUES(updated_by)');
    $connection->beginTransaction();
    foreach ($records as $record) {
        $studentId = (int) ($record['student_id'] ?? 0);
        $enrolled->execute([$sectionId, $studentId]);
        if (!$studentId || !$enrolled->fetchColumn()) {
            throw new RuntimeException('Danh sách có sinh viên không thuộc học phần này.');
        }
        foreach (($record['attendance'] ?? []) as $number => $status) {
            $sessionNumber = (int) $number;
            $validSession->execute([$sectionId, $sessionNumber]);
            if (!$validSession->fetchColumn()) {
                throw new RuntimeException('Số buổi học không hợp lệ.');
            }
            if ($status === '' || $status === null) {
                $clearAttendance->execute([$sectionId, $studentId, $sessionNumber]);
            } elseif (in_array($status, ['present', 'late', 'absent'], true)) {
                $saveAttendance->execute([$sectionId, $studentId, $sessionNumber, $status, $user['id']]);
            } else {
                throw new RuntimeException('Trạng thái điểm danh không hợp lệ.');
            }
        }
        $grades = [];
        foreach (['l1', 'l2', 'l3', 'z1', 'z2', 'z3'] as $field) {
            $value = $record['grades'][$field] ?? null;
            if ($value === '' || $value === null) {
                $grades[] = null;
            } elseif (is_numeric($value)) {
                $numericValue = (float) $value;
                if ($numericValue < 0 || $numericValue > 10) {
                    throw new RuntimeException('Điểm phải nằm trong khoảng từ 0 đến 10.');
                }
                $grades[] = $numericValue;
            } else {
                throw new RuntimeException('Điểm phải là một giá trị số.');
            }
        }
        $saveGrades->execute([$sectionId, $studentId, ...$grades, $user['id']]);
    }
    $connection->commit();
    respond(true, ['message' => 'Đã lưu điểm danh và điểm thành phần.']);
} catch (Throwable $exception) {
    if (isset($connection) && $connection->inTransaction()) {
        $connection->rollBack();
    }
    respond(false, ['message' => $exception->getMessage()], 500);
}