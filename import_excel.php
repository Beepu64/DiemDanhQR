<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth.php';

function normalizeHeader(string $value): string
{
    $value = mb_strtolower(mb_substr($value, 0, 100), 'UTF-8');
    $value = strtr($value, [
        'á' => 'a', 'à' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
        'ă' => 'a', 'ắ' => 'a', 'ằ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
        'â' => 'a', 'ấ' => 'a', 'ầ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
        'đ' => 'd',
        'é' => 'e', 'è' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
        'ê' => 'e', 'ế' => 'e', 'ề' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
        'í' => 'i', 'ì' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
        'ô' => 'o', 'ố' => 'o', 'ồ' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
        'ơ' => 'o', 'ớ' => 'o', 'ờ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
        'ư' => 'u', 'ứ' => 'u', 'ừ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
        'ý' => 'y', 'ỳ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
    ]);
    return preg_replace('/[^a-z0-9]+/', '', $value) ?? '';
}

function readXml(string $xml): SimpleXMLElement
{
    $element = new SimpleXMLElement($xml);
    $element->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    return $element;
}

function decodeCellValue(SimpleXMLElement $cell, array $sharedStrings): string
{
    $type = (string) $cell['t'];
    $value = (string) $cell->v;
    if ($type === 's' && is_numeric($value)) {
        return $sharedStrings[(int) $value] ?? '';
    }
    if ($type === 'inlineStr') {
        $parts = [];
        foreach ($cell->xpath('.//*[local-name()="t"]') as $textNode) {
            $parts[] = (string) $textNode;
        }
        return implode('', $parts);
    }
    return $value;
}

function readXlsx(string $path): array
{
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Không thể nhập Excel vì PHP chưa bật extension ZIP. Hãy bật extension=zip trong php.ini rồi khởi động lại Apache.');
    }

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('Không mở được file Excel.');
    }
    $sharedStrings = [];
    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($sharedXml !== false) {
        $xml = readXml($sharedXml);
        foreach ($xml->xpath('//*[local-name()="si"]') as $item) {
            $parts = [];
            foreach ($item->xpath('.//*[local-name()="t"]') as $textNode) {
                $parts[] = (string) $textNode;
            }
            $sharedStrings[] = implode('', $parts);
        }
    }

    $worksheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($worksheetXml === false) {
        $zip->close();
        throw new RuntimeException('File Excel không chứa worksheet đầu tiên.');
    }
    $worksheet = readXml($worksheetXml);
    $rows = [];
    foreach ($worksheet->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
        $record = [];
        foreach ($row->xpath('.//*[local-name()="c"]') as $cell) {
            $reference = (string) $cell['r'];
            if (!preg_match('/^([A-Z]+)\d+$/', $reference, $match)) {
                continue;
            }
            $columnNumber = 0;
            foreach (str_split($match[1]) as $letter) {
                $columnNumber = $columnNumber * 26 + (ord($letter) - ord('A') + 1);
            }
            $record[$columnNumber - 1] = decodeCellValue($cell, $sharedStrings);
        }
        if (array_filter($record, static fn (string $value): bool => trim($value) !== '')) {
            $rows[] = $record;
        }
    }
    $zip->close();
    return $rows;
}

function valueAfterLabel(array $rows, array $labels): string
{
    $metadataLabels = ['tenhocphan', 'mahp', 'mahocphan', 'nhom', 'sotinchi', 'loaihp', 'hedt', 'sotiet', 'lt', 'th', 'btltkmh', 'tong'];
    foreach ($rows as $row) {
        foreach ($row as $index => $value) {
            if (in_array(normalizeHeader((string) $value), $labels, true)) {
                foreach ($row as $nextIndex => $nextValue) {
                    if ($nextIndex > $index && in_array(normalizeHeader((string) $nextValue), $metadataLabels, true)) {
                        break;
                    }
                    if ($nextIndex > $index && trim((string) $nextValue) !== '') {
                        return trim((string) $nextValue);
                    }
                }
            }
        }
    }
    return '';
}

function mapExcelRows(array $rows): array
{
    $headerRowIndex = null;
    $headers = [];
    foreach ($rows as $rowIndex => $row) {
        $candidate = [];
        foreach ($row as $index => $value) {
            $candidate[normalizeHeader((string) $value)] = $index;
        }
        if (isset($candidate['masv']) && (isset($candidate['hovaten']) || isset($candidate['hoten']) || isset($candidate['tensinhvien']))) {
            $headerRowIndex = $rowIndex;
            $headers = $candidate;
            break;
        }
    }
    if ($headerRowIndex === null) {
        throw new RuntimeException('Không tìm thấy hàng tiêu đề có "Mã SV" và "Họ và Tên".');
    }

    $metadata = [
        'course_name' => valueAfterLabel($rows, ['tenhocphan']),
        'course_code' => valueAfterLabel($rows, ['mahp', 'mahocphan']),
        'group_code' => valueAfterLabel($rows, ['nhom']),
        'credits' => valueAfterLabel($rows, ['sotinchi']),
        'course_type' => valueAfterLabel($rows, ['loaihp']),
        'program_name' => valueAfterLabel($rows, ['hedt']),
        'academic_year' => '',
        'semester' => 1,
        'lecture_periods' => 0,
        'practice_periods' => 0,
        'project_periods' => 0,
    ];
    foreach ($rows as $row) {
        foreach ($row as $value) {
            if (preg_match('/(20\d{2}\s*[-–]\s*20\d{2})/u', (string) $value, $match)) {
                $metadata['academic_year'] = preg_replace('/\s+/', '', str_replace('–', '-', $match[1]));
            }
            if (preg_match('/Học\s*kỳ\s*[:\-]?\s*(III|II|I|3|2|1)/iu', (string) $value, $match)) {
                $metadata['semester'] = ['I' => 1, 'II' => 2, 'III' => 3][mb_strtoupper($match[1], 'UTF-8')] ?? (int) $match[1];
            }
        }
    }

    $studentNumberIndex = $headers['masv'];
    $nameIndex = $headers['hovaten'] ?? $headers['hoten'] ?? $headers['tensinhvien'];
    $classIndex = $headers['lop'] ?? null;
    $nameEnd = $classIndex !== null && $classIndex > $nameIndex ? $classIndex : $nameIndex + 1;
    $courseColumn = $headers['monhoc'] ?? $headers['lophocphan'] ?? null;
    $administrativeClassIndex = $headers['lophanhchinh'] ?? $headers['lopsinhvien'] ?? $classIndex;
    $records = [];
    foreach (array_slice($rows, $headerRowIndex + 1) as $row) {
        $studentNumber = trim((string) ($row[$studentNumberIndex] ?? ''));
        if ($studentNumber === '' || !preg_match('/\d/', $studentNumber)) {
            continue;
        }
        $nameParts = [];
        for ($index = $nameIndex; $index < $nameEnd; $index++) {
            $part = trim((string) ($row[$index] ?? ''));
            if ($part !== '') {
                $nameParts[] = $part;
            }
        }
        $fullName = implode(' ', $nameParts);
        if ($fullName === '') {
            continue;
        }
        $courseName = $courseColumn === null ? $metadata['course_name'] : trim((string) ($row[$courseColumn] ?? ''));
        if ($courseName === '') {
            $courseName = $metadata['course_name'];
        }
        $attendance = [];
        foreach (range(1, 15) as $sessionNumber) {
            $index = $headers['t' . $sessionNumber] ?? null;
            $mark = $index === null ? '' : mb_strtolower(trim((string) ($row[$index] ?? '')), 'UTF-8');
            $normalizedMark = normalizeHeader($mark);
            if (in_array($normalizedMark, ['x', 'comat', 'present'], true)) {
                $attendance[$sessionNumber] = 'present';
            } elseif (in_array($normalizedMark, ['m', 'muon', 'late'], true)) {
                $attendance[$sessionNumber] = 'late';
            } elseif (in_array($normalizedMark, ['v', 'vang', 'absent'], true)) {
                $attendance[$sessionNumber] = 'absent';
            }
        }
        $grades = [];
        foreach (['l1', 'l2', 'l3', 'z1', 'z2', 'z3'] as $field) {
            $index = $headers[$field] ?? null;
            $value = $index === null ? '' : trim((string) ($row[$index] ?? ''));
            if ($value !== '' && is_numeric(str_replace(',', '.', $value))) {
                $score = (float) str_replace(',', '.', $value);
                if ($score < 0 || $score > 10) {
                    throw new RuntimeException('Điểm phải nằm trong khoảng từ 0 đến 10.');
                }
                $grades[$field] = $score;
            }
        }
        $records[] = [
            'course_name' => $courseName,
            'student_number' => $studentNumber,
            'full_name' => $fullName,
            'administrative_class' => $administrativeClassIndex === null ? '' : trim((string) ($row[$administrativeClassIndex] ?? '')),
            'attendance' => $attendance,
            'grades' => $grades,
        ];
    }
    if (!$records) {
        throw new RuntimeException('Không tìm thấy sinh viên hợp lệ dưới hàng tiêu đề.');
    }

    if ($metadata['course_name'] === '') {
        $metadata['course_name'] = $records[0]['course_name'];
    }
    if ($metadata['course_code'] === '') {
        $metadata['course_code'] = mb_substr(preg_replace('/\s+/', '', strtoupper($metadata['course_name'])), 0, 30);
    }
    if ($metadata['group_code'] === '') {
        $metadata['group_code'] = 'N01';
    }
    if ($metadata['academic_year'] === '') {
        $year = (int) date('Y');
        $metadata['academic_year'] = $year . '-' . ($year + 1);
    }
    $metadata['credits'] = is_numeric($metadata['credits']) ? (int) $metadata['credits'] : 0;
    return ['metadata' => $metadata, 'records' => $records];
}

try {
    $user = currentUser();
    if (!$user || !in_array($user['role'], ['admin', 'teacher'], true)) {
        throw new RuntimeException('Vui lòng đăng nhập để nhập Excel.');
    }
    verifyCsrf($_POST['csrf_token'] ?? null);
    $file = $_FILES['excel_file'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'xlsx') {
        throw new RuntimeException('Vui lòng chọn file .xlsx hợp lệ.');
    }

    $temporaryPath = tempnam(sys_get_temp_dir(), 'diemdanh-');
    if (!$temporaryPath || !move_uploaded_file($file['tmp_name'], $temporaryPath)) {
        throw new RuntimeException('Không thể lưu file Excel tạm thời.');
    }
    try {
        $import = mapExcelRows(readXlsx($temporaryPath));
    } finally {
        if (is_file($temporaryPath)) {
            unlink($temporaryPath);
        }
    }

    $connection = db();
    $connection->beginTransaction();
    $metadata = $import['metadata'];
    $teacherId = $user['role'] === 'teacher' ? (int) $user['id'] : (int) ($_POST['teacher_id'] ?? 0);
    if ($user['role'] === 'teacher') {
        $existingSection = $connection->prepare('SELECT teacher_id FROM course_sections
            WHERE course_code = ? AND group_code = ? AND academic_year = ? AND semester = ?');
        $existingSection->execute([$metadata['course_code'], $metadata['group_code'], $metadata['academic_year'], $metadata['semester']]);
        $existingTeacherId = $existingSection->fetchColumn();
        if ($existingTeacherId !== false && $existingTeacherId !== null && (int) $existingTeacherId !== $teacherId) {
            throw new RuntimeException('Học phần này đã được phân công cho giảng viên khác.');
        }
    }
    if ($user['role'] === 'admin' && $teacherId > 0) {
        $teacherCheck = $connection->prepare('SELECT 1 FROM users WHERE id = ? AND role = "teacher" AND is_active = 1');
        $teacherCheck->execute([$teacherId]);
        if (!$teacherCheck->fetchColumn()) {
            throw new RuntimeException('Giảng viên được chọn không hợp lệ.');
        }
    }
    $sectionInsert = $connection->prepare('INSERT INTO course_sections
        (course_code, course_name, group_code, credits, course_type, program_name, academic_year, semester,
         lecture_periods, practice_periods, project_periods, total_periods, teacher_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, 0, ?)
        ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), course_name = VALUES(course_name), credits = VALUES(credits),
            course_type = VALUES(course_type), program_name = VALUES(program_name), teacher_id = COALESCE(teacher_id, VALUES(teacher_id))');
    $sectionInsert->execute([
        $metadata['course_code'],
        $metadata['course_name'],
        $metadata['group_code'],
        $metadata['credits'],
        $metadata['course_type'] ?: null,
        $metadata['program_name'] ?: null,
        $metadata['academic_year'],
        $metadata['semester'],
        $teacherId ?: null,
    ]);
    $sectionId = (int) $connection->lastInsertId();

    $sessionInsert = $connection->prepare('INSERT IGNORE INTO course_sessions (section_id, session_number) VALUES (?, ?)');
    foreach (range(1, 15) as $sessionNumber) {
        $sessionInsert->execute([$sectionId, $sessionNumber]);
    }
    $studentInsert = $connection->prepare('INSERT INTO students
        (student_number, full_name, administrative_class, password_hash, must_change_password)
        VALUES (?, ?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id), full_name = VALUES(full_name),
            administrative_class = COALESCE(VALUES(administrative_class), administrative_class)');
    $enrollmentInsert = $connection->prepare('INSERT IGNORE INTO enrollments (section_id, student_id) VALUES (?, ?)');
    $attendanceInsert = $connection->prepare('INSERT INTO attendance_records (section_id, student_id, session_number, status, updated_by)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE status = VALUES(status), updated_by = VALUES(updated_by)');
    $gradeInsert = $connection->prepare('INSERT INTO grade_records (section_id, student_id, l1, l2, l3, z1, z2, z3, updated_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE l1 = COALESCE(VALUES(l1), l1), l2 = COALESCE(VALUES(l2), l2), l3 = COALESCE(VALUES(l3), l3),
            z1 = COALESCE(VALUES(z1), z1), z2 = COALESCE(VALUES(z2), z2), z3 = COALESCE(VALUES(z3), z3), updated_by = VALUES(updated_by)');

    foreach ($import['records'] as $record) {
        $studentInsert->execute([
            $record['student_number'],
            $record['full_name'],
            $record['administrative_class'] ?: null,
            password_hash($record['student_number'], PASSWORD_DEFAULT),
        ]);
        $studentId = (int) $connection->lastInsertId();
        $enrollmentInsert->execute([$sectionId, $studentId]);
        foreach ($record['attendance'] as $sessionNumber => $status) {
            $attendanceInsert->execute([$sectionId, $studentId, $sessionNumber, $status, $user['id']]);
        }
        if ($record['grades']) {
            $grades = array_map(static fn (string $field): ?float => $record['grades'][$field] ?? null, ['l1', 'l2', 'l3', 'z1', 'z2', 'z3']);
            $gradeInsert->execute([$sectionId, $studentId, ...$grades, $user['id']]);
        }
    }
    $connection->commit();
    echo json_encode([
        'success' => true,
        'imported' => count($import['records']),
        'message' => 'Đã nhập ' . count($import['records']) . ' sinh viên vào ' . $metadata['course_name']
            . '. Tài khoản đăng nhập dùng mã sinh viên; mật khẩu ban đầu là mã sinh viên. Tài khoản đã tồn tại và mật khẩu hiện tại được giữ nguyên.',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    if (isset($connection) && $connection->inTransaction()) {
        $connection->rollBack();
    }
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $exception->getMessage()], JSON_UNESCAPED_UNICODE);
}