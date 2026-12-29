<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function excelColumnName(int $column): string
{
    $name = '';
    while ($column > 0) {
        $column--;
        $name = chr(ord('A') + ($column % 26)) . $name;
        $column = intdiv($column, 26);
    }
    return $name;
}

function excelXmlText(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function excelCell(string $reference, mixed $value, bool $numeric = false, int $style = 0): string
{
    $styleAttribute = $style > 0 ? ' s="' . $style . '"' : '';
    if ($numeric) {
        return '<c r="' . $reference . '" t="n"' . $styleAttribute . '><v>'
            . excelXmlText((string) $value) . '</v></c>';
    }
    return '<c r="' . $reference . '" t="inlineStr"' . $styleAttribute
        . '><is><t xml:space="preserve">' . excelXmlText((string) $value) . '</t></is></c>';
}

function excelWorksheet(array $rows, array $merges): string
{
    $maxColumn = 33;
    $widths = [
        1 => 5, 2 => 11, 3 => 13, 4 => 13, 5 => 10,
        6 => 4.2, 7 => 4.2, 8 => 4.2, 9 => 4.2, 10 => 4.2,
        11 => 4.2, 12 => 4.2, 13 => 4.2, 14 => 4.2, 15 => 4.2,
        16 => 4.2, 17 => 4.2, 18 => 4.2, 19 => 4.2, 20 => 4.2,
        21 => 8, 22 => 6, 23 => 8, 24 => 6, 25 => 7, 26 => 7,
        27 => 7, 28 => 7, 29 => 7, 30 => 7, 31 => 10, 32 => 10, 33 => 10,
    ];
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<dimension ref="A1:' . excelColumnName($maxColumn) . count($rows) . '"/>'
        . '<sheetViews><sheetView showGridLines="0" workbookViewId="0">'
        . '<pane ySplit="9" topLeftCell="A10" activePane="bottomLeft" state="frozen"/>'
        . '<selection pane="bottomLeft" activeCell="A10" sqref="A10"/>'
        . '</sheetView></sheetViews>'
        . '<cols>';
    foreach ($widths as $column => $width) {
        $xml .= '<col min="' . $column . '" max="' . $column . '" width="' . $width . '" customWidth="1"/>';
    }
    $xml .= '</cols><sheetData>';
    foreach ($rows as $rowIndex => $row) {
        $rowNumber = $rowIndex + 1;
        $height = $rowNumber === 1 ? 28 : ($rowNumber === 2 ? 24 : ($rowNumber === 8 || $rowNumber === 9 ? 28 : 20));
        $xml .= '<row r="' . $rowNumber . '" ht="' . $height . '" customHeight="1">';
        foreach ($row as $columnIndex => $cell) {
            $reference = excelColumnName($columnIndex + 1) . $rowNumber;
            $xml .= excelCell($reference, $cell['value'], $cell['numeric'] ?? false, $cell['style'] ?? 0);
        }
        $xml .= '</row>';
    }
    $xml .= '</sheetData>';
    if ($merges) {
        $xml .= '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $merge) {
            $xml .= '<mergeCell ref="' . $merge . '"/>';
        }
        $xml .= '</mergeCells>';
    }
    $xml .= '<pageMargins left="0.25" right="0.25" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
        . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
        . '<printOptions horizontalCentered="1"/>'
        . '</worksheet>';
    return $xml;
}

function excelStringCell(string $value, int $style = 0): array
{
    return ['value' => $value, 'numeric' => false, 'style' => $style];
}

function excelNumberCell(int|float|string $value, int $style = 0): array
{
    return ['value' => $value, 'numeric' => true, 'style' => $style];
}

function excelStyles(): string
{
    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="4">'
        . '<font><sz val="11"/><name val="Calibri"/><family val="2"/></font>'
        . '<font><b/><sz val="14"/><name val="Calibri"/><family val="2"/></font>'
        . '<font><b/><sz val="12"/><name val="Calibri"/><family val="2"/></font>'
        . '<font><b/><sz val="10"/><name val="Calibri"/><family val="2"/></font>'
        . '</fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFD9EAF7"/><bgColor indexed="64"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right>'
        . '<top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="10">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';
}

function excelFilename(string $courseCode, string $courseName, string $groupCode): string
{
    $name = $courseCode . '-' . $courseName . '-' . $groupCode;
    $name = preg_replace('/[<>:"\/\\\\|?*\x00-\x1F]/u', '_', $name) ?? 'hoc_phan';
    return trim($name, " ._") . '.xlsx';
}

try {
    $user = currentUser();
    if (!$user || $user['role'] !== 'teacher') {
        throw new RuntimeException('Chỉ giảng viên mới được xuất Excel.');
    }
    verifyCsrf($_POST['csrf_token'] ?? null);
    $sectionId = filter_var($_POST['section_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$sectionId || $sectionId < 1) {
        throw new RuntimeException('Học phần không hợp lệ.');
    }

    $connection = db();
    $sectionQuery = $connection->prepare('SELECT * FROM course_sections WHERE id = ? AND teacher_id = ?');
    $sectionQuery->execute([$sectionId, $user['id']]);
    $section = $sectionQuery->fetch();
    if (!$section) {
        throw new RuntimeException('Bạn không có quyền xuất học phần này.');
    }

    $studentQuery = $connection->prepare('SELECT s.id, s.student_number, s.full_name, s.administrative_class,
        g.l1, g.l2, g.l3, g.z1, g.z2, g.z3
        FROM enrollments e JOIN students s ON s.id = e.student_id
        LEFT JOIN grade_records g ON g.section_id = e.section_id AND g.student_id = e.student_id
        WHERE e.section_id = ? ORDER BY s.student_number');
    $studentQuery->execute([$sectionId]);
    $students = $studentQuery->fetchAll();
    $sessionQuery = $connection->prepare('SELECT session_number, period_count FROM course_sessions WHERE section_id = ?');
    $sessionQuery->execute([$sectionId]);
    $periods = [];
    foreach ($sessionQuery->fetchAll() as $session) {
        $periods[(int) $session['session_number']] = (int) $session['period_count'];
    }
    $attendanceQuery = $connection->prepare('SELECT student_id, session_number, status FROM attendance_records WHERE section_id = ?');
    $attendanceQuery->execute([$sectionId]);
    $attendance = [];
    foreach ($attendanceQuery->fetchAll() as $record) {
        $attendance[(int) $record['student_id']][(int) $record['session_number']] = $record['status'];
    }

    $semesterRoman = [1 => 'I', 2 => 'II', 3 => 'III'][(int) $section['semester']] ?? (string) $section['semester'];
    $rows = [];
    for ($row = 1; $row <= 47; $row++) {
        $rows[$row - 1] = array_fill(0, 33, excelStringCell(''));
    }
    $rows[0][3] = excelStringCell('TRƯỜNG ĐẠI HỌC HÀNG HẢI VIỆT NAM', 1);
    $rows[1][7] = excelStringCell('BẢNG THEO DÕI HỌC TẬP CỦA SINH VIÊN', 2);
    $rows[2][7] = excelStringCell('Học kỳ: ' . $semesterRoman . ' - Năm học: ' . (string) $section['academic_year'], 2);
    $rows[3][2] = excelStringCell('Tên học phần:', 3);
    $rows[3][3] = excelStringCell((string) $section['course_name'], 4);
    $rows[3][10] = excelStringCell('Nhóm:', 3);
    $rows[3][12] = excelStringCell((string) $section['group_code'], 4);
    $rows[3][16] = excelStringCell('Mã HP:', 3);
    $rows[3][18] = excelStringCell((string) $section['course_code'], 4);
    $rows[3][26] = excelStringCell('Số tiết', 3);
    $rows[4][2] = excelStringCell('Số tín chỉ:', 3);
    $rows[4][3] = excelNumberCell((int) $section['credits'], 4);
    $rows[4][10] = excelStringCell('Loại HP:', 3);
    $rows[4][12] = excelStringCell((string) ($section['course_type'] ?? ''), 4);
    $rows[4][16] = excelStringCell('Hệ ĐT:', 3);
    $rows[4][18] = excelStringCell((string) ($section['program_name'] ?? ''), 4);
    $rows[4][26] = excelStringCell('LT', 5);
    $rows[4][27] = excelStringCell('TH', 5);
    $rows[4][28] = excelStringCell('BTL/TKMH', 5);
    $rows[4][29] = excelStringCell('Tổng', 5);
    $rows[5][2] = excelStringCell('Ghi chú: Z1: Điểm chuyên cần; Z2: Điểm tổng hợp bài kiểm tra đánh giá; Z3: Điểm tổng hợp việc vận dụng kiến thức', 9);
    $rows[5][26] = excelNumberCell((int) $section['lecture_periods'], 6);
    $rows[5][27] = excelNumberCell((int) $section['practice_periods'], 6);
    $rows[5][28] = excelNumberCell((int) $section['project_periods'], 6);
    $rows[5][29] = excelNumberCell((int) $section['total_periods'], 6);
    $rows[7][0] = excelStringCell('TT', 5);
    $rows[7][1] = excelStringCell('Mã SV', 5);
    $rows[7][2] = excelStringCell('Họ và Tên', 5);
    $rows[7][4] = excelStringCell('Lớp', 5);
    foreach (range(1, 15) as $sessionNumber) {
        $rows[7][4 + $sessionNumber] = excelStringCell('T' . $sessionNumber, 5);
    }
    $rows[7][20] = excelStringCell('Tiết vắng mặt', 5);
    $rows[7][22] = excelStringCell('Tiết có mặt', 5);
    $rows[7][24] = excelStringCell('Điểm kiểm tra', 5);
    $rows[7][27] = excelStringCell('Z1', 5);
    $rows[7][28] = excelStringCell('Z2', 5);
    $rows[7][29] = excelStringCell('Z3', 5);
    $rows[7][30] = excelStringCell('Ghi chú', 5);
    $rows[8][20] = excelStringCell('Số tiết', 5);
    $rows[8][21] = excelStringCell('%', 5);
    $rows[8][22] = excelStringCell('Số tiết', 5);
    $rows[8][23] = excelStringCell('%', 5);
    $rows[8][24] = excelStringCell('L1', 5);
    $rows[8][25] = excelStringCell('L2', 5);
    $rows[8][26] = excelStringCell('L3', 5);

    $studentStartRow = 10;
    foreach ($students as $index => $student) {
        $rowIndex = $studentStartRow - 1 + $index;
        $studentId = (int) $student['id'];
        $fullName = trim((string) $student['full_name']);
        $nameParts = preg_split('/\s+/u', $fullName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $givenName = array_pop($nameParts) ?? '';
        $surname = implode(' ', $nameParts);
        $absentPeriods = 0;
        $presentPeriods = 0;
        foreach (range(1, 15) as $sessionNumber) {
            $status = $attendance[$studentId][$sessionNumber] ?? '';
            $mark = match ($status) {
                'present' => 'X',
                'late' => 'M',
                'absent' => 'V',
                default => '',
            };
            $rows[$rowIndex][4 + $sessionNumber] = excelStringCell($mark, 6);
            if ($status === 'absent') {
                $absentPeriods += $periods[$sessionNumber] ?? 0;
            } elseif ($status === 'present' || $status === 'late') {
                $presentPeriods += $periods[$sessionNumber] ?? 0;
            }
        }
        $rows[$rowIndex][0] = excelNumberCell($index + 1, 6);
        $rows[$rowIndex][1] = excelStringCell((string) $student['student_number'], 6);
        $rows[$rowIndex][2] = excelStringCell($surname, 7);
        $rows[$rowIndex][3] = excelStringCell($givenName, 7);
        $rows[$rowIndex][4] = excelStringCell((string) ($student['administrative_class'] ?? ''), 6);
        $rows[$rowIndex][20] = excelNumberCell($absentPeriods, 6);
        $rows[$rowIndex][21] = excelStringCell('', 6);
        $rows[$rowIndex][22] = excelNumberCell($presentPeriods, 6);
        $rows[$rowIndex][23] = excelStringCell('', 6);
        foreach (['l1', 'l2', 'l3'] as $column => $field) {
            $value = $student[$field];
            $rows[$rowIndex][24 + $column] = $value === null ? excelStringCell('', 6) : excelNumberCell((float) $value, 6);
        }
        foreach (['z1', 'z2', 'z3'] as $column => $field) {
            $value = $student[$field];
            $rows[$rowIndex][27 + $column] = $value === null ? excelStringCell('', 6) : excelNumberCell((float) $value, 6);
        }
        $rows[$rowIndex][30] = excelStringCell('', 7);
    }

    $footerRow = $studentStartRow + count($students) + 2;
    $rows[$footerRow - 1][1] = excelStringCell('Số sinh viên đủ điều kiện dự thi:', 9);
    $rows[$footerRow + 0][1] = excelStringCell('Số sinh viên không đủ điều kiện dự thi:', 9);
    $rows[$footerRow + 1][1] = excelStringCell('TRƯỞNG BỘ MÔN', 3);
    $rows[$footerRow + 1][21] = excelStringCell('GIẢNG VIÊN', 3);
    $rows = array_slice($rows, 0, max(47, $footerRow + 2));

    $merges = [
        'D1:AG1', 'H2:AG2', 'H3:AG3',
        'D4:G4', 'M4:P4', 'S4:Z4', 'AA4:AG4',
        'D5:G5', 'M5:P5', 'S5:Z5', 'AA5:AG5',
        'C6:Z6',
        'C8:D8', 'U8:V8', 'W8:X8', 'Y8:AA8', 'AE8:AG8',
        'C9:D9', 'AE9:AG9',
    ];
    foreach ($students as $index => $_student) {
        $row = $studentStartRow + $index;
        $merges[] = 'C' . $row . ':D' . $row;
        $merges[] = 'AE' . $row . ':AG' . $row;
    }

    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Không thể xuất Excel vì PHP chưa bật extension ZIP.');
    }
    $temporaryPath = tempnam(sys_get_temp_dir(), 'diemdanh-export-');
    if (!$temporaryPath) {
        throw new RuntimeException('Không thể tạo file Excel tạm thời.');
    }
    $zip = new ZipArchive();
    if ($zip->open($temporaryPath, ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Không thể tạo file Excel.');
    }
    $zip->addFromString('[Content_Types].xml',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>');
    $zip->addFromString('_rels/.rels',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>');
    $zip->addFromString('xl/workbook.xml',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . excelXmlText((string) $section['course_code'] . '-' . (string) $section['group_code'])
        . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>');
    $zip->addFromString('xl/styles.xml', excelStyles());
    $zip->addFromString('xl/worksheets/sheet1.xml', excelWorksheet($rows, $merges));
    $zip->close();

    $filename = excelFilename((string) $section['course_code'], (string) $section['course_name'], (string) $section['group_code']);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename*=UTF-8\'\'' . rawurlencode($filename));
    header('Content-Length: ' . filesize($temporaryPath));
    readfile($temporaryPath);
    unlink($temporaryPath);
    exit;
} catch (Throwable $exception) {
    if (isset($temporaryPath) && is_file($temporaryPath)) {
        unlink($temporaryPath);
    }
    http_response_code(422);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $exception->getMessage()], JSON_UNESCAPED_UNICODE);
}
