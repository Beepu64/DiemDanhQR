# HƯỚNG DẪN TRIỂN KHAI (DEPLOYMENT GUIDE) — HỆ THỐNG DIEMDANHQR

- **Repository:** `Beepu64/DiemDanhQR`
- **Cập nhật lần cuối:** 18/12/2026
- **Người biên soạn:** Nguyễn Hoàng Ngân (`hoangngan206` – QA / DevOps)

---

## 1. Yêu cầu môi trường
- **PHP:** Phiên bản `8.2` trở lên (đã kiểm thử ổn định trên `PHP 8.2.12`).
- **Cơ sở dữ liệu:** MySQL hoặc MariaDB.
- **Web Server / Local:** PHP Built-in Server (khuyên dùng khi chạy thử trên máy cá nhân) hoặc Apache (XAMPP / Laragon).
- **Công cụ hỗ trợ:** Git, Node.js `20` (tùy chọn, dùng để kiểm tra cú pháp JavaScript trong `assets/js/`).

---

## 2. Hướng dẫn cài đặt và chạy trên Localhost

### Bước 1: Tải mã nguồn về máy
```bash
git clone https://github.com/Beepu64/DiemDanhQR.git
cd DiemDanhQR
```

### Bước 2: Cấu hình biến môi trường (`.env`)
1. Sao chép file mẫu `.env.example` thành `.env`:
   ```bash
   cp .env.example .env
   ```
   *(Trên Windows PowerShell có thể dùng `copy .env.example .env` hoặc tạo thủ công).*
2. Mở file `.env` và điền thông tin kết nối MySQL (host, tên database, username, password).

> **Lưu ý bảo mật:** File `.env` đã được đưa vào `.gitignore` và CI Pipeline có bước quét tự động để chặn lộ `.env`. **Tuyệt đối không commit file `.env` lên GitHub.**

### Bước 3: Khởi tạo cơ sở dữ liệu
1. Khởi động dịch vụ MySQL (qua XAMPP / Laragon hoặc dịch vụ hệ thống).
2. Import file SQL trong thư mục `database/` vào database vừa tạo, **hoặc** truy cập file `setup.php` trên trình duyệt khi cài mới lần đầu để khởi tạo bảng và dữ liệu mẫu.
3. Với database đã tồn tại, import thêm `database/migration_attendance_qr_rotation.sql` để đổi bảng mã QR sang cơ chế xoay mã 60 giây.

> **Cảnh báo bảo mật (Issue #3):** Sau khi khởi tạo CSDL thành công trên môi trường thật (production), bắt buộc phải **xóa hoặc vô hiệu hóa file `setup.php`** để tránh bị người ngoài truy cập và ghi đè dữ liệu.

### Bước 4: Khởi động ứng dụng
Mở Terminal tại thư mục gốc dự án và chạy:
```bash
php -S localhost:8000
```
Mở trình duyệt truy cập:
- Trang đăng nhập: `http://localhost:8000/login.php`
- Cổng quản trị (Admin): `http://localhost:8000/admin.php`
- Cổng giảng viên: `http://localhost:8000/teacher.php`
- Cổng sinh viên: `http://localhost:8000/student.php`

---

## 3. Kiểm tra cú pháp và chạy kiểm thử (CI / Local)

Trước khi push code hoặc tạo Pull Request lên nhánh `main`, có thể tự chạy các lệnh kiểm tra giống như trên **GitHub Actions (`.github/workflows/ci.yml`)**:

```bash
# 1. Kiểm tra cú pháp toàn bộ file PHP
find . -type f -name "*.php" -not -path "./vendor/*" -print0 | xargs -0 -r -n1 php -l

# 2. Kiểm tra cú pháp toàn bộ file JavaScript trong assets/js/
find assets/js -type f -name "*.js" -print0 | xargs -0 -r -n1 node --check

# 3. Chạy unit test xác thực và phân quyền
php tests/backend_auth_test.php

# 4. Chạy unit test nghiệp vụ học phần và mã điểm danh
php tests/course_service_test.php
php tests/attendance_service_test.php
```

---

## 4. Xử lý sự cố thường gặp (Troubleshooting)
- **Lỗi không kết nối được MySQL:** Kiểm tra lại dịch vụ MySQL đã bật chưa và đối chiếu thông số host, port, user, password trong file `.env`.
- **Lỗi không tìm thấy lệnh `php`:** Đảm bảo đã thêm thư mục cài đặt PHP (`php.exe`) vào biến môi trường `PATH` của Windows.
- **Lỗi cổng `8000` đang bị chiếm:** Đổi sang cổng khác khi chạy, ví dụ: `php -S localhost:8080`.
