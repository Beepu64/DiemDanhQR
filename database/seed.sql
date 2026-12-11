SET NAMES utf8mb4;

INSERT INTO `course_sections`
    (`course_code`, `course_name`, `group_code`, `credits`, `academic_year`, `semester`)
VALUES
    ('17509H', 'Thiết kế và quản trị mạng', 'N03', 3, '2026-2027', 1)
ON DUPLICATE KEY UPDATE
    `id` = LAST_INSERT_ID(`id`),
    `course_name` = VALUES(`course_name`),
    `credits` = VALUES(`credits`);

SET @section_id = LAST_INSERT_ID();

INSERT INTO `students` (`student_number`, `full_name`, `administrative_class`) VALUES
('106025', 'Phạm Quốc An', 'CNT65NC'),
('106064', 'Cao Quốc Anh', 'CNT65NC'),
('106382', 'Phan Hoàng Anh', 'CNT65NC'),
('104350', 'Nguyễn Việt Dũng', 'CNT64CL'),
('107019', 'Trần Thái Dương', 'CNT65NC')
ON DUPLICATE KEY UPDATE
    `full_name` = VALUES(`full_name`),
    `administrative_class` = VALUES(`administrative_class`);

INSERT IGNORE INTO `enrollments` (`section_id`, `student_id`)
SELECT @section_id, `id`
FROM `students`
WHERE `student_number` IN ('106025', '106064', '106382', '104350', '107019');

INSERT IGNORE INTO `course_sessions` (`section_id`, `session_number`)
SELECT @section_id, `session_number`
FROM (
    SELECT 1 AS `session_number` UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
    UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
    UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
) AS `sessions`;