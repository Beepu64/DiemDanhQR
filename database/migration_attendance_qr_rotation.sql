ALTER TABLE `attendance_qr_tokens`
    DROP INDEX `idx_attendance_qr_expiry`,
    DROP COLUMN `expires_at`,
    ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `session_number`,
    ADD KEY `idx_attendance_qr_active` (`section_id`, `session_number`, `is_active`);
