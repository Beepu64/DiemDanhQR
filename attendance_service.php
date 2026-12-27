<?php

declare(strict_types=1);

class AttendanceServiceException extends RuntimeException
{
    public function __construct(string $message, public readonly int $statusCode)
    {
        parent::__construct($message, $statusCode);
    }
}

function createAttendanceQrToken(
    PDO $connection,
    int $sectionId,
    int $sessionNumber,
    int $createdBy,
    ?string $token = null
): string {
    if ($sectionId < 1 || $sessionNumber < 1) {
        throw new AttendanceServiceException('Học phần hoặc buổi học không hợp lệ.', 422);
    }

    $sessionCheck = $connection->prepare(
        'SELECT 1 FROM course_sessions WHERE section_id = ? AND session_number = ?'
    );
    $sessionCheck->execute([$sectionId, $sessionNumber]);
    if (!$sessionCheck->fetchColumn()) {
        throw new AttendanceServiceException('Buổi học không hợp lệ.', 422);
    }

    $token ??= bin2hex(random_bytes(24));
    if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
        throw new AttendanceServiceException('Mã QR không hợp lệ.', 422);
    }

    $connection->beginTransaction();
    try {
        $revoke = $connection->prepare(
            'UPDATE attendance_qr_tokens SET is_active = 0
             WHERE section_id = ? AND session_number = ? AND is_active = 1'
        );
        $revoke->execute([$sectionId, $sessionNumber]);
        $insert = $connection->prepare(
            'INSERT INTO attendance_qr_tokens
             (token_hash, section_id, session_number, is_active, created_by)
             VALUES (?, ?, ?, 1, ?)'
        );
        $insert->execute([
            hash('sha256', $token),
            $sectionId,
            $sessionNumber,
            $createdBy,
        ]);
        $connection->commit();
        return $token;
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

function submitAttendanceQrToken(PDO $connection, string $token, int $studentId): void
{
    if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
        throw new AttendanceServiceException('Mã QR không hợp lệ.', 422);
    }

    $tokenQuery = $connection->prepare(
        'SELECT section_id, session_number, is_active
         FROM attendance_qr_tokens WHERE token_hash = ?'
    );
    $tokenQuery->execute([hash('sha256', $token)]);
    $qr = $tokenQuery->fetch();
    if (!$qr) {
        throw new AttendanceServiceException('Mã QR không hợp lệ.', 422);
    }
    if ((int) $qr['is_active'] !== 1) {
        throw new AttendanceServiceException('Mã QR đã hết hạn. Hãy quét mã mới.', 422);
    }

    $sectionId = (int) $qr['section_id'];
    $sessionNumber = (int) $qr['session_number'];
    $sessionCheck = $connection->prepare(
        'SELECT 1 FROM course_sessions WHERE section_id = ? AND session_number = ?'
    );
    $sessionCheck->execute([$sectionId, $sessionNumber]);
    if (!$sessionCheck->fetchColumn()) {
        throw new AttendanceServiceException('Mã QR không thuộc buổi học hợp lệ.', 422);
    }

    $enrollment = $connection->prepare(
        'SELECT 1 FROM enrollments WHERE section_id = ? AND student_id = ?'
    );
    $enrollment->execute([$sectionId, $studentId]);
    if (!$enrollment->fetchColumn()) {
        throw new AttendanceServiceException(
            'Bạn không nằm trong danh sách của học phần này.',
            403
        );
    }

    $driver = $connection->getAttribute(PDO::ATTR_DRIVER_NAME);
    $insertSql = $driver === 'sqlite'
        ? 'INSERT OR IGNORE INTO attendance_records
           (section_id, student_id, session_number, status)
           VALUES (?, ?, ?, "present")'
        : 'INSERT IGNORE INTO attendance_records
           (section_id, student_id, session_number, status)
           VALUES (?, ?, ?, "present")';
    $save = $connection->prepare($insertSql);
    $save->execute([$sectionId, $studentId, $sessionNumber]);
    if ($save->rowCount() === 0) {
        throw new AttendanceServiceException(
            'Bạn đã điểm danh buổi học này rồi.',
            409
        );
    }
}
