-- Migration: thêm ràng buộc điểm hợp lệ cho cơ sở dữ liệu đang chạy.
-- Chỉ chạy một lần sau khi đã sao lưu CSDL.

ALTER TABLE `grade_records`
    ADD CONSTRAINT `chk_grade_l1` CHECK (`l1` IS NULL OR `l1` BETWEEN 0 AND 10),
    ADD CONSTRAINT `chk_grade_l2` CHECK (`l2` IS NULL OR `l2` BETWEEN 0 AND 10),
    ADD CONSTRAINT `chk_grade_l3` CHECK (`l3` IS NULL OR `l3` BETWEEN 0 AND 10),
    ADD CONSTRAINT `chk_grade_z1` CHECK (`z1` IS NULL OR `z1` BETWEEN 0 AND 10),
    ADD CONSTRAINT `chk_grade_z2` CHECK (`z2` IS NULL OR `z2` BETWEEN 0 AND 10),
    ADD CONSTRAINT `chk_grade_z3` CHECK (`z3` IS NULL OR `z3` BETWEEN 0 AND 10);
