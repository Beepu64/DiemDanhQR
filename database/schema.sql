SET NAMES utf8mb4;

CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(60) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `role` ENUM('admin', 'teacher') NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `course_sections` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `course_code` VARCHAR(30) NOT NULL,
    `course_name` VARCHAR(180) NOT NULL,
    `group_code` VARCHAR(30) NOT NULL,
    `credits` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `course_type` VARCHAR(50) NULL,
    `program_name` VARCHAR(120) NULL,
    `academic_year` VARCHAR(20) NOT NULL,
    `semester` TINYINT UNSIGNED NOT NULL,
    `lecture_periods` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `practice_periods` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `project_periods` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `total_periods` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `teacher_id` INT UNSIGNED NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_course_section_term` (`course_code`, `group_code`, `academic_year`, `semester`),
    KEY `idx_course_sections_teacher` (`teacher_id`),
    CONSTRAINT `fk_course_sections_teacher`
        FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `students` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_number` VARCHAR(30) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `administrative_class` VARCHAR(30) NULL,
    `gender` VARCHAR(10) NULL,
    `password_hash` VARCHAR(255) NULL,
    `must_change_password` TINYINT(1) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_students_number` (`student_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `enrollments` (
    `section_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`section_id`, `student_id`),
    KEY `idx_enrollments_student` (`student_id`),
    CONSTRAINT `fk_enrollments_section`
        FOREIGN KEY (`section_id`) REFERENCES `course_sections` (`id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_enrollments_student`
        FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `course_sessions` (
    `section_id` INT UNSIGNED NOT NULL,
    `session_number` TINYINT UNSIGNED NOT NULL,
    `session_date` DATE NULL,
    `period_count` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `topic` VARCHAR(255) NULL,
    PRIMARY KEY (`section_id`, `session_number`),
    CONSTRAINT `fk_course_sessions_section`
        FOREIGN KEY (`section_id`) REFERENCES `course_sections` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance_records` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `section_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `session_number` TINYINT UNSIGNED NOT NULL,
    `status` ENUM('present', 'late', 'absent') NOT NULL,
    `note` VARCHAR(255) NULL,
    `updated_by` INT UNSIGNED NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_attendance_session_student` (`section_id`, `session_number`, `student_id`),
    KEY `idx_attendance_student` (`student_id`),
    CONSTRAINT `fk_attendance_enrollment`
        FOREIGN KEY (`section_id`, `student_id`) REFERENCES `enrollments` (`section_id`, `student_id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_attendance_session`
        FOREIGN KEY (`section_id`, `session_number`) REFERENCES `course_sessions` (`section_id`, `session_number`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_attendance_user`
        FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attendance_qr_tokens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `token_hash` CHAR(64) NOT NULL,
    `section_id` INT UNSIGNED NOT NULL,
    `session_number` TINYINT UNSIGNED NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT UNSIGNED NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_attendance_qr_token_hash` (`token_hash`),
    KEY `idx_attendance_qr_active` (`section_id`, `session_number`, `is_active`),
    CONSTRAINT `fk_attendance_qr_session`
        FOREIGN KEY (`section_id`, `session_number`) REFERENCES `course_sessions` (`section_id`, `session_number`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_attendance_qr_user`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `grade_records` (
    `section_id` INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    `l1` DECIMAL(12,4) NULL,
    `l2` DECIMAL(12,4) NULL,
    `l3` DECIMAL(12,4) NULL,
    `z1` DECIMAL(12,4) NULL,
    `z2` DECIMAL(12,4) NULL,
    `z3` DECIMAL(12,4) NULL,
    `updated_by` INT UNSIGNED NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`section_id`, `student_id`),
    CONSTRAINT `fk_grade_enrollment`
        FOREIGN KEY (`section_id`, `student_id`) REFERENCES `enrollments` (`section_id`, `student_id`)
        ON DELETE CASCADE,
    CONSTRAINT `fk_grade_user`
        FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL,
    CONSTRAINT `chk_grade_l1` CHECK (`l1` IS NULL OR `l1` BETWEEN 0 AND 10),
    CONSTRAINT `chk_grade_l2` CHECK (`l2` IS NULL OR `l2` BETWEEN 0 AND 10),
    CONSTRAINT `chk_grade_l3` CHECK (`l3` IS NULL OR `l3` BETWEEN 0 AND 10),
    CONSTRAINT `chk_grade_z1` CHECK (`z1` IS NULL OR `z1` BETWEEN 0 AND 10),
    CONSTRAINT `chk_grade_z2` CHECK (`z2` IS NULL OR `z2` BETWEEN 0 AND 10),
    CONSTRAINT `chk_grade_z3` CHECK (`z3` IS NULL OR `z3` BETWEEN 0 AND 10)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;