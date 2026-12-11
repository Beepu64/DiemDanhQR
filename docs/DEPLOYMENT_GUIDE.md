# Hướng dẫn Triển khai & Vận hành — DiemDanhQR

## 1. Yêu cầu môi trường
- **Web Server:** Apache (bật `mod_rewrite` để dùng `.htaccess`) hoặc Nginx.
- **PHP:** Phiên bản 8.0+ (bật extension: `pdo_mysql`, `mysqli`, `mbstring`, `zip`, `xml`).
- **CSDL:** MySQL 8.0+ hoặc MariaDB 10.4+.
- **HTTPS:** Bắt buộc bật HTTPS trên môi trường chạy thật để điện thoại cấp quyền Camera quét mã QR.

## 2. Các bước triển khai
1. Clone mã nguồn từ GitHub về server.
2. Tạo file `.env` từ file mẫu: `cp .env.example .env` và điền đúng thông tin DB (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`) khớp với `config.php` và `db.php`.
3. Import file SQL trong thư mục `database/` vào MySQL (hoặc chạy `setup.php` lần đầu, sau đó xóa/khóa `setup.php`).
4. Chạy **Smoke Test**: Mở `index.php` -> đăng nhập thử 3 quyền Admin (`admin.php`), Giảng viên (`teacher.php`), Sinh viên (`student.php`).

## 3. Sao lưu & Khôi phục (Backup & Rollback)
- **Sao lưu DB trước khi cập nhật:**
  `mysqldump -u [user] -p diemdanh_qr > backup_diemdanh_$(date +%F).sql`
- **Khôi phục khi lỗi:**
  Quay lại tag code ổn định (`git checkout v1.0.0`) và nạp lại file `.sql` đã sao lưu.
