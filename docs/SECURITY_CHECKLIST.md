# Checklist Bảo mật & Phát hành — Hệ thống DiemDanhQR

## A. Kiểm tra Bảo mật
- [ ] File `.env` nằm trong `.gitignore`, không tồn tại trong lịch sử Git (chỉ dùng `.env.example`).
- [ ] File `setup.php` đã được vô hiệu hóa hoặc xóa sau khi khởi tạo database lần đầu.
- [ ] Mật khẩu được hash an toàn (`password_hash`); hủy session hoàn toàn khi `logout.php`.
- [ ] Chặn truy cập trái quyền giữa Admin (`admin*.php`), Giảng viên (`teacher*.php`) và Sinh viên (`student*.php`).
- [ ] Chống SQL Injection (`db.php`, `api.php` dùng Prepared Statements) và XSS (`htmlspecialchars`).
- [ ] Token QR kiểm tra thời hạn 90 giây phía server (`api.php`), chặn điểm danh trùng.
- [ ] Bật HTTPS trên Staging/Production.

## B. Checklist Phát hành
- [ ] GitHub Actions CI (`ci.yml`) chạy xanh 100%.
- [ ] Import thành công file SQL trong `database/` trên CSDL trống.
- [ ] Đã sao lưu (backup) CSDL trước khi deploy và có sẵn kịch bản Rollback.
- [ ] Đã chạy Smoke Test sau khi triển khai.
